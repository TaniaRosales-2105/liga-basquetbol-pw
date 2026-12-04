<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Partido;
use App\Models\Resultado;
use App\Services\PlayoffBracketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResultadoController extends Controller
{
    public function __construct(private PlayoffBracketService $playoffService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'partido_id' => ['required', 'integer', 'exists:partido,idpartido'],
            'puntos_local' => ['required', 'integer', 'min:0'],
            'puntos_visitante' => ['required', 'integer', 'min:0', 'different:puntos_local'],
        ], [
            'puntos_visitante.different' => 'En básquetbol no existen empates: los puntos deben ser diferentes (RN-06).',
        ]);

        $partido = Partido::with('temporada')->findOrFail($datos['partido_id']);

        if ($partido->temporada && $partido->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden capturar o editar resultados de una temporada finalizada (RN-14).',
            ], 422);
        }

        if ($partido->estado === 'cancelado') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede registrar resultado para un partido cancelado.',
            ], 422);
        }

        if ($partido->tipo === 'playoff' && !$this->playoffService->puedeEditarResultadoPlayoff($partido)) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar este resultado porque la siguiente fase ya tiene partido programado o campeón registrado (RN-09).',
            ], 422);
        }

        $resultado = DB::transaction(function () use ($partido, $datos): Resultado {
            $resultado = Resultado::updateOrCreate(
                ['PARTIDO_idpartido' => $partido->idpartido],
                [
                    'puntos_local' => $datos['puntos_local'],
                    'puntos_visitante' => $datos['puntos_visitante'],
                    'fecha_registro' => now()->format('Y-m-d H:i:s'),
                ]
            );

            $partido->estado = 'finalizado';
            $partido->save();

            if ($partido->tipo === 'playoff') {
                $ganadorId = $datos['puntos_local'] > $datos['puntos_visitante']
                    ? $partido->EQUIPO_idequipo_local
                    : $partido->EQUIPO_idequipo_visitante;

                $this->playoffService->sincronizarGanadorDesdeResultado($partido, $ganadorId);
            }

            return $resultado;
        });

        return response()->json([
            'success' => true,
            'message' => 'Marcador registrado y clasificación actualizada.',
            'data' => $resultado,
        ]);
    }
}
