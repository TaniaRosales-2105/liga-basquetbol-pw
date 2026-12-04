<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipoHasTemporada;
use App\Models\Jornada;
use App\Models\Partido;
use App\Models\Temporada;
use App\Services\CalendarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PartidoController extends Controller
{
    public function __construct(private CalendarioService $calendarioService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);
        $jornadaId = (int) $request->query('jornada_id', 0);

        $query = Partido::with([
            'jornada',
            'cancha',
            'equipoLocal',
            'equipoVisitante',
            'resultado',
            'arbitrosAsignados.arbitro',
        ])->orderBy('fecha_hora');

        if ($temporadaId > 0) {
            $query->where('TEMPORADA_idtemporada', $temporadaId);
        }
        if ($jornadaId > 0) {
            $query->where('JORNADA_idjornada', $jornadaId);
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
            'jornada_id' => ['required', 'integer', 'exists:jornada,idjornada'],
            'cancha_id' => ['required', 'integer', 'exists:cancha,idcancha'],
            'local_id' => ['required', 'integer', 'exists:equipo,idequipo', 'different:visitante_id'],
            'visitante_id' => ['required', 'integer', 'exists:equipo,idequipo'],
            'fecha_hora' => ['required', 'date'],
        ]);

        $temporada = Temporada::findOrFail($datos['temporada_id']);
        if ($temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden programar partidos en una temporada finalizada.',
            ], 422);
        }

        $jornada = Jornada::findOrFail($datos['jornada_id']);
        if ((int) $jornada->TEMPORADA_idtemporada !== (int) $datos['temporada_id']) {
            return response()->json([
                'success' => false,
                'message' => 'La jornada no pertenece a la temporada seleccionada.',
            ], 422);
        }

        $inscritos = EquipoHasTemporada::where('TEMPORADA_idtemporada', $datos['temporada_id'])
            ->where('estado', 'inscrito')
            ->whereIn('EQUIPO_idequipo', [$datos['local_id'], $datos['visitante_id']])
            ->count();

        if ($inscritos < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Ambos equipos deben estar inscritos en la temporada (RN-04).',
            ], 422);
        }

        if ($this->calendarioService->existeCruceRegular($datos['temporada_id'], $datos['local_id'], $datos['visitante_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un enfrentamiento regular entre estos dos equipos en la temporada (RN-05).',
            ], 422);
        }

        if ($this->calendarioService->existeTraslapeCancha($datos['cancha_id'], $datos['fecha_hora'])) {
            return response()->json([
                'success' => false,
                'message' => 'La cancha ya tiene un partido programado dentro de la ventana de 120 minutos (RN-12).',
            ], 422);
        }

        $partido = Partido::create([
            'fecha_hora' => $datos['fecha_hora'],
            'tipo' => 'regular',
            'estado' => 'programado',
            'TEMPORADA_idtemporada' => $datos['temporada_id'],
            'JORNADA_idjornada' => $datos['jornada_id'],
            'CANCHA_idcancha' => $datos['cancha_id'],
            'EQUIPO_idequipo_local' => $datos['local_id'],
            'EQUIPO_idequipo_visitante' => $datos['visitante_id'],
        ]);
        $partido->load(['jornada', 'cancha', 'equipoLocal', 'equipoVisitante']);

        return response()->json([
            'success' => true,
            'message' => 'Partido programado correctamente.',
            'data' => $partido,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $partido = Partido::with('temporada')->findOrFail($id);

        if ($partido->temporada && $partido->temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden editar partidos de una temporada finalizada.',
            ], 422);
        }

        $datos = $request->validate([
            'cancha_id' => ['required', 'integer', 'exists:cancha,idcancha'],
            'fecha_hora' => ['required', 'date'],
            'estado' => ['nullable', 'in:programado,cancelado'],
        ]);

        if ($this->calendarioService->existeTraslapeCancha($datos['cancha_id'], $datos['fecha_hora'], $partido->idpartido)) {
            return response()->json([
                'success' => false,
                'message' => 'Conflicto de horario en la cancha seleccionada (ventana 120 min).',
            ], 422);
        }

        $partido->CANCHA_idcancha = $datos['cancha_id'];
        $partido->fecha_hora = $datos['fecha_hora'];
        if (!empty($datos['estado']) && $partido->estado !== 'finalizado') {
            $partido->estado = $datos['estado'];
        }
        $partido->save();
        $partido->load(['jornada', 'cancha', 'equipoLocal', 'equipoVisitante', 'resultado']);

        return response()->json([
            'success' => true,
            'message' => 'Partido actualizado correctamente.',
            'data' => $partido,
        ]);
    }

    public function generarCalendario(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
            'cancha_id' => ['required', 'integer', 'exists:cancha,idcancha'],
            'fecha_inicio' => ['required', 'date'],
        ]);

        try {
            $resumen = $this->calendarioService->generarRoundRobin(
                $datos['temporada_id'],
                $datos['cancha_id'],
                $datos['fecha_inicio']
            );

            return response()->json([
                'success' => true,
                'message' => "Calendario generado: {$resumen['jornadas_generadas']} jornadas y {$resumen['partidos_generados']} partidos.",
                'data' => $resumen,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
