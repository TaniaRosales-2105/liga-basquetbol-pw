<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('temporada')) {
            Schema::create('temporada', function (Blueprint $table): void {
                $table->integer('idtemporada', true);
                $table->string('nombre', 100)->unique('uq_temporada_nombre');
                $table->string('division', 60)->default('Varonil División 1');
                $table->unsignedTinyInteger('cupo_equipos')->default(19);
                $table->unsignedTinyInteger('puntos_victoria')->default(2);
                $table->unsignedTinyInteger('puntos_derrota')->default(1);
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->enum('estado', ['planificada', 'en_curso', 'finalizada'])->default('planificada');
                $table->boolean('activo')->default(true);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('equipo')) {
            Schema::create('equipo', function (Blueprint $table): void {
                $table->integer('idequipo', true);
                $table->string('nombre', 100)->unique('uq_equipo_nombre');
                $table->string('nombre_corto', 30)->nullable();
                $table->string('localidad', 100)->nullable();
                $table->string('logo', 255)->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('jugador')) {
            Schema::create('jugador', function (Blueprint $table): void {
                $table->integer('idjugador', true);
                $table->string('nombre', 60);
                $table->string('apellidos', 100);
                $table->date('fecha_nacimiento')->nullable();
                $table->unsignedSmallInteger('altura_cm')->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('entrenador')) {
            Schema::create('entrenador', function (Blueprint $table): void {
                $table->integer('identrenador', true);
                $table->string('nombre', 60);
                $table->string('apellidos', 100);
                $table->string('telefono', 20)->nullable();
                $table->string('correo', 100)->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('arbitro')) {
            Schema::create('arbitro', function (Blueprint $table): void {
                $table->integer('idarbitro', true);
                $table->string('nombre', 60);
                $table->string('apellidos', 100);
                $table->string('telefono', 20)->nullable();
                $table->string('correo', 100)->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('cancha')) {
            Schema::create('cancha', function (Blueprint $table): void {
                $table->integer('idcancha', true);
                $table->string('nombre', 100)->unique('uq_cancha_nombre');
                $table->string('direccion', 200);
                $table->string('localidad', 100)->nullable();
                $table->unsignedInteger('capacidad')->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('jornada')) {
            Schema::create('jornada', function (Blueprint $table): void {
                $table->integer('idjornada', true);
                $table->integer('numero_jornada');
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_fin')->nullable();
                $table->integer('TEMPORADA_idtemporada');
                $table->unique(['TEMPORADA_idtemporada', 'numero_jornada'], 'uq_jornada_temporada');
                $table->foreign('TEMPORADA_idtemporada', 'fk_jornada_temporada')
                    ->references('idtemporada')->on('temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('usuario')) {
            Schema::create('usuario', function (Blueprint $table): void {
                $table->integer('idusuario', true);
                $table->string('nombre', 100);
                $table->string('usuario', 50)->unique('uq_usuario_nombre');
                $table->string('contrasena_hash', 255);
                $table->string('correo', 100)->nullable();
                $table->enum('rol', ['admin', 'superadmin'])->default('admin');
                $table->boolean('activo')->default(true);
                $table->unsignedTinyInteger('intentos_fallidos')->default(0);
                $table->dateTime('bloqueado_hasta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('equipo_has_temporada')) {
            Schema::create('equipo_has_temporada', function (Blueprint $table): void {
                $table->integer('idinscripcion', true);
                $table->integer('EQUIPO_idequipo');
                $table->integer('TEMPORADA_idtemporada');
                $table->date('fecha_inscripcion');
                $table->enum('estado', ['inscrito', 'retirado'])->default('inscrito');
                $table->unique(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'], 'uq_equipo_temporada');
                $table->foreign('EQUIPO_idequipo', 'fk_inscripcion_equipo')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('TEMPORADA_idtemporada', 'fk_inscripcion_temporada')
                    ->references('idtemporada')->on('temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('jugador_has_equipo')) {
            Schema::create('jugador_has_equipo', function (Blueprint $table): void {
                $table->integer('idjugador_equipo', true);
                $table->integer('JUGADOR_idjugador');
                $table->integer('EQUIPO_idequipo');
                $table->integer('TEMPORADA_idtemporada');
                $table->unsignedTinyInteger('numero_camiseta');
                $table->string('posicion', 30)->nullable();
                $table->date('fecha_alta');
                $table->date('fecha_baja')->nullable();
                $table->unique(['JUGADOR_idjugador', 'EQUIPO_idequipo', 'TEMPORADA_idtemporada'], 'uq_jugador_equipo_temporada');
                $table->foreign('JUGADOR_idjugador', 'fk_plantilla_jugador')
                    ->references('idjugador')->on('jugador')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'], 'fk_plantilla_inscripcion')
                    ->references(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'])->on('equipo_has_temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('entrenador_has_equipo')) {
            Schema::create('entrenador_has_equipo', function (Blueprint $table): void {
                $table->integer('identrenador_equipo', true);
                $table->integer('ENTRENADOR_identrenador');
                $table->integer('EQUIPO_idequipo');
                $table->integer('TEMPORADA_idtemporada');
                $table->date('fecha_inicio');
                $table->date('fecha_fin')->nullable();
                $table->unique(['ENTRENADOR_identrenador', 'EQUIPO_idequipo', 'TEMPORADA_idtemporada'], 'uq_entrenador_equipo_temporada');
                $table->foreign('ENTRENADOR_identrenador', 'fk_asignacion_entrenador')
                    ->references('identrenador')->on('entrenador')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'], 'fk_asignacion_inscripcion')
                    ->references(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'])->on('equipo_has_temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('partido')) {
            Schema::create('partido', function (Blueprint $table): void {
                $table->integer('idpartido', true);
                $table->dateTime('fecha_hora');
                $table->enum('tipo', ['regular', 'playoff'])->default('regular');
                $table->enum('estado', ['programado', 'finalizado', 'cancelado'])->default('programado');
                $table->integer('TEMPORADA_idtemporada');
                $table->integer('JORNADA_idjornada')->nullable();
                $table->integer('CANCHA_idcancha');
                $table->integer('EQUIPO_idequipo_local');
                $table->integer('EQUIPO_idequipo_visitante');
                $table->index(['TEMPORADA_idtemporada', 'tipo'], 'idx_partido_temporada_tipo');
                $table->index(['CANCHA_idcancha', 'fecha_hora'], 'idx_partido_cancha_fecha');
                $table->foreign('TEMPORADA_idtemporada', 'fk_partido_temporada')
                    ->references('idtemporada')->on('temporada')
                    ->onDelete('restrict')->onUpdate('restrict');
                $table->foreign('JORNADA_idjornada', 'fk_partido_jornada')
                    ->references('idjornada')->on('jornada')
                    ->onDelete('restrict')->onUpdate('restrict');
                $table->foreign('CANCHA_idcancha', 'fk_partido_cancha')
                    ->references('idcancha')->on('cancha')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('EQUIPO_idequipo_local', 'fk_partido_local')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('restrict');
                $table->foreign('EQUIPO_idequipo_visitante', 'fk_partido_visitante')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('restrict');
                $table->foreign(['EQUIPO_idequipo_local', 'TEMPORADA_idtemporada'], 'fk_partido_local_temporada')
                    ->references(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'])->on('equipo_has_temporada')
                    ->onDelete('restrict')->onUpdate('restrict');
                $table->foreign(['EQUIPO_idequipo_visitante', 'TEMPORADA_idtemporada'], 'fk_partido_visitante_temporada')
                    ->references(['EQUIPO_idequipo', 'TEMPORADA_idtemporada'])->on('equipo_has_temporada')
                    ->onDelete('restrict')->onUpdate('restrict');
            });
        }

        if (!Schema::hasTable('resultado')) {
            Schema::create('resultado', function (Blueprint $table): void {
                $table->integer('idresultado', true);
                $table->unsignedSmallInteger('puntos_local');
                $table->unsignedSmallInteger('puntos_visitante');
                $table->dateTime('fecha_registro')->useCurrent();
                $table->integer('PARTIDO_idpartido')->unique('uq_resultado_partido');
                $table->foreign('PARTIDO_idpartido', 'fk_resultado_partido')
                    ->references('idpartido')->on('partido')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('fase_playoff')) {
            Schema::create('fase_playoff', function (Blueprint $table): void {
                $table->integer('idfase_playoff', true);
                $table->string('nombre', 30);
                $table->unsignedTinyInteger('orden');
                $table->integer('TEMPORADA_idtemporada');
                $table->unique(['TEMPORADA_idtemporada', 'orden'], 'uq_fase_temporada_orden');
                $table->foreign('TEMPORADA_idtemporada', 'fk_fase_temporada')
                    ->references('idtemporada')->on('temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('enfrentamiento_playoff')) {
            Schema::create('enfrentamiento_playoff', function (Blueprint $table): void {
                $table->integer('idenfrentamiento_playoff', true);
                $table->unsignedTinyInteger('numero_cruce');
                $table->integer('FASE_PLAYOFF_idfase_playoff');
                $table->integer('EQUIPO_idequipo_superior')->nullable();
                $table->integer('EQUIPO_idequipo_inferior')->nullable();
                $table->integer('EQUIPO_idequipo_ganador')->nullable();
                $table->integer('PARTIDO_idpartido')->nullable()->unique('uq_enfrentamiento_partido');
                $table->unique(['FASE_PLAYOFF_idfase_playoff', 'numero_cruce'], 'uq_fase_cruce');
                $table->foreign('FASE_PLAYOFF_idfase_playoff', 'fk_enfrentamiento_fase')
                    ->references('idfase_playoff')->on('fase_playoff')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('EQUIPO_idequipo_superior', 'fk_enfrentamiento_superior')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('EQUIPO_idequipo_inferior', 'fk_enfrentamiento_inferior')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('EQUIPO_idequipo_ganador', 'fk_enfrentamiento_ganador')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('PARTIDO_idpartido', 'fk_enfrentamiento_partido')
                    ->references('idpartido')->on('partido')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('campeonato')) {
            Schema::create('campeonato', function (Blueprint $table): void {
                $table->integer('idcampeonato', true);
                $table->date('fecha_obtencion');
                $table->integer('TEMPORADA_idtemporada')->unique('uq_campeonato_temporada');
                $table->integer('EQUIPO_idequipo');
                $table->foreign('TEMPORADA_idtemporada', 'fk_campeonato_temporada')
                    ->references('idtemporada')->on('temporada')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('EQUIPO_idequipo', 'fk_campeonato_equipo')
                    ->references('idequipo')->on('equipo')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('partido_has_arbitro')) {
            Schema::create('partido_has_arbitro', function (Blueprint $table): void {
                $table->integer('idpartido_arbitro', true);
                $table->integer('PARTIDO_idpartido');
                $table->integer('ARBITRO_idarbitro');
                $table->string('funcion', 30)->nullable();
                $table->unique(['PARTIDO_idpartido', 'ARBITRO_idarbitro'], 'uq_partido_arbitro');
                $table->foreign('PARTIDO_idpartido', 'fk_partido_arbitro_partido')
                    ->references('idpartido')->on('partido')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('ARBITRO_idarbitro', 'fk_partido_arbitro_arbitro')
                    ->references('idarbitro')->on('arbitro')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('jugador_has_partido')) {
            Schema::create('jugador_has_partido', function (Blueprint $table): void {
                $table->integer('idjugador_partido', true);
                $table->integer('JUGADOR_idjugador');
                $table->integer('PARTIDO_idpartido');
                $table->unsignedSmallInteger('puntos')->default(0);
                $table->unsignedSmallInteger('rebotes')->default(0);
                $table->unsignedSmallInteger('asistencias')->default(0);
                $table->unsignedTinyInteger('faltas')->default(0);
                $table->unique(['JUGADOR_idjugador', 'PARTIDO_idpartido'], 'uq_jugador_partido');
                $table->foreign('JUGADOR_idjugador', 'fk_estadistica_jugador')
                    ->references('idjugador')->on('jugador')
                    ->onDelete('restrict')->onUpdate('cascade');
                $table->foreign('PARTIDO_idpartido', 'fk_estadistica_partido')
                    ->references('idpartido')->on('partido')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jugador_has_partido');
        Schema::dropIfExists('partido_has_arbitro');
        Schema::dropIfExists('campeonato');
        Schema::dropIfExists('enfrentamiento_playoff');
        Schema::dropIfExists('fase_playoff');
        Schema::dropIfExists('resultado');
        Schema::dropIfExists('partido');
        Schema::dropIfExists('entrenador_has_equipo');
        Schema::dropIfExists('jugador_has_equipo');
        Schema::dropIfExists('equipo_has_temporada');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('jornada');
        Schema::dropIfExists('cancha');
        Schema::dropIfExists('arbitro');
        Schema::dropIfExists('entrenador');
        Schema::dropIfExists('jugador');
        Schema::dropIfExists('equipo');
        Schema::dropIfExists('temporada');
    }
};
