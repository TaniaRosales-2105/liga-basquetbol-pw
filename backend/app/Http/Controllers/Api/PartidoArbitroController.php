<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Arbitro;
use App\Models\Partido;
use App\Models\PartidoHasArbitro;
use App\Services\CalendarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartidoArbitroController extends Controller
{
    public function __construct(private CalendarioService $calendarioService)
    {
    }

    public function index(int $partidoId): JsonResponse
    {
        $asignados = PartidoHasArbitro::with('arbitro')
            ->where('PARTIDO_idpartido', $partidoId)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $asignados,
        ]);
    }

    public function asignar(Request $request, int $partidoId): JsonResponse
    {
        $partido = Partido::with('temporada')->findOrFail($partidoId);

        if ($partido->temporada && $partido->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar árbitros en una temporada finalizada.',
            ], 422);
        }

        $datos = $request->validate([
            'arbitro_id' => ['required', 'integer', 'exists:arbitro,idarbitro'],
            'funcion' => ['nullable', 'string', 'max:30'],
        ]);

        $arbitro = Arbitro::findOrFail($datos['arbitro_id']);
        if (!$arbitro->activo) {
            return response()->json([
                'success' => false,
                'message' => 'El árbitro seleccionado está inactivo.',
            ], 422);
        }

        $duplicado = PartidoHasArbitro::where('PARTIDO_idpartido', $partidoId)
            ->where('ARBITRO_idarbitro', $datos['arbitro_id'])
            ->exists();

        if ($duplicado) {
            return response()->json([
                'success' => false,
                'message' => 'Este árbitro ya está asignado al partido (RN-12).',
            ], 422);
        }

        if ($this->calendarioService->existeTraslapeArbitro($datos['arbitro_id'], $partido->fecha_hora, $partidoId)) {
            return response()->json([
                'success' => false,
                'message' => 'El árbitro tiene otro partido en traslape dentro de la ventana de 120 minutos (RN-12).',
            ], 422);
        }

        $asignacion = PartidoHasArbitro::create([
            'PARTIDO_idpartido' => $partidoId,
            'ARBITRO_idarbitro' => $datos['arbitro_id'],
            'funcion' => $datos['funcion'] ?? 'Principal',
        ]);
        $asignacion->load('arbitro');

        return response()->json([
            'success' => true,
            'message' => 'Árbitro asignado al partido.',
            'data' => $asignacion,
        ], 201);
    }

    public function quitar(int $partidoId, int $arbitroId): JsonResponse
    {
        $partido = Partido::with('temporada')->findOrFail($partidoId);
        if ($partido->temporada && $partido->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar árbitros en una temporada finalizada.',
            ], 422);
        }

        PartidoHasArbitro::where('PARTIDO_idpartido', $partidoId)
            ->where('ARBITRO_idarbitro', $arbitroId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Árbitro retirado del partido.',
        ]);
    }
}
