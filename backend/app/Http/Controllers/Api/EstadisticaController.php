<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JugadorHasEquipo;
use App\Models\JugadorHasPartido;
use App\Models\Partido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EstadisticaController extends Controller
{
    public function porPartido(int $partidoId): JsonResponse
    {
        $partido = Partido::with(['equipoLocal', 'equipoVisitante'])->findOrFail($partidoId);

        $plantillaLocal = JugadorHasEquipo::with('jugador')
            ->where('TEMPORADA_idtemporada', $partido->TEMPORADA_idtemporada)
            ->where('EQUIPO_idequipo', $partido->EQUIPO_idequipo_local)
            ->whereNull('fecha_baja')
            ->orderBy('numero_camiseta')
            ->get();

        $plantillaVisitante = JugadorHasEquipo::with('jugador')
            ->where('TEMPORADA_idtemporada', $partido->TEMPORADA_idtemporada)
            ->where('EQUIPO_idequipo', $partido->EQUIPO_idequipo_visitante)
            ->whereNull('fecha_baja')
            ->orderBy('numero_camiseta')
            ->get();

        $existentes = JugadorHasPartido::where('PARTIDO_idpartido', $partidoId)
            ->get()
            ->keyBy('JUGADOR_idjugador');

        $mapear = function ($lista, string $lado, string $nombreEquipo) use ($existentes): array {
            return $lista->map(function ($item) use ($lado, $nombreEquipo, $existentes): array {
                $est = $existentes->get($item->JUGADOR_idjugador);
                return [
                    'jugador_id' => $item->JUGADOR_idjugador,
                    'lado' => $lado,
                    'equipo' => $nombreEquipo,
                    'numero_camiseta' => $item->numero_camiseta,
                    'nombre_completo' => trim(($item->jugador->nombre ?? '') . ' ' . ($item->jugador->apellidos ?? '')),
                    'puntos' => $est->puntos ?? 0,
                    'rebotes' => $est->rebotes ?? 0,
                    'asistencias' => $est->asistencias ?? 0,
                    'faltas' => $est->faltas ?? 0,
                ];
            })->values()->all();
        };

        return response()->json([
            'success' => true,
            'partido' => $partido,
            'data' => array_merge(
                $mapear($plantillaLocal, 'LOCAL', $partido->equipoLocal->nombre ?? 'Local'),
                $mapear($plantillaVisitante, 'VISITANTE', $partido->equipoVisitante->nombre ?? 'Visitante')
            ),
        ]);
    }

    public function guardarBatch(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'partido_id' => ['required', 'integer', 'exists:partido,idpartido'],
            'estadisticas' => ['required', 'array', 'min:1'],
            'estadisticas.*.jugador_id' => ['required', 'integer', 'exists:jugador,idjugador'],
            'estadisticas.*.puntos' => ['required', 'integer', 'min:0'],
            'estadisticas.*.rebotes' => ['required', 'integer', 'min:0'],
            'estadisticas.*.asistencias' => ['required', 'integer', 'min:0'],
            'estadisticas.*.faltas' => ['required', 'integer', 'min:0'],
        ]);

        $partido = Partido::with('temporada')->findOrFail($datos['partido_id']);
        if ($partido->temporada && $partido->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden editar estadísticas de una temporada finalizada.',
            ], 422);
        }

        // Jugadores habilitados de ambos equipos en la temporada (RN-11)
        $jugadoresHabilitados = JugadorHasEquipo::where('TEMPORADA_idtemporada', $partido->TEMPORADA_idtemporada)
            ->whereIn('EQUIPO_idequipo', [$partido->EQUIPO_idequipo_local, $partido->EQUIPO_idequipo_visitante])
            ->pluck('JUGADOR_idjugador')
            ->all();

        foreach ($datos['estadisticas'] as $fila) {
            if (!in_array((int) $fila['jugador_id'], $jugadoresHabilitados, true)) {
                return response()->json([
                    'success' => false,
                    'message' => "El jugador ID {$fila['jugador_id']} no está habilitado en ninguno de los dos equipos de este partido (RN-11).",
                ], 422);
            }
        }

        DB::transaction(function () use ($datos): void {
            foreach ($datos['estadisticas'] as $fila) {
                JugadorHasPartido::updateOrCreate(
                    [
                        'JUGADOR_idjugador' => $fila['jugador_id'],
                        'PARTIDO_idpartido' => $datos['partido_id'],
                    ],
                    [
                        'puntos' => $fila['puntos'],
                        'rebotes' => $fila['rebotes'],
                        'asistencias' => $fila['asistencias'],
                        'faltas' => $fila['faltas'],
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Estadísticas individuales guardadas correctamente.',
        ]);
    }
}
