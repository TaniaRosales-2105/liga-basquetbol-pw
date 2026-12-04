<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entrenador;
use App\Models\EntrenadorHasEquipo;
use App\Models\EquipoHasTemporada;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntrenadorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Entrenador::orderBy('apellidos')->orderBy('nombre');
        if ($request->boolean('solo_activos')) {
            $query->activos();
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\s]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'telefono' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
            'telefono.regex' => 'El teléfono solo debe contener entre 7 y 15 dígitos numéricos.',
        ]);

        $entrenador = Entrenador::create([
            ...$datos,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Entrenador registrado correctamente.',
            'data' => $entrenador,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $entrenador = Entrenador::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\s]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'telefono' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
            'telefono.regex' => 'El teléfono solo debe contener entre 7 y 15 dígitos numéricos.',
        ]);

        $entrenador->update($datos);

        return response()->json([
            'success' => true,
            'message' => 'Entrenador actualizado correctamente.',
            'data' => $entrenador,
        ]);
    }

    public function toggleEstado(int $id): JsonResponse
    {
        $entrenador = Entrenador::findOrFail($id);
        $entrenador->activo = !$entrenador->activo;
        $entrenador->save();

        return response()->json([
            'success' => true,
            'message' => $entrenador->activo ? 'Entrenador activado.' : 'Entrenador dado de baja lógica.',
            'data' => $entrenador,
        ]);
    }

    public function asignaciones(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);

        $query = EntrenadorHasEquipo::with(['entrenador', 'equipo', 'temporada'])
            ->orderByDesc('identrenador_equipo');

        if ($temporadaId > 0) {
            $query->where('TEMPORADA_idtemporada', $temporadaId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function asignar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'entrenador_id' => ['required', 'integer', 'exists:entrenador,identrenador'],
            'equipo_id' => ['required', 'integer', 'exists:equipo,idequipo'],
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);
        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar asignaciones de una temporada finalizada.',
            ], 422);
        }

        $inscrito = EquipoHasTemporada::where('EQUIPO_idequipo', $datos['equipo_id'])
            ->where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->where('estado', 'inscrito')
            ->exists();

        if (!$inscrito) {
            return response()->json([
                'success' => false,
                'message' => 'El equipo no está inscrito en la temporada seleccionada.',
            ], 422);
        }

        $asignacion = EntrenadorHasEquipo::updateOrCreate(
            [
                'ENTRENADOR_identrenador' => $datos['entrenador_id'],
                'EQUIPO_idequipo' => $datos['equipo_id'],
                'TEMPORADA_idtemporada' => $datos['temporada_id'],
            ],
            [
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
            ]
        );
        $asignacion->load(['entrenador', 'equipo', 'temporada']);

        return response()->json([
            'success' => true,
            'message' => 'Entrenador asignado al equipo correctamente.',
            'data' => $asignacion,
        ], 201);
    }
}
