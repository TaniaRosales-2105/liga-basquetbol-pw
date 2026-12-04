<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipoHasTemporada;
use App\Models\Jugador;
use App\Models\JugadorHasEquipo;
use App\Models\Temporada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlantillaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);
        $equipoId = (int) $request->query('equipo_id', 0);

        $query = JugadorHasEquipo::with(['jugador', 'equipo', 'temporada'])
            ->orderBy('numero_camiseta');

        if ($temporadaId > 0) {
            $query->where('TEMPORADA_idtemporada', $temporadaId);
        }
        if ($equipoId > 0) {
            $query->where('EQUIPO_idequipo', $equipoId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function asignar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'jugador_id' => ['required', 'integer', 'exists:jugador,idjugador'],
            'equipo_id' => ['required', 'integer', 'exists:equipo,idequipo'],
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'numero_camiseta' => ['required', 'integer', 'min:0', 'max:99'],
            'posicion' => ['nullable', 'string', 'max:30'],
            'fecha_alta' => ['required', 'date'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);
        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar plantillas de una temporada finalizada.',
            ], 422);
        }

        $jugador = Jugador::findOrFail($datos['jugador_id']);
        if (!$jugador->activo) {
            return response()->json([
                'success' => false,
                'message' => 'El jugador está inactivo.',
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

        // RN-03: Máximo un equipo activo por jugador dentro de la misma temporada
        $asignacionActiva = JugadorHasEquipo::where('JUGADOR_idjugador', $datos['jugador_id'])
            ->where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->whereNull('fecha_baja')
            ->first();

        if ($asignacionActiva) {
            return response()->json([
                'success' => false,
                'message' => 'El jugador ya tiene una asignación activa en esta temporada (RN-03).',
            ], 422);
        }

        // Dorsal único dentro del mismo equipo y temporada
        $dorsalOcupado = JugadorHasEquipo::where('EQUIPO_idequipo', $datos['equipo_id'])
            ->where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->where('numero_camiseta', $datos['numero_camiseta'])
            ->whereNull('fecha_baja')
            ->exists();

        if ($dorsalOcupado) {
            return response()->json([
                'success' => false,
                'message' => "El dorsal #{$datos['numero_camiseta']} ya está ocupado en este equipo.",
            ], 422);
        }

        // Si ya estuvo antes en el mismo equipo y temporada y fue dado de baja, reactivar o evitar duplicado único
        $previo = JugadorHasEquipo::where('JUGADOR_idjugador', $datos['jugador_id'])
            ->where('EQUIPO_idequipo', $datos['equipo_id'])
            ->where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->first();

        if ($previo) {
            $previo->update([
                'numero_camiseta' => $datos['numero_camiseta'],
                'posicion' => $datos['posicion'] ?? null,
                'fecha_alta' => $datos['fecha_alta'],
                'fecha_baja' => null,
            ]);
            $previo->load(['jugador', 'equipo']);

            return response()->json([
                'success' => true,
                'message' => 'Jugador reasignado a la plantilla.',
                'data' => $previo,
            ]);
        }

        $asignacion = JugadorHasEquipo::create([
            'JUGADOR_idjugador' => $datos['jugador_id'],
            'EQUIPO_idequipo' => $datos['equipo_id'],
            'TEMPORADA_idtemporada' => $datos['temporada_id'],
            'numero_camiseta' => $datos['numero_camiseta'],
            'posicion' => $datos['posicion'] ?? null,
            'fecha_alta' => $datos['fecha_alta'],
        ]);
        $asignacion->load(['jugador', 'equipo']);

        return response()->json([
            'success' => true,
            'message' => 'Jugador asignado a la plantilla.',
            'data' => $asignacion,
        ], 201);
    }

    public function darBaja(Request $request, int $id): JsonResponse
    {
        $registro = JugadorHasEquipo::with('temporada')->findOrFail($id);

        if ($registro->temporada && $registro->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden modificar plantillas de una temporada finalizada.',
            ], 422);
        }

        $datos = $request->validate([
            'fecha_baja' => ['nullable', 'date', 'after_or_equal:' . $registro->fecha_alta],
        ]);

        $registro->fecha_baja = $datos['fecha_baja'] ?? max($registro->fecha_alta, now()->toDateString());
        $registro->save();

        return response()->json([
            'success' => true,
            'message' => 'Jugador dado de baja de la plantilla conservando historial.',
            'data' => $registro,
        ]);
    }
}
