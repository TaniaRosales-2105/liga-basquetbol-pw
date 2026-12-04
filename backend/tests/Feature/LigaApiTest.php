<?php

namespace Tests\Feature;

use Database\Seeders\AdminSeeder;
use Database\Seeders\DemoLigaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LigaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_autenticacion_y_acceso_publico_vs_protegido(): void
    {
        $this->seed(AdminSeeder::class);

        // Público responde 200 sin token
        $this->getJson('/api/publico/temporadas')->assertStatus(200);

        // Ruta admin rechaza sin token (RN-13)
        $this->postJson('/api/equipos', ['nombre' => 'Sin Auth'])->assertStatus(401);

        // Login inválido devuelve mensaje genérico
        $this->postJson('/api/auth/login', [
            'usuario' => 'admin',
            'contrasena' => 'incorrecta',
        ])->assertStatus(401);

        // Login válido entrega token Sanctum
        $res = $this->postJson('/api/auth/login', [
            'usuario' => 'admin',
            'contrasena' => 'Admin123!',
        ])->assertStatus(200);

        $token = $res->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(200);
    }

    public function test_demo_liga_posiciones_fiba_y_playoffs_cuadro_fijo(): void
    {
        $this->seed([AdminSeeder::class, DemoLigaSeeder::class]);

        $login = $this->postJson('/api/auth/login', [
            'usuario' => 'admin',
            'contrasena' => 'Admin123!',
        ])->assertStatus(200);
        $token = $login->json('token');

        // Validar tabla de posiciones FIBA (19 equipos)
        $posRes = $this->getJson('/api/publico/posiciones')->assertStatus(200);
        $posiciones = $posRes->json('data');
        $this->assertCount(19, $posiciones);
        $this->assertEquals(2, $posiciones[0]['puntos']); // 1 victoria = 2 pts FIBA

        // Validar no empate en resultados (RN-06)
        $partidoPendiente = $this->getJson('/api/publico/partidos?estado=programado')->json('data.0');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/resultados', [
                'partido_id' => $partidoPendiente['idpartido'],
                'puntos_local' => 80,
                'puntos_visitante' => 80,
            ])
            ->assertStatus(422);

        // Validar cupo de 19 equipos (RN-02)
        $eq20 = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/equipos', ['nombre' => 'Equipo Extra 20'])
            ->assertStatus(201)
            ->json('data.idequipo');

        $tempId = $this->getJson('/api/publico/temporadas')->json('data.0.idtemporada');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/inscripciones', [
                'equipo_id' => $eq20,
                'temporada_id' => $tempId,
            ])
            ->assertStatus(422);

        // Generar playoffs cuadro fijo Top 8 (RN-08/09)
        $playoffRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/playoffs/generar', ['temporada_id' => $tempId])
            ->assertStatus(201);

        $fases = $playoffRes->json('fases');
        $this->assertCount(3, $fases);
        $this->assertCount(4, $fases[0]['enfrentamientos']);
        $this->assertCount(2, $fases[1]['enfrentamientos']);
        $this->assertCount(1, $fases[2]['enfrentamientos']);

        // Dashboard y Reportes PDF / Excel
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dashboard/resumen')
            ->assertStatus(200);

        $this->get('/api/reportes/posiciones/pdf')->assertStatus(200);
        $this->get('/api/reportes/posiciones/excel')->assertStatus(200);
    }
}
