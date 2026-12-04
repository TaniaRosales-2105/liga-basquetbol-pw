<?php

namespace Database\Seeders;

use App\Models\Arbitro;
use App\Models\Cancha;
use App\Models\Entrenador;
use App\Models\EntrenadorHasEquipo;
use App\Models\Equipo;
use App\Models\EquipoHasTemporada;
use App\Models\Jornada;
use App\Models\Jugador;
use App\Models\JugadorHasEquipo;
use App\Models\JugadorHasPartido;
use App\Models\Partido;
use App\Models\PartidoHasArbitro;
use App\Models\Resultado;
use App\Models\Temporada;
use Illuminate\Database\Seeder;

class DemoLigaSeeder extends Seeder
{
    public function run(): void
    {
        if (Temporada::where('nombre', 'Temporada 2026 - Div. 1')->exists()) {
            return;
        }

        $temporada = Temporada::create([
            'nombre' => 'Temporada 2026 - Div. 1',
            'division' => 'Varonil División 1',
            'cupo_equipos' => 19,
            'puntos_victoria' => 2,
            'puntos_derrota' => 1,
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-12-20',
            'estado' => 'en_curso',
            'activo' => true,
        ]);

        $canchas = [
            Cancha::create(['nombre' => 'Gimnasio Municipal', 'direccion' => 'Av. Juárez #100', 'localidad' => 'Tamazunchale', 'capacidad' => 900, 'activo' => true]),
            Cancha::create(['nombre' => 'Auditorio Tecnológico', 'direccion' => 'Carretera Nacional Km 6', 'localidad' => 'Tamazunchale', 'capacidad' => 700, 'activo' => true]),
            Cancha::create(['nombre' => 'Cancha San Rafael', 'direccion' => 'Calle Hidalgo #45', 'localidad' => 'Tamazunchale', 'capacidad' => 450, 'activo' => true]),
        ];

        $arbitros = [
            Arbitro::create(['nombre' => 'Carlos', 'apellidos' => 'Méndez Ríos', 'telefono' => '4831001001', 'correo' => 'cmendez@liga.local', 'activo' => true]),
            Arbitro::create(['nombre' => 'Luis', 'apellidos' => 'Vargas Soto', 'telefono' => '4831001002', 'correo' => 'lvargas@liga.local', 'activo' => true]),
            Arbitro::create(['nombre' => 'Jorge', 'apellidos' => 'Ramírez Cruz', 'telefono' => '4831001003', 'correo' => 'jramirez@liga.local', 'activo' => true]),
        ];

        $nombresEquipos = [
            ['Halcones Tamazunchale', 'HAL', 'Tamazunchale'],
            ['Titanes del Sur', 'TIT', 'Tamazunchale'],
            ['Lobos Huastecos', 'LOB', 'Matlapa'],
            ['Águilas Reales', 'AGU', 'Xilitla'],
            ['Guerreros Aztecas', 'GUE', 'Axtla'],
            ['Dragones Negros', 'DRA', 'Tamazunchale'],
            ['Panteras FC', 'PAN', 'Tampacán'],
            ['Búfalos ITS', 'BUF', 'Tamazunchale'],
            ['Toros Bravos', 'TOR', 'San Martín'],
            ['Caimanes del Río', 'CAI', 'Tamazunchale'],
            ['Relámpagos', 'REL', 'Huejutla'],
            ['Leones Dorados', 'LEO', 'Coxcatlán'],
            ['Soles de la Sierra', 'SOL', 'Xilitla'],
            ['Osos Polares', 'OSO', 'Matlapa'],
            ['Pumas Huasteca', 'PUM', 'Tamazunchale'],
            ['Tigres Blancos', 'TIG', 'Axtla'],
            ['Cóndores', 'CON', 'Tampacán'],
            ['Spartans', 'SPA', 'Tamazunchale'],
            ['Fénix Basket', 'FEN', 'Tamazunchale'],
        ];

        $equipos = [];
        $posiciones = ['Base', 'Escolta', 'Alero', 'Ala-Pívot', 'Pívot'];
        $jugadoresPorEquipo = [];

        foreach ($nombresEquipos as $idx => [$nombre, $corto, $localidad]) {
            $eq = Equipo::create([
                'nombre' => $nombre,
                'nombre_corto' => $corto,
                'localidad' => $localidad,
                'activo' => true,
            ]);
            $equipos[] = $eq;

            EquipoHasTemporada::create([
                'EQUIPO_idequipo' => $eq->idequipo,
                'TEMPORADA_idtemporada' => $temporada->idtemporada,
                'fecha_inscripcion' => '2026-08-20',
                'estado' => 'inscrito',
            ]);

            $coach = Entrenador::create([
                'nombre' => 'Coach ' . $corto,
                'apellidos' => 'Hernández',
                'telefono' => '48311000' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'correo' => strtolower($corto) . '.coach@liga.local',
                'activo' => true,
            ]);

            EntrenadorHasEquipo::create([
                'ENTRENADOR_identrenador' => $coach->identrenador,
                'EQUIPO_idequipo' => $eq->idequipo,
                'TEMPORADA_idtemporada' => $temporada->idtemporada,
                'fecha_inicio' => '2026-09-01',
            ]);

            // 5 jugadores titulares de muestra por equipo
            $letras = ['', 'Uno', 'Dos', 'Tres', 'Cuatro', 'Cinco'];
            $jugadoresPorEquipo[$eq->idequipo] = [];
            for ($j = 1; $j <= 5; $j++) {
                $jug = Jugador::create([
                    'nombre' => "Jugador {$corto} {$letras[$j]}",
                    'apellidos' => "Apellido {$letras[$j]}",
                    'fecha_nacimiento' => '2001-05-15',
                    'altura_cm' => 178 + ($j * 4),
                    'activo' => true,
                ]);
                JugadorHasEquipo::create([
                    'JUGADOR_idjugador' => $jug->idjugador,
                    'EQUIPO_idequipo' => $eq->idequipo,
                    'TEMPORADA_idtemporada' => $temporada->idtemporada,
                    'numero_camiseta' => $j * 3,
                    'posicion' => $posiciones[$j - 1],
                    'fecha_alta' => '2026-09-01',
                ]);
                $jugadoresPorEquipo[$eq->idequipo][] = $jug->idjugador;
            }
        }

        // Crear Jornada 1 y 2 con partidos finalizados y programados de muestra
        $j1 = Jornada::create([
            'numero_jornada' => 1,
            'fecha_inicio' => '2026-09-04',
            'fecha_fin' => '2026-09-06',
            'TEMPORADA_idtemporada' => $temporada->idtemporada,
        ]);

        $j2 = Jornada::create([
            'numero_jornada' => 2,
            'fecha_inicio' => '2026-09-11',
            'fecha_fin' => '2026-09-13',
            'TEMPORADA_idtemporada' => $temporada->idtemporada,
        ]);

        $marcadoresDemo = [
            [82, 74], [69, 75], [91, 80], [77, 72], [65, 68],
            [88, 79], [73, 70], [84, 86], [79, 64],
        ];

        for ($i = 0; $i < 9; $i++) {
            $local = $equipos[$i * 2];
            $vis = $equipos[$i * 2 + 1];
            [$pl, $pv] = $marcadoresDemo[$i];

            $partido = Partido::create([
                'fecha_hora' => sprintf('2026-09-%02d %02d:00:00', 4 + intdiv($i, 3), 16 + (($i % 3) * 2)),
                'tipo' => 'regular',
                'estado' => 'finalizado',
                'TEMPORADA_idtemporada' => $temporada->idtemporada,
                'JORNADA_idjornada' => $j1->idjornada,
                'CANCHA_idcancha' => $canchas[$i % 3]->idcancha,
                'EQUIPO_idequipo_local' => $local->idequipo,
                'EQUIPO_idequipo_visitante' => $vis->idequipo,
            ]);

            Resultado::create([
                'puntos_local' => $pl,
                'puntos_visitante' => $pv,
                'fecha_registro' => '2026-09-06 21:00:00',
                'PARTIDO_idpartido' => $partido->idpartido,
            ]);

            PartidoHasArbitro::create([
                'PARTIDO_idpartido' => $partido->idpartido,
                'ARBITRO_idarbitro' => $arbitros[$i % 3]->idarbitro,
                'funcion' => 'Principal',
            ]);

            // Estadísticas de los jugadores titulares
            $jugLoc = $jugadoresPorEquipo[$local->idequipo][0];
            $jugVis = $jugadoresPorEquipo[$vis->idequipo][0];
            JugadorHasPartido::create([
                'JUGADOR_idjugador' => $jugLoc,
                'PARTIDO_idpartido' => $partido->idpartido,
                'puntos' => 22 + ($i % 7),
                'rebotes' => 7 + ($i % 4),
                'asistencias' => 5 + ($i % 3),
                'faltas' => 2,
            ]);
            JugadorHasPartido::create([
                'JUGADOR_idjugador' => $jugVis,
                'PARTIDO_idpartido' => $partido->idpartido,
                'puntos' => 18 + ($i % 6),
                'rebotes' => 6 + ($i % 5),
                'asistencias' => 4 + ($i % 4),
                'faltas' => 3,
            ]);
        }

        // Partidos programados en Jornada 2
        for ($i = 0; $i < 4; $i++) {
            Partido::create([
                'fecha_hora' => sprintf('2026-09-12 %02d:00:00', 14 + ($i * 2)),
                'tipo' => 'regular',
                'estado' => 'programado',
                'TEMPORADA_idtemporada' => $temporada->idtemporada,
                'JORNADA_idjornada' => $j2->idjornada,
                'CANCHA_idcancha' => $canchas[$i % 3]->idcancha,
                'EQUIPO_idequipo_local' => $equipos[$i + 1]->idequipo,
                'EQUIPO_idequipo_visitante' => $equipos[18 - $i]->idequipo,
            ]);
        }
    }
}
