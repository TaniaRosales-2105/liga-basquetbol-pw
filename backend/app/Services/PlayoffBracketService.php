<?php

namespace App\Services;

use App\Models\EnfrentamientoPlayoff;
use App\Models\FasePlayoff;
use App\Models\Partido;
use App\Models\Temporada;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlayoffBracketService
{
    public function __construct(private ClasificacionFibaService $clasificacionService)
    {
    }

    /**
     * Genera las 3 fases (Cuartos, Semifinales, Final) y los 4 cruces de Cuartos
     * a partir del Top 8 FIBA en cuadro fijo: 1v8, 4v5, 2v7, 3v6.
     */
    public function generarCuadro(int $temporadaId): array
    {
        $temporada = Temporada::findOrFail($temporadaId);
        if ($temporada->estado === 'finalizada') {
            throw new RuntimeException('No se pueden generar playoffs en una temporada finalizada.');
        }

        if (FasePlayoff::where('TEMPORADA_idtemporada', $temporadaId)->exists()) {
            throw new RuntimeException('El cuadro de playoffs ya fue generado para esta temporada.');
        }

        $posiciones = $this->clasificacionService->calcular($temporadaId);
        if (count($posiciones) < 8) {
            throw new RuntimeException('Se requieren al menos 8 equipos inscritos para generar los playoffs.');
        }

        $top8 = array_slice($posiciones, 0, 8);

        return DB::transaction(function () use ($temporadaId, $top8): array {
            $cuartos = FasePlayoff::create([
                'nombre' => 'Cuartos de Final',
                'orden' => 1,
                'TEMPORADA_idtemporada' => $temporadaId,
            ]);

            $semis = FasePlayoff::create([
                'nombre' => 'Semifinales',
                'orden' => 2,
                'TEMPORADA_idtemporada' => $temporadaId,
            ]);

            $final = FasePlayoff::create([
                'nombre' => 'Final',
                'orden' => 3,
                'TEMPORADA_idtemporada' => $temporadaId,
            ]);

            // Cuadro fijo: (1v8, 4v5) en llave superior; (2v7, 3v6) en llave inferior
            $emparejamientos = [
                1 => [$top8[0]['idequipo'], $top8[7]['idequipo']],
                2 => [$top8[3]['idequipo'], $top8[4]['idequipo']],
                3 => [$top8[1]['idequipo'], $top8[6]['idequipo']],
                4 => [$top8[2]['idequipo'], $top8[5]['idequipo']],
            ];

            foreach ($emparejamientos as $numero => [$sup, $inf]) {
                EnfrentamientoPlayoff::create([
                    'numero_cruce' => $numero,
                    'FASE_PLAYOFF_idfase_playoff' => $cuartos->idfase_playoff,
                    'EQUIPO_idequipo_superior' => $sup,
                    'EQUIPO_idequipo_inferior' => $inf,
                ]);
            }

            // Pre-crear espacios vacíos de Semifinales (2 cruces) y Final (1 cruce)
            foreach ([1, 2] as $numSemi) {
                EnfrentamientoPlayoff::create([
                    'numero_cruce' => $numSemi,
                    'FASE_PLAYOFF_idfase_playoff' => $semis->idfase_playoff,
                ]);
            }

            EnfrentamientoPlayoff::create([
                'numero_cruce' => 1,
                'FASE_PLAYOFF_idfase_playoff' => $final->idfase_playoff,
            ]);

            return FasePlayoff::with([
                'enfrentamientos.equipoSuperior',
                'enfrentamientos.equipoInferior',
                'enfrentamientos.equipoGanador',
                'enfrentamientos.partido.resultado',
            ])
                ->where('TEMPORADA_idtemporada', $temporadaId)
                ->orderBy('orden')
                ->get()
                ->toArray();
        });
    }

    /**
     * Verifica RN-09: bloquea modificar el resultado si el cruce de la siguiente ronda
     * ya tiene un partido programado o finalizado.
     */
    public function puedeEditarResultadoPlayoff(Partido $partido): bool
    {
        $cruce = EnfrentamientoPlayoff::with('fase')
            ->where('PARTIDO_idpartido', $partido->idpartido)
            ->first();

        if (!$cruce || !$cruce->fase) {
            return true;
        }

        if ($cruce->fase->orden >= 3) {
            return !$partido->temporada->campeonato()->exists();
        }

        $siguienteFase = FasePlayoff::where('TEMPORADA_idtemporada', $cruce->fase->TEMPORADA_idtemporada)
            ->where('orden', $cruce->fase->orden + 1)
            ->first();

        if (!$siguienteFase) {
            return true;
        }

        $siguienteNumero = (int) ceil($cruce->numero_cruce / 2);
        $siguienteCruce = EnfrentamientoPlayoff::where('FASE_PLAYOFF_idfase_playoff', $siguienteFase->idfase_playoff)
            ->where('numero_cruce', $siguienteNumero)
            ->first();

        return !$siguienteCruce || $siguienteCruce->PARTIDO_idpartido === null;
    }

    /**
     * Actualiza ganador del cruce y lo propaga automáticamente al cuadro fijo siguiente.
     */
    public function sincronizarGanadorDesdeResultado(Partido $partido, int $ganadorId): void
    {
        $cruce = EnfrentamientoPlayoff::with('fase')
            ->where('PARTIDO_idpartido', $partido->idpartido)
            ->first();

        if (!$cruce || !$cruce->fase) {
            return;
        }

        $cruce->EQUIPO_idequipo_ganador = $ganadorId;
        $cruce->save();

        if ($cruce->fase->orden >= 3) {
            return;
        }

        $siguienteFase = FasePlayoff::where('TEMPORADA_idtemporada', $cruce->fase->TEMPORADA_idtemporada)
            ->where('orden', $cruce->fase->orden + 1)
            ->first();

        if (!$siguienteFase) {
            return;
        }

        $siguienteNumero = (int) ceil($cruce->numero_cruce / 2);
        $siguienteCruce = EnfrentamientoPlayoff::where('FASE_PLAYOFF_idfase_playoff', $siguienteFase->idfase_playoff)
            ->where('numero_cruce', $siguienteNumero)
            ->first();

        if ($siguienteCruce) {
            if ($cruce->numero_cruce % 2 === 1) {
                $siguienteCruce->EQUIPO_idequipo_superior = $ganadorId;
            } else {
                $siguienteCruce->EQUIPO_idequipo_inferior = $ganadorId;
            }
            $siguienteCruce->save();
        }
    }
}
