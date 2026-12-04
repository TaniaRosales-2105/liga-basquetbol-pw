<?php

use App\Http\Controllers\Api\ArbitroController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampeonatoController;
use App\Http\Controllers\Api\CanchaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EntrenadorController;
use App\Http\Controllers\Api\EquipoController;
use App\Http\Controllers\Api\EstadisticaController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\JornadaController;
use App\Http\Controllers\Api\JugadorController;
use App\Http\Controllers\Api\PartidoArbitroController;
use App\Http\Controllers\Api\PartidoController;
use App\Http\Controllers\Api\PlantillaController;
use App\Http\Controllers\Api\PlayoffController;
use App\Http\Controllers\Api\PublicoController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\ResultadoController;
use App\Http\Controllers\Api\TemporadaController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Healthcheck para Railway
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        return response()->json(['status' => 'ok', 'db' => true]);
    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'db' => false], 500);
    }
});

// Autenticación
Route::post('/auth/login', [AuthController::class, 'login']);

// Consultas Públicas (RN-13: sin autenticación ni datos privados)
Route::prefix('publico')->group(function (): void {
    Route::get('/temporadas', [PublicoController::class, 'temporadas']);
    Route::get('/inicio', [PublicoController::class, 'inicioResumen']);
    Route::get('/equipos', [PublicoController::class, 'equipos']);
    Route::get('/equipos/{equipoId}/plantilla', [PublicoController::class, 'plantillaEquipo']);
    Route::get('/partidos', [PublicoController::class, 'partidos']);
    Route::get('/posiciones', [PublicoController::class, 'posiciones']);
    Route::get('/estadisticas', [PublicoController::class, 'estadisticas']);
    Route::get('/playoffs', [PublicoController::class, 'playoffs']);
});

// Reportes descargables exclusivos del Panel Administrativo (requieren sesión)
Route::middleware('auth:sanctum')->prefix('reportes')->group(function (): void {
    Route::get('/posiciones/pdf', [ReporteController::class, 'posicionesPdf']);
    Route::get('/posiciones/excel', [ReporteController::class, 'posicionesExcel']);
    Route::get('/calendario/pdf', [ReporteController::class, 'calendarioPdf']);
    Route::get('/estadisticas/excel', [ReporteController::class, 'estadisticasExcel']);
    Route::get('/playoffs/pdf', [ReporteController::class, 'playoffsPdf']);
});

// Rutas Administrativas Protegidas con Laravel Sanctum
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/password', [AuthController::class, 'cambiarPassword']);

    // Dashboard (RF-16)
    Route::get('/dashboard/resumen', [DashboardController::class, 'resumen']);

    // Temporadas e Inscripciones (RF-03)
    Route::get('/temporadas', [TemporadaController::class, 'index']);
    Route::post('/temporadas', [TemporadaController::class, 'store']);
    Route::put('/temporadas/{id}', [TemporadaController::class, 'update']);
    Route::patch('/temporadas/{id}/cerrar', [TemporadaController::class, 'cerrar']);

    Route::get('/inscripciones', [InscripcionController::class, 'index']);
    Route::post('/inscripciones', [InscripcionController::class, 'store']);
    Route::patch('/inscripciones/{id}/retirar', [InscripcionController::class, 'retirar']);

    // Equipos (RF-02)
    Route::get('/equipos', [EquipoController::class, 'index']);
    Route::post('/equipos', [EquipoController::class, 'store']);
    Route::post('/equipos/{id}', [EquipoController::class, 'update']);
    Route::put('/equipos/{id}', [EquipoController::class, 'update']);
    Route::patch('/equipos/{id}/estado', [EquipoController::class, 'toggleEstado']);

    // Jugadores y Plantillas (RF-04)
    Route::get('/jugadores', [JugadorController::class, 'index']);
    Route::post('/jugadores', [JugadorController::class, 'store']);
    Route::put('/jugadores/{id}', [JugadorController::class, 'update']);
    Route::patch('/jugadores/{id}/estado', [JugadorController::class, 'toggleEstado']);

    Route::get('/plantillas', [PlantillaController::class, 'index']);
    Route::post('/plantillas/asignar', [PlantillaController::class, 'asignar']);
    Route::patch('/plantillas/{id}/baja', [PlantillaController::class, 'darBaja']);

    // Entrenadores (RF-05)
    Route::get('/entrenadores', [EntrenadorController::class, 'index']);
    Route::post('/entrenadores', [EntrenadorController::class, 'store']);
    Route::put('/entrenadores/{id}', [EntrenadorController::class, 'update']);
    Route::patch('/entrenadores/{id}/estado', [EntrenadorController::class, 'toggleEstado']);
    Route::get('/entrenadores/asignaciones', [EntrenadorController::class, 'asignaciones']);
    Route::post('/entrenadores/asignar', [EntrenadorController::class, 'asignar']);

    // Canchas y Árbitros (RF-06)
    Route::get('/canchas', [CanchaController::class, 'index']);
    Route::post('/canchas', [CanchaController::class, 'store']);
    Route::put('/canchas/{id}', [CanchaController::class, 'update']);
    Route::patch('/canchas/{id}/estado', [CanchaController::class, 'toggleEstado']);

    Route::get('/arbitros', [ArbitroController::class, 'index']);
    Route::post('/arbitros', [ArbitroController::class, 'store']);
    Route::put('/arbitros/{id}', [ArbitroController::class, 'update']);
    Route::patch('/arbitros/{id}/estado', [ArbitroController::class, 'toggleEstado']);

    // Jornadas, Partidos y Árbitros de Partido (RF-07, RF-08)
    Route::get('/jornadas', [JornadaController::class, 'index']);
    Route::post('/jornadas', [JornadaController::class, 'store']);

    Route::get('/partidos', [PartidoController::class, 'index']);
    Route::post('/partidos', [PartidoController::class, 'store']);
    Route::put('/partidos/{id}', [PartidoController::class, 'update']);
    Route::post('/partidos/generar-calendario', [PartidoController::class, 'generarCalendario']);

    Route::get('/partidos/{id}/arbitros', [PartidoArbitroController::class, 'index']);
    Route::post('/partidos/{id}/arbitros', [PartidoArbitroController::class, 'asignar']);
    Route::delete('/partidos/{id}/arbitros/{idArbitro}', [PartidoArbitroController::class, 'quitar']);

    // Resultados y Estadísticas (RF-09, RF-10)
    Route::post('/resultados', [ResultadoController::class, 'store']);
    Route::get('/partidos/{id}/estadisticas', [EstadisticaController::class, 'porPartido']);
    Route::post('/estadisticas', [EstadisticaController::class, 'guardarBatch']);

    // Playoffs y Campeonato (RF-13)
    Route::get('/playoffs', [PlayoffController::class, 'index']);
    Route::post('/playoffs/generar', [PlayoffController::class, 'generar']);
    Route::post('/playoffs/programar-partido', [PlayoffController::class, 'programarPartido']);
    Route::post('/campeonatos', [CampeonatoController::class, 'store']);

    // Gestión de Usuarios Admin (RF-14: exclusivo superadmin)
    Route::middleware('superadmin')->group(function (): void {
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::post('/usuarios', [UsuarioController::class, 'store']);
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);
        Route::patch('/usuarios/{id}/estado', [UsuarioController::class, 'toggleEstado']);
    });
});
