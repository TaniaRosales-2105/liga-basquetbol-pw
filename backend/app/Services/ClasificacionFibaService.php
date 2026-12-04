<?php

namespace App\Services;

use App\Models\EquipoHasTemporada;
use App\Models\Partido;
use App\Models\Temporada;

class ClasificacionFibaService
{
    /**
     * Calcula la tabla de posiciones bajo estándar FIBA:
     * 2 pts victoria, 1 pt derrota, solo partidos regulares finalizados.
     * Desempate: 1) Puntos, 2) Duelo directo, 3) Diferencia de puntos, 4) Puntos a favor.
     */
    public function calcular(int $temporadaId): array
    {
        $temporada = Temporada::findOrFail($temporadaId);
        $ptsVictoria = $temporada->puntos_victoria ?? 2;
        $ptsDerrota = $temporada->puntos_derrota ?? 1;

        $inscripciones = EquipoHasTemporada::with('equipo')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->where('estado', 'inscrito')
            ->get();

        $tabla = [];
        foreach ($inscripciones as $ins) {
            if (!$ins->equipo) {
                continue;
            }
            $id = $ins->EQUIPO_idequipo;
            $tabla[$id] = [
                'idequipo' => $id,
                'equipo' => $ins->equipo->nombre,
                'nombre_corto' => $ins->equipo->nombre_corto,
                'logo' => $ins->equipo->logo,
                'pj' => 0,
                'pg' => 0,
                'pp' => 0,
                'pf' => 0,
                'pc' => 0,
                'dif' => 0,
                'puntos' => 0,
            ];
        }

        $partidos = Partido::with('resultado')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->where('tipo', 'regular')
            ->where('estado', 'finalizado')
            ->get();

        // Registro de duelos directos para criterio de desempate FIBA
        $duelosDirectos = [];

        foreach ($partidos as $partido) {
            if (!$partido->resultado) {
                continue;
            }

            $localId = $partido->EQUIPO_idequipo_local;
            $visId = $partido->EQUIPO_idequipo_visitante;

            if (!isset($tabla[$localId]) || !isset($tabla[$visId])) {
                continue;
            }

            $pl = (int) $partido->resultado->puntos_local;
            $pv = (int) $partido->resultado->puntos_visitante;

            $tabla[$localId]['pj']++;
            $tabla[$localId]['pf'] += $pl;
            $tabla[$localId]['pc'] += $pv;

            $tabla[$visId]['pj']++;
            $tabla[$visId]['pf'] += $pv;
            $tabla[$visId]['pc'] += $pl;

            if ($pl > $pv) {
                $tabla[$localId]['pg']++;
                $tabla[$localId]['puntos'] += $ptsVictoria;
                $tabla[$visId]['pp']++;
                $tabla[$visId]['puntos'] += $ptsDerrota;
                $duelosDirectos[$localId][$visId] = ($duelosDirectos[$localId][$visId] ?? 0) + 1;
            } elseif ($pv > $pl) {
                $tabla[$visId]['pg']++;
                $tabla[$visId]['puntos'] += $ptsVictoria;
                $tabla[$localId]['pp']++;
                $tabla[$localId]['puntos'] += $ptsDerrota;
                $duelosDirectos[$visId][$localId] = ($duelosDirectos[$visId][$localId] ?? 0) + 1;
            }
        }

        foreach ($tabla as &$fila) {
            $fila['dif'] = $fila['pf'] - $fila['pc'];
        }
        unset($fila);

        $filas = array_values($tabla);

        usort($filas, function (array $a, array $b) use ($duelosDirectos): int {
            if ($a['puntos'] !== $b['puntos']) {
                return $b['puntos'] <=> $a['puntos'];
            }

            // Criterio 2: duelo directo cuando empatan en puntos
            $aSobreB = $duelosDirectos[$a['idequipo']][$b['idequipo']] ?? 0;
            $bSobreA = $duelosDirectos[$b['idequipo']][$a['idequipo']] ?? 0;
            if ($aSobreB !== $bSobreA) {
                return $bSobreA <=> $aSobreB;
            }

            // Criterio 3: diferencia de puntos
            if ($a['dif'] !== $b['dif']) {
                return $b['dif'] <=> $a['dif'];
            }

            // Criterio 4: puntos a favor
            if ($a['pf'] !== $b['pf']) {
                return $b['pf'] <=> $a['pf'];
            }

            return strcmp($a['equipo'], $b['equipo']);
        });

        foreach ($filas as $idx => &$fila) {
            $fila['posicion'] = $idx + 1;
            $fila['clasifica_playoffs'] = ($idx + 1) <= 8;
        }
        unset($fila);

        return $filas;
    }
}
