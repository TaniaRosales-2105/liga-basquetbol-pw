<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\EquipoHasTemporada;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);

        $query = EquipoHasTemporada::with(['equipo', 'temporada'])
            ->orderByDesc('idinscripcion');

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
            'equipo_id' => ['required', 'integer', 'exists:equipo,idequipo'],
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'fecha_inscripcion' => ['nullable', 'date'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);
        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden inscribir equipos en una temporada finalizada.',
            ], 422);
        }

        $equipo = Equipo::findOrFail($datos['equipo_id']);
        if (!$equipo->activo) {
            return response()->json([
                'success' => false,
                'message' => 'El equipo seleccionado está inactivo.',
            ], 422);
        }

        $existente = EquipoHasTemporada::where('EQUIPO_idequipo', $datos['equipo_id'])
            ->where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->first();

        $inscritosActuales = EquipoHasTemporada::where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->where('estado', 'inscrito')
            ->count();

        if ($existente) {
            if ($existente->estado === 'inscrito') {
                return response()->json([
                    'success' => false,
                    'message' => 'El equipo ya está inscrito en esta temporada (RN-01).',
                ], 422);
            }

            if ($inscritosActuales >= $temporada->cupo_equipos) {
                return response()->json([
                    'success' => false,
                    'message' => "Se alcanzó el cupo máximo de {$temporada->cupo_equipos} equipos (RN-02).",
                ], 422);
            }

            $existente->estado = 'inscrito';
            $existente->fecha_inscripcion = $datos['fecha_inscripcion'] ?? now()->toDateString();
            $existente->save();
            $existente->load('equipo');

            return response()->json([
                'success' => true,
                'message' => 'Equipo reincorporado a la temporada.',
                'data' => $existente,
            ]);
        }

        if ($inscritosActuales >= $temporada->cupo_equipos) {
            return response()->json([
                'success' => false,
                'message' => "Se alcanzó el cupo máximo de {$temporada->cupo_equipos} equipos (RN-02).",
            ], 422);
        }

        $inscripcion = EquipoHasTemporada::create([
            'EQUIPO_idequipo' => $datos['equipo_id'],
            'TEMPORADA_idtemporada' => $datos['temporada_id'],
            'fecha_inscripcion' => $datos['fecha_inscripcion'] ?? now()->toDateString(),
            'estado' => 'inscrito',
        ]);
        $inscripcion->load('equipo');

        return response()->json([
            'success' => true,
            'message' => 'Equipo inscrito en la temporada.',
            'data' => $inscripcion,
        ], 201);
    }

    public function retirar(int $id): JsonResponse
    {
        $inscripcion = EquipoHasTemporada::with('temporada')->findOrFail($id);

        if ($inscripcion->temporada && $inscripcion->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar inscripciones de una temporada finalizada.',
            ], 422);
        }

        $inscripcion->estado = 'retirado';
        $inscripcion->save();

        return response()->json([
            'success' => true,
            'message' => 'Equipo marcado como retirado de la temporada (baja lógica).',
            'data' => $inscripcion,
        ]);
    }
}
