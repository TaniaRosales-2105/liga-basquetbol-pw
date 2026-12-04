<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\EntrenadorHasEquipo;
use App\Models\Equipo;
use App\Models\EquipoHasTemporada;
use App\Models\FasePlayoff;
use App\Models\Jornada;
use App\Models\JugadorHasEquipo;
use App\Models\JugadorHasPartido;
use App\Models\Partido;
use App\Models\Temporada;
use App\Services\ClasificacionFibaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicoController extends Controller
{
    public function __construct(private ClasificacionFibaService $clasificacionService)
    {
    }

    public function temporadas(): JsonResponse
    {
        $temporadas = Temporada::activos()
            ->orderByDesc('idtemporada')
            ->get(['idtemporada', 'nombre', 'division', 'cupo_equipos', 'puntos_victoria', 'puntos_derrota', 'fecha_inicio', 'fecha_fin', 'estado']);

        return response()->json([
            'success' => true,
            'data' => $temporadas,
        ]);
    }

    public function inicioResumen(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        if (!$temporadaId) {
            return response()->json(['success' => true, 'data' => null]);
        }

        $temporada = Temporada::find($temporadaId);
        $equiposCount = EquipoHasTemporada::where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'inscrito')->count();
        $jornadasCount = Jornada::where('TEMPORADA_idtemporada', $temporadaId)->count();
        $partidosTotales = Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('tipo', 'regular')->count();
        $partidosDisputados = Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('tipo', 'regular')->where('estado', 'finalizado')->count();

        $proximos = Partido::with(['jornada:idjornada,numero_jornada', 'cancha:idcancha,nombre', 'equipoLocal:idequipo,nombre,nombre_corto,logo', 'equipoVisitante:idequipo,nombre,nombre_corto,logo'])
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->where('estado', 'programado')
            ->orderBy('fecha_hora')
            ->limit(5)
            ->get();

        $ultimos = Partido::with(['jornada:idjornada,numero_jornada', 'cancha:idcancha,nombre', 'equipoLocal:idequipo,nombre,nombre_corto,logo', 'equipoVisitante:idequipo,nombre,nombre_corto,logo', 'resultado'])
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->where('estado', 'finalizado')
            ->orderByDesc('fecha_hora')
            ->limit(5)
            ->get();

        $campeon = Campeonato::with('equipo:idequipo,nombre,nombre_corto,logo')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'temporada' => $temporada,
                'kpis' => [
                    'equipos' => $equiposCount,
                    'jornadas' => $jornadasCount,
                    'partidos_disputados' => $partidosDisputados,
                    'partidos_totales' => $partidosTotales,
                ],
                'proximos_partidos' => $proximos,
                'ultimos_resultados' => $ultimos,
                'campeon' => $campeon,
            ],
        ]);
    }

    public function equipos(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        if (!$temporadaId) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $equipos = EquipoHasTemporada::with('equipo:idequipo,nombre,nombre_corto,localidad,logo')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->where('estado', 'inscrito')
            ->get()
            ->pluck('equipo')
            ->filter()
            ->sortBy('nombre')
            ->values();

        return response()->json([
            'success' => true,
            'data' => $equipos,
        ]);
    }

    public function plantillaEquipo(Request $request, int $equipoId): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        $equipo = Equipo::findOrFail($equipoId, ['idequipo', 'nombre', 'nombre_corto', 'localidad', 'logo']);

        $entrenadorAsignado = EntrenadorHasEquipo::with('entrenador:identrenador,nombre,apellidos')
            ->where('EQUIPO_idequipo', $equipoId)
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->whereNull('fecha_fin')
            ->first();

        $jugadores = JugadorHasEquipo::with('jugador:idjugador,nombre,apellidos,altura_cm')
            ->where('EQUIPO_idequipo', $equipoId)
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->whereNull('fecha_baja')
            ->orderBy('numero_camiseta')
            ->get()
            ->map(fn ($item): array => [
                'idjugador' => $item->JUGADOR_idjugador,
                'numero_camiseta' => $item->numero_camiseta,
                'posicion' => $item->posicion,
                'nombre_completo' => trim(($item->jugador->nombre ?? '') . ' ' . ($item->jugador->apellidos ?? '')),
                'altura_cm' => $item->jugador->altura_cm ?? null,
            ]);

        return response()->json([
            'success' => true,
            'equipo' => $equipo,
            'entrenador' => $entrenadorAsignado?->entrenador
                ? trim($entrenadorAsignado->entrenador->nombre . ' ' . $entrenadorAsignado->entrenador->apellidos)
                : 'Por asignar',
            'jugadores' => $jugadores,
        ]);
    }

    public function partidos(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        $jornadaId = (int) $request->query('jornada_id', 0);
        $equipoId = (int) $request->query('equipo_id', 0);
        $estado = (string) $request->query('estado', '');

        $query = Partido::with([
            'jornada:idjornada,numero_jornada',
            'cancha:idcancha,nombre,localidad',
            'equipoLocal:idequipo,nombre,nombre_corto,logo',
            'equipoVisitante:idequipo,nombre,nombre_corto,logo',
            'resultado',
        ])
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->orderBy('fecha_hora');

        if ($jornadaId > 0) {
            $query->where('JORNADA_idjornada', $jornadaId);
        }
        if ($equipoId > 0) {
            $query->where(function ($q) use ($equipoId): void {
                $q->where('EQUIPO_idequipo_local', $equipoId)
                    ->orWhere('EQUIPO_idequipo_visitante', $equipoId);
            });
        }
        if (in_array($estado, ['programado', 'finalizado'], true)) {
            $query->where('estado', $estado);
        }

        $jornadas = Jornada::where('TEMPORADA_idtemporada', $temporadaId)->orderBy('numero_jornada')->get();

        return response()->json([
            'success' => true,
            'jornadas' => $jornadas,
            'data' => $query->get(),
        ]);
    }

    public function posiciones(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        if (!$temporadaId) {
            return response()->json(['success' => true, 'data' => []]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->clasificacionService->calcular($temporadaId),
        ]);
    }

    public function estadisticas(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        if (!$temporadaId) {
            return response()->json(['success' => true, 'data' => [], 'lideres' => null]);
        }

        $filas = $this->obtenerEstadisticasAgregadas($temporadaId);

        $lideres = [
            'puntos' => collect($filas)->sortByDesc('puntos')->first(),
            'rebotes' => collect($filas)->sortByDesc('rebotes')->first(),
            'asistencias' => collect($filas)->sortByDesc('asistencias')->first(),
        ];

        return response()->json([
            'success' => true,
            'lideres' => $lideres,
            'data' => $filas,
        ]);
    }

    public function playoffs(Request $request): JsonResponse
    {
        $temporadaId = $this->resolverTemporadaId($request);
        if (!$temporadaId) {
            return response()->json(['success' => true, 'fases' => [], 'campeon' => null]);
        }

        $fases = FasePlayoff::with([
            'enfrentamientos.equipoSuperior:idequipo,nombre,nombre_corto,logo',
            'enfrentamientos.equipoInferior:idequipo,nombre,nombre_corto,logo',
            'enfrentamientos.equipoGanador:idequipo,nombre,nombre_corto,logo',
            'enfrentamientos.partido.cancha:idcancha,nombre',
            'enfrentamientos.partido.resultado',
        ])
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->orderBy('orden')
            ->get();

        $campeon = Campeonato::with('equipo:idequipo,nombre,nombre_corto,logo')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->first();

        return response()->json([
            'success' => true,
            'fases' => $fases,
            'campeon' => $campeon,
        ]);
    }

    public function obtenerEstadisticasAgregadas(int $temporadaId): array
    {
        $asignaciones = JugadorHasEquipo::with('equipo:idequipo,nombre,nombre_corto')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->get()
            ->keyBy('JUGADOR_idjugador');

        $registros = JugadorHasPartido::with('jugador:idjugador,nombre,apellidos')
            ->whereHas('partido', fn ($q) => $q->where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'finalizado'))
            ->get();

        $agrupado = [];
        foreach ($registros as $reg) {
            $jid = $reg->JUGADOR_idjugador;
            if (!isset($agrupado[$jid])) {
                $asig = $asignaciones->get($jid);
                $agrupado[$jid] = [
                    'jugador_id' => $jid,
                    'jugador' => trim(($reg->jugador->nombre ?? '') . ' ' . ($reg->jugador->apellidos ?? '')),
                    'equipo' => $asig?->equipo?->nombre ?? 'Sin equipo',
                    'pj' => 0,
                    'puntos' => 0,
                    'rebotes' => 0,
                    'asistencias' => 0,
                    'faltas' => 0,
                ];
            }
            $agrupado[$jid]['pj']++;
            $agrupado[$jid]['puntos'] += (int) $reg->puntos;
            $agrupado[$jid]['rebotes'] += (int) $reg->rebotes;
            $agrupado[$jid]['asistencias'] += (int) $reg->asistencias;
            $agrupado[$jid]['faltas'] += (int) $reg->faltas;
        }

        $lista = array_values($agrupado);
        usort($lista, fn (array $a, array $b): int => $b['puntos'] <=> $a['puntos']);

        return $lista;
    }

    private function resolverTemporadaId(Request $request): ?int
    {
        $id = (int) $request->query('temporada_id', 0);
        if ($id > 0) {
            return $id;
        }

        return Temporada::activos()->orderByDesc('idtemporada')->value('idtemporada');
    }
}
