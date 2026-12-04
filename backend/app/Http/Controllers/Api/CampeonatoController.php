<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\EnfrentamientoPlayoff;
use App\Models\FasePlayoff;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampeonatoController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'fecha_obtencion' => ['nullable', 'date'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);

        if (Campeonato::where('TEMPORADA_idtemporada', $temporada->idtemporada)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta temporada ya tiene un campeón registrado (RN-10).',
            ], 422);
        }

        $faseFinal = FasePlayoff::where('TEMPORADA_idtemporada', $temporada->idtemporada)
            ->where('orden', 3)
            ->first();

        $cruceFinal = $faseFinal
            ? EnfrentamientoPlayoff::where('FASE_PLAYOFF_idfase_playoff', $faseFinal->idfase_playoff)
                ->where('numero_cruce', 1)
                ->first()
            : null;

        if (!$cruceFinal || !$cruceFinal->EQUIPO_idequipo_ganador) {
            return response()->json([
                'success' => false,
                'message' => 'Debe concluirse y registrarse el resultado de la Gran Final antes de oficializar al campeón (RN-10).',
            ], 422);
        }

        $campeonato = Campeonato::create([
            'TEMPORADA_idtemporada' => $temporada->idtemporada,
            'EQUIPO_idequipo' => $cruceFinal->EQUIPO_idequipo_ganador,
            'fecha_obtencion' => $datos['fecha_obtencion'] ?? now()->toDateString(),
        ]);
        $campeonato->load('equipo');

        return response()->json([
            'success' => true,
            'message' => 'Campeón oficializado correctamente.',
            'data' => $campeonato,
        ], 201);
    }
}
