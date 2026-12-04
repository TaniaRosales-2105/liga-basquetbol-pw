<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TemporadaController extends Controller
{
    public function index(): JsonResponse
    {
        $temporadas = Temporada::withCount([
            'inscripciones as equipos_inscritos_count' => fn ($q) => $q->where('estado', 'inscrito'),
        ])
            ->where('activo', true)
            ->orderByDesc('idtemporada')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $temporadas,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:temporada,nombre'],
            'division' => ['nullable', 'string', 'max:60'],
            'cupo_equipos' => ['required', 'integer', 'min:2', 'max:50'],
            'puntos_victoria' => ['required', 'integer', 'min:1', 'max:10'],
            'puntos_derrota' => ['required', 'integer', 'min:0', 'max:5'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'estado' => ['nullable', Rule::in(['planificada', 'en_curso'])],
        ]);

        $temporada = Temporada::create([
            'nombre' => $datos['nombre'],
            'division' => $datos['division'] ?? 'Varonil División 1',
            'cupo_equipos' => $datos['cupo_equipos'],
            'puntos_victoria' => $datos['puntos_victoria'],
            'puntos_derrota' => $datos['puntos_derrota'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'estado' => $datos['estado'] ?? 'en_curso',
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Temporada creada correctamente.',
            'data' => $temporada,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $temporada = Temporada::findOrFail($id);

        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar una temporada finalizada (RN-14).',
            ], 422);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('temporada', 'nombre')->ignore($id, 'idtemporada')],
            'division' => ['nullable', 'string', 'max:60'],
            'cupo_equipos' => ['required', 'integer', 'min:2', 'max:50'],
            'puntos_victoria' => ['required', 'integer', 'min:1', 'max:10'],
            'puntos_derrota' => ['required', 'integer', 'min:0', 'max:5'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'estado' => ['nullable', Rule::in(['planificada', 'en_curso'])],
        ]);

        $inscritos = $temporada->inscripciones()->where('estado', 'inscrito')->count();
        if ($datos['cupo_equipos'] < $inscritos) {
            return response()->json([
                'success' => false,
                'message' => "El cupo no puede ser menor a los {$inscritos} equipos ya inscritos.",
            ], 422);
        }

        $temporada->update([
            'nombre' => $datos['nombre'],
            'division' => $datos['division'] ?? $temporada->division,
            'cupo_equipos' => $datos['cupo_equipos'],
            'puntos_victoria' => $datos['puntos_victoria'],
            'puntos_derrota' => $datos['puntos_derrota'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'estado' => $datos['estado'] ?? $temporada->estado,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Temporada actualizada correctamente.',
            'data' => $temporada,
        ]);
    }

    public function cerrar(int $id): JsonResponse
    {
        $temporada = Temporada::findOrFail($id);

        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'La temporada ya se encuentra finalizada.',
            ], 422);
        }

        $temporada->estado = 'finalizada';
        $temporada->save();

        return response()->json([
            'success' => true,
            'message' => 'Temporada cerrada correctamente. Su historial quedó protegido en modo lectura.',
            'data' => $temporada,
        ]);
    }
}
