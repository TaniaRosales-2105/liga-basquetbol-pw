<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipoHasTemporada;
use App\Models\Jornada;
use App\Models\JugadorHasEquipo;
use App\Models\Partido;
use App\Models\Temporada;
use App\Services\ClasificacionFibaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private ClasificacionFibaService $clasificacionService)
    {
    }

    public function resumen(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);
        if ($temporadaId <= 0) {
            $temporadaId = (int) (Temporada::activos()->orderByDesc('idtemporada')->value('idtemporada') ?? 0);
        }

        if ($temporadaId <= 0) {
            return response()->json([
                'success' => true,
                'data' => null,
            ]);
        }

        $temporada = Temporada::find($temporadaId);
        $equiposInscritos = EquipoHasTemporada::where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'inscrito')->count();
        $jugadoresActivos = JugadorHasEquipo::where('TEMPORADA_idtemporada', $temporadaId)->whereNull('fecha_baja')->count();

        $programados = Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'programado')->count();
        $finalizados = Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'finalizado')->count();
        $cancelados = Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('estado', 'cancelado')->count();

        $ultimaJornada = Jornada::where('TEMPORADA_idtemporada', $temporadaId)->max('numero_jornada') ?? 0;
        $posiciones = $this->clasificacionService->calcular($temporadaId);
        $topEquipos = array_slice($posiciones, 0, 8);

        return response()->json([
            'success' => true,
            'data' => [
                'temporada' => $temporada,
                'kpis' => [
                    'equipos_inscritos' => $equiposInscritos,
                    'cupo_equipos' => $temporada?->cupo_equipos ?? 19,
                    'jugadores_activos' => $jugadoresActivos,
                    'partidos_finalizados' => $finalizados,
                    'partidos_totales' => $programados + $finalizados,
                    'jornada_actual' => $ultimaJornada,
                ],
                'chart_puntos_equipos' => [
                    'labels' => array_column($topEquipos, 'nombre_corto'),
                    'puntos_favor' => array_column($topEquipos, 'pf'),
                    'puntos_contra' => array_column($topEquipos, 'pc'),
                ],
                'chart_estado_partidos' => [
                    'finalizados' => $finalizados,
                    'programados' => $programados,
                    'cancelados' => $cancelados,
                ],
            ],
        ]);
    }
}
