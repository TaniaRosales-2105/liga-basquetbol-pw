<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\FasePlayoff;
use App\Models\Partido;
use App\Models\Temporada;
use App\Services\ClasificacionFibaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function __construct(
        private ClasificacionFibaService $clasificacionService,
        private PublicoController $publicoController
    ) {
    }

    public function posicionesPdf(Request $request): Response
    {
        $temporada = $this->obtenerTemporada($request);
        $posiciones = $temporada ? $this->clasificacionService->calcular($temporada->idtemporada) : [];

        $pdf = Pdf::loadView('reportes.posiciones_pdf', [
            'temporada' => $temporada,
            'posiciones' => $posiciones,
        ]);

        return $pdf->download('tabla_posiciones_fiba.pdf');
    }

    public function calendarioPdf(Request $request): Response
    {
        $temporada = $this->obtenerTemporada($request);
        $jornadaId = (int) $request->query('jornada_id', 0);

        $partidos = collect();
        if ($temporada) {
            $query = Partido::with(['jornada', 'cancha', 'equipoLocal', 'equipoVisitante', 'resultado'])
                ->where('TEMPORADA_idtemporada', $temporada->idtemporada)
                ->orderBy('fecha_hora');

            if ($jornadaId > 0) {
                $query->where('JORNADA_idjornada', $jornadaId);
            }
            $partidos = $query->get();
        }

        $pdf = Pdf::loadView('reportes.calendario_pdf', [
            'temporada' => $temporada,
            'partidos' => $partidos,
        ]);

        return $pdf->download('calendario_partidos.pdf');
    }

    public function playoffsPdf(Request $request): Response
    {
        $temporada = $this->obtenerTemporada($request);
        $fases = collect();
        $campeon = null;

        if ($temporada) {
            $fases = FasePlayoff::with([
                'enfrentamientos.equipoSuperior',
                'enfrentamientos.equipoInferior',
                'enfrentamientos.equipoGanador',
                'enfrentamientos.partido.resultado',
            ])
                ->where('TEMPORADA_idtemporada', $temporada->idtemporada)
                ->orderBy('orden')
                ->get();

            $campeon = Campeonato::with('equipo')
                ->where('TEMPORADA_idtemporada', $temporada->idtemporada)
                ->first();
        }

        $pdf = Pdf::loadView('reportes.playoffs_pdf', [
            'temporada' => $temporada,
            'fases' => $fases,
            'campeon' => $campeon,
        ]);

        return $pdf->download('cuadro_playoffs.pdf');
    }

    public function posicionesExcel(Request $request): StreamedResponse
    {
        $temporada = $this->obtenerTemporada($request);
        $posiciones = $temporada ? $this->clasificacionService->calcular($temporada->idtemporada) : [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Posiciones FIBA');

        $sheet->fromArray(['Pos', 'Equipo', 'PJ', 'PG', 'PP', 'PF', 'PC', 'DIF', 'PTS'], null, 'A1');

        $row = 2;
        foreach ($posiciones as $fila) {
            $sheet->fromArray([
                $fila['posicion'],
                $fila['equipo'],
                $fila['pj'],
                $fila['pg'],
                $fila['pp'],
                $fila['pf'],
                $fila['pc'],
                $fila['dif'],
                $fila['puntos'],
            ], null, "A{$row}");
            $row++;
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'tabla_posiciones_fiba.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function estadisticasExcel(Request $request): StreamedResponse
    {
        $temporada = $this->obtenerTemporada($request);
        $estadisticas = $temporada ? $this->publicoController->obtenerEstadisticasAgregadas($temporada->idtemporada) : [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Estadísticas Jugadores');

        $sheet->fromArray(['Jugador', 'Equipo', 'PJ', 'Puntos', 'Rebotes', 'Asistencias', 'Faltas'], null, 'A1');

        $row = 2;
        foreach ($estadisticas as $fila) {
            $sheet->fromArray([
                $fila['jugador'],
                $fila['equipo'],
                $fila['pj'],
                $fila['puntos'],
                $fila['rebotes'],
                $fila['asistencias'],
                $fila['faltas'],
            ], null, "A{$row}");
            $row++;
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'estadisticas_jugadores.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function obtenerTemporada(Request $request): ?Temporada
    {
        $id = (int) $request->query('temporada_id', 0);
        if ($id > 0) {
            return Temporada::find($id);
        }

        return Temporada::activos()->orderByDesc('idtemporada')->first();
    }
}
