<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\EnfrentamientoPlayoff;
use App\Models\FasePlayoff;
use App\Models\Partido;
use App\Services\CalendarioService;
use App\Services\PlayoffBracketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlayoffController extends Controller
{
    public function __construct(
        private PlayoffBracketService $playoffService,
        private CalendarioService $calendarioService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $temporadaId = (int) $request->query('temporada_id', 0);

        $fases = FasePlayoff::with([
            'enfrentamientos.equipoSuperior',
            'enfrentamientos.equipoInferior',
            'enfrentamientos.equipoGanador',
            'enfrentamientos.partido.cancha',
            'enfrentamientos.partido.resultado',
        ])
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->orderBy('orden')
            ->get();

        $campeon = Campeonato::with('equipo')
            ->where('TEMPORADA_idtemporada', $temporadaId)
            ->first();

        return response()->json([
            'success' => true,
            'fases' => $fases,
            'campeon' => $campeon,
        ]);
    }

    public function generar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'temporada_id' => ['required', 'integer', 'exists:temporada,idtemporada'],
        ]);

        try {
            $fases = $this->playoffService->generarCuadro($datos['temporada_id']);

            return response()->json([
                'success' => true,
                'message' => 'Cuadro de playoffs generado con los 8 mejores equipos (cuadro fijo).',
                'fases' => $fases,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function programarPartido(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'enfrentamiento_id' => ['required', 'integer', 'exists:enfrentamiento_playoff,idenfrentamiento_playoff'],
            'cancha_id' => ['required', 'integer', 'exists:cancha,idcancha'],
            'fecha_hora' => ['required', 'date'],
        ]);

        $cruce = EnfrentamientoPlayoff::with('fase.temporada')->findOrFail($datos['enfrentamiento_id']);
        $temporada = $cruce->fase->temporada;

        if ($temporada && $temporada->estado === 'finalizada') {
            return response()->json([
                'success' => false,
                'message' => 'La temporada está finalizada.',
            ], 422);
        }

        if (!$cruce->EQUIPO_idequipo_superior || !$cruce->EQUIPO_idequipo_inferior) {
            return response()->json([
                'success' => false,
                'message' => 'Aún no están definidos los dos equipos de este cruce.',
            ], 422);
        }

        if ($this->calendarioService->existeTraslapeCancha($datos['cancha_id'], $datos['fecha_hora'], $cruce->PARTIDO_idpartido)) {
            return response()->json([
                'success' => false,
                'message' => 'La cancha tiene otro encuentro en traslape dentro de la ventana de 120 minutos.',
            ], 422);
        }

        $partido = DB::transaction(function () use ($cruce, $temporada, $datos): Partido {
            if ($cruce->PARTIDO_idpartido) {
                $partido = Partido::findOrFail($cruce->PARTIDO_idpartido);
                $partido->CANCHA_idcancha = $datos['cancha_id'];
                $partido->fecha_hora = $datos['fecha_hora'];
                $partido->save();
                return $partido;
            }

            $partido = Partido::create([
                'fecha_hora' => $datos['fecha_hora'],
                'tipo' => 'playoff',
                'estado' => 'programado',
                'TEMPORADA_idtemporada' => $temporada->idtemporada,
                'JORNADA_idjornada' => null,
                'CANCHA_idcancha' => $datos['cancha_id'],
                'EQUIPO_idequipo_local' => $cruce->EQUIPO_idequipo_superior,
                'EQUIPO_idequipo_visitante' => $cruce->EQUIPO_idequipo_inferior,
            ]);

            $cruce->PARTIDO_idpartido = $partido->idpartido;
            $cruce->save();

            return $partido;
        });

        return response()->json([
            'success' => true,
            'message' => 'Partido de playoff programado correctamente.',
            'data' => $partido,
        ]);
    }
}
