<?php

namespace App\Services;

use App\Models\EquipoHasTemporada;
use App\Models\Jornada;
use App\Models\Partido;
use App\Models\PartidoHasArbitro;
use App\Models\Temporada;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CalendarioService
{
    public const DURACION_MINUTOS = 120;

    /**
     * Valida que la cancha no tenga otro partido no cancelado cuya ventana de
     * 120 minutos se traslape con $fechaHora.
     */
    public function existeTraslapeCancha(int $canchaId, string $fechaHora, ?int $excluirPartidoId = null): bool
    {
        $inicio = Carbon::parse($fechaHora);
        $ventanaInicio = $inicio->copy()->subMinutes(self::DURACION_MINUTOS - 1);
        $ventanaFin = $inicio->copy()->addMinutes(self::DURACION_MINUTOS - 1);

        $query = Partido::where('CANCHA_idcancha', $canchaId)
            ->where('estado', '!=', 'cancelado')
            ->whereBetween('fecha_hora', [$ventanaInicio->format('Y-m-d H:i:s'), $ventanaFin->format('Y-m-d H:i:s')]);

        if ($excluirPartidoId !== null) {
            $query->where('idpartido', '!=', $excluirPartidoId);
        }

        return $query->exists();
    }

    /**
     * Valida que el árbitro no tenga otro partido no cancelado en ventana de 120 min.
     */
    public function existeTraslapeArbitro(int $arbitroId, string $fechaHora, ?int $excluirPartidoId = null): bool
    {
        $inicio = Carbon::parse($fechaHora);
        $ventanaInicio = $inicio->copy()->subMinutes(self::DURACION_MINUTOS - 1);
        $ventanaFin = $inicio->copy()->addMinutes(self::DURACION_MINUTOS - 1);

        return PartidoHasArbitro::where('ARBITRO_idarbitro', $arbitroId)
            ->whereHas('partido', function ($q) use ($ventanaInicio, $ventanaFin, $excluirPartidoId): void {
                $q->where('estado', '!=', 'cancelado')
                    ->whereBetween('fecha_hora', [$ventanaInicio->format('Y-m-d H:i:s'), $ventanaFin->format('Y-m-d H:i:s')]);
                if ($excluirPartidoId !== null) {
                    $q->where('idpartido', '!=', $excluirPartidoId);
                }
            })
            ->exists();
    }

    /**
     * Verifica si dos equipos ya tienen un duelo regular en la temporada (A vs B o B vs A).
     */
    public function existeCruceRegular(int $temporadaId, int $equipoA, int $equipoB, ?int $excluirPartidoId = null): bool
    {
        $query = Partido::where('TEMPORADA_idtemporada', $temporadaId)
            ->where('tipo', 'regular')
            ->where('estado', '!=', 'cancelado')
            ->where(function ($q) use ($equipoA, $equipoB): void {
                $q->where(function ($q1) use ($equipoA, $equipoB): void {
                    $q1->where('EQUIPO_idequipo_local', $equipoA)
                        ->where('EQUIPO_idequipo_visitante', $equipoB);
                })->orWhere(function ($q2) use ($equipoA, $equipoB): void {
                    $q2->where('EQUIPO_idequipo_local', $equipoB)
                        ->where('EQUIPO_idequipo_visitante', $equipoA);
                });
            });

        if ($excluirPartidoId !== null) {
            $query->where('idpartido', '!=', $excluirPartidoId);
        }

        return $query->exists();
    }

    /**
     * Genera automáticamente el rol todos contra todos a 1 vuelta (Round-Robin).
     * Con 19 equipos genera 19 jornadas de 9 partidos + 1 descanso (171 partidos).
     */
    public function generarRoundRobin(int $temporadaId, int $canchaDefaultId, string $fechaBase): array
    {
        $temporada = Temporada::findOrFail($temporadaId);
        if ($temporada->estado === 'finalizada') {
            throw new RuntimeException('No se puede generar calendario en una temporada finalizada.');
        }

        if (Partido::where('TEMPORADA_idtemporada', $temporadaId)->where('tipo', 'regular')->exists()) {
            throw new RuntimeException('Ya existen partidos regulares registrados en esta temporada.');
        }

        $equipos = EquipoHasTemporada::where('TEMPORADA_idtemporada', $temporadaId)
            ->where('estado', 'inscrito')
            ->pluck('EQUIPO_idequipo')
            ->values()
            ->all();

        $cantidad = count($equipos);
        if ($cantidad < 2) {
            throw new RuntimeException('Se requieren al menos 2 equipos inscritos para generar el calendario.');
        }

        if ($cantidad % 2 !== 0) {
            $equipos[] = null; // Equipo fantasma para descanso (bye)
        }

        $n = count($equipos);
        $numJornadas = $n - 1;
        $mitad = $n / 2;
        $inicioBase = Carbon::parse($fechaBase)->startOfDay()->addHours(10);

        return DB::transaction(function () use ($temporadaId, $canchaDefaultId, $equipos, $n, $numJornadas, $mitad, $inicioBase): array {
            $totalPartidos = 0;
            $rotacion = $equipos;

            for ($j = 1; $j <= $numJornadas; $j++) {
                $fechaJornada = $inicioBase->copy()->addWeeks($j - 1);
                $jornada = Jornada::firstOrCreate(
                    [
                        'TEMPORADA_idtemporada' => $temporadaId,
                        'numero_jornada' => $j,
                    ],
                    [
                        'fecha_inicio' => $fechaJornada->toDateString(),
                        'fecha_fin' => $fechaJornada->copy()->addDays(2)->toDateString(),
                    ]
                );

                $slotHora = 0;
                for ($i = 0; $i < $mitad; $i++) {
                    $local = $rotacion[$i];
                    $visitante = $rotacion[$n - 1 - $i];

                    if ($local === null || $visitante === null) {
                        continue; // Descanso (bye)
                    }

                    // Alternar localía en jornadas pares
                    if ($j % 2 === 0) {
                        [$local, $visitante] = [$visitante, $local];
                    }

                    // Separar cada partido 2 horas (120 min) en la misma jornada para evitar traslape de cancha
                    $diaOffset = intdiv($slotHora, 4);
                    $horaDia = ($slotHora % 4) * 2;
                    $fechaPartido = $fechaJornada->copy()->addDays($diaOffset)->addHours($horaDia);

                    Partido::create([
                        'fecha_hora' => $fechaPartido->format('Y-m-d H:i:s'),
                        'tipo' => 'regular',
                        'estado' => 'programado',
                        'TEMPORADA_idtemporada' => $temporadaId,
                        'JORNADA_idjornada' => $jornada->idjornada,
                        'CANCHA_idcancha' => $canchaDefaultId,
                        'EQUIPO_idequipo_local' => $local,
                        'EQUIPO_idequipo_visitante' => $visitante,
                    ]);

                    $slotHora++;
                    $totalPartidos++;
                }

                // Rotar elementos 1..n-1 manteniendo fijo el índice 0
                $fijo = $rotacion[0];
                $resto = array_slice($rotacion, 1);
                $ultimo = array_pop($resto);
                array_unshift($resto, $ultimo);
                $rotacion = array_merge([$fijo], $resto);
            }

            return [
                'jornadas_generadas' => $numJornadas,
                'partidos_generados' => $totalPartidos,
            ];
        });
    }
}
