<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jornada;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JornadaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);

        $query = Jornada::orderBy('numero_jornada');
        if ($temporadaId > 0) {
            $query->where('TEMPORADA_idtemporada', $temporadaId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'numero_jornada' => ['required', 'integer', 'min:1'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);
        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden crear jornadas en una temporada finalizada.',
            ], 422);
        }

        $existe = Jornada::where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->where('numero_jornada', $datos['numero_jornada'])
            ->exists();

        if ($existe) {
            return response()->json([
                'success' => false,
                'message' => 'Ese número de jornada ya existe en la temporada.',
            ], 422);
        }

        $jornada = Jornada::create([
            'TEMPORADA_idtemporada' => $datos['temporada_id'],
            'numero_jornada' => $datos['numero_jornada'],
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jornada creada correctamente.',
            'data' => $jornada,
        ], 201);
    }
}
