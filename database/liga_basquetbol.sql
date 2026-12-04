-- ============================================================================
-- Sistema de Gestión y Administración de Liga de Básquetbol Varonil (Div. 1)
-- Base de Datos Corregida y Coherente - 18 Tablas (InnoDB, utf8mb4)
-- Compatible con MySQL 8.0+ / MariaDB 10.4+ (XAMPP Windows y Railway Linux)
-- NOTA: Nombres de tablas en minúsculas para evitar errores por sensibilidad
-- a mayúsculas (lower_case_table_names=0) en servidores Linux como Railway.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS liga_basquetbol
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE liga_basquetbol;

-- ----------------------------------------------------------------------------
-- 1. temporada
-- ----------------------------------------------------------------------------
CREATE TABLE temporada (
  idtemporada INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  division VARCHAR(60) NOT NULL DEFAULT 'Varonil División 1',
  cupo_equipos TINYINT UNSIGNED NOT NULL DEFAULT 19,
  puntos_victoria TINYINT UNSIGNED NOT NULL DEFAULT 2,
  puntos_derrota TINYINT UNSIGNED NOT NULL DEFAULT 1,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  estado ENUM('planificada', 'en_curso', 'finalizada') NOT NULL DEFAULT 'planificada',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idtemporada),
  UNIQUE KEY uq_temporada_nombre (nombre),
  CONSTRAINT chk_temporada_fechas CHECK (fecha_fin >= fecha_inicio),
  CONSTRAINT chk_temporada_cupo CHECK (cupo_equipos >= 2)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. equipo
-- ----------------------------------------------------------------------------
CREATE TABLE equipo (
  idequipo INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  nombre_corto VARCHAR(30) NULL,
  localidad VARCHAR(100) NULL,
  logo VARCHAR(255) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (idequipo),
  UNIQUE KEY uq_equipo_nombre (nombre)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. jugador
-- ----------------------------------------------------------------------------
CREATE TABLE jugador (
  idjugador INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  fecha_nacimiento DATE NULL,
  altura_cm SMALLINT UNSIGNED NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (idjugador),
  CONSTRAINT chk_jugador_altura CHECK (altura_cm IS NULL OR altura_cm > 0)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. entrenador
-- ----------------------------------------------------------------------------
CREATE TABLE entrenador (
  identrenador INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  telefono VARCHAR(20) NULL,
  correo VARCHAR(100) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (identrenador)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. arbitro
-- ----------------------------------------------------------------------------
CREATE TABLE arbitro (
  idarbitro INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  telefono VARCHAR(20) NULL,
  correo VARCHAR(100) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (idarbitro)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. cancha
-- ----------------------------------------------------------------------------
CREATE TABLE cancha (
  idcancha INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  direccion VARCHAR(200) NOT NULL,
  localidad VARCHAR(100) NULL,
  capacidad INT UNSIGNED NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (idcancha),
  UNIQUE KEY uq_cancha_nombre (nombre),
  CONSTRAINT chk_cancha_capacidad CHECK (capacidad IS NULL OR capacidad >= 0)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. jornada
-- ----------------------------------------------------------------------------
CREATE TABLE jornada (
  idjornada INT NOT NULL AUTO_INCREMENT,
  numero_jornada INT NOT NULL,
  fecha_inicio DATE NULL,
  fecha_fin DATE NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  PRIMARY KEY (idjornada),
  UNIQUE KEY uq_jornada_temporada (TEMPORADA_idtemporada, numero_jornada),
  CONSTRAINT chk_jornada_numero CHECK (numero_jornada >= 1),
  CONSTRAINT chk_jornada_fechas CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
  CONSTRAINT fk_jornada_temporada FOREIGN KEY (TEMPORADA_idtemporada)
    REFERENCES temporada(idtemporada) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. usuario (Administradores del sistema - Módulo 14 / RF-01 / RF-14)
-- ----------------------------------------------------------------------------
CREATE TABLE usuario (
  idusuario INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL,
  contrasena_hash VARCHAR(255) NOT NULL,
  correo VARCHAR(100) NULL,
  rol ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idusuario),
  UNIQUE KEY uq_usuario_nombre (usuario)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. equipo_has_temporada
-- ----------------------------------------------------------------------------
CREATE TABLE equipo_has_temporada (
  idinscripcion INT NOT NULL AUTO_INCREMENT,
  EQUIPO_idequipo INT NOT NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  fecha_inscripcion DATE NOT NULL,
  estado ENUM('inscrito', 'retirado') NOT NULL DEFAULT 'inscrito',
  PRIMARY KEY (idinscripcion),
  UNIQUE KEY uq_equipo_temporada (EQUIPO_idequipo, TEMPORADA_idtemporada),
  CONSTRAINT fk_inscripcion_equipo FOREIGN KEY (EQUIPO_idequipo)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_inscripcion_temporada FOREIGN KEY (TEMPORADA_idtemporada)
    REFERENCES temporada(idtemporada) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 10. jugador_has_equipo
-- ----------------------------------------------------------------------------
CREATE TABLE jugador_has_equipo (
  idjugador_equipo INT NOT NULL AUTO_INCREMENT,
  JUGADOR_idjugador INT NOT NULL,
  EQUIPO_idequipo INT NOT NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  numero_camiseta TINYINT UNSIGNED NOT NULL,
  posicion VARCHAR(30) NULL,
  fecha_alta DATE NOT NULL,
  fecha_baja DATE NULL,
  PRIMARY KEY (idjugador_equipo),
  UNIQUE KEY uq_jugador_equipo_temporada (JUGADOR_idjugador, EQUIPO_idequipo, TEMPORADA_idtemporada),
  CONSTRAINT chk_jugador_dorsal CHECK (numero_camiseta <= 99),
  CONSTRAINT chk_jugador_equipo_fechas CHECK (fecha_baja IS NULL OR fecha_baja >= fecha_alta),
  CONSTRAINT fk_plantilla_jugador FOREIGN KEY (JUGADOR_idjugador)
    REFERENCES jugador(idjugador) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_plantilla_inscripcion FOREIGN KEY (EQUIPO_idequipo, TEMPORADA_idtemporada)
    REFERENCES equipo_has_temporada(EQUIPO_idequipo, TEMPORADA_idtemporada)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 11. entrenador_has_equipo
-- ----------------------------------------------------------------------------
CREATE TABLE entrenador_has_equipo (
  identrenador_equipo INT NOT NULL AUTO_INCREMENT,
  ENTRENADOR_identrenador INT NOT NULL,
  EQUIPO_idequipo INT NOT NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  PRIMARY KEY (identrenador_equipo),
  UNIQUE KEY uq_entrenador_equipo_temporada (ENTRENADOR_identrenador, EQUIPO_idequipo, TEMPORADA_idtemporada),
  CONSTRAINT chk_entrenador_equipo_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
  CONSTRAINT fk_asignacion_entrenador FOREIGN KEY (ENTRENADOR_identrenador)
    REFERENCES entrenador(identrenador) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_asignacion_inscripcion FOREIGN KEY (EQUIPO_idequipo, TEMPORADA_idtemporada)
    REFERENCES equipo_has_temporada(EQUIPO_idequipo, TEMPORADA_idtemporada)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 12. partido
-- ----------------------------------------------------------------------------
CREATE TABLE partido (
  idpartido INT NOT NULL AUTO_INCREMENT,
  fecha_hora DATETIME NOT NULL,
  tipo ENUM('regular', 'playoff') NOT NULL DEFAULT 'regular',
  estado ENUM('programado', 'finalizado', 'cancelado') NOT NULL DEFAULT 'programado',
  TEMPORADA_idtemporada INT NOT NULL,
  JORNADA_idjornada INT NULL,
  CANCHA_idcancha INT NOT NULL,
  EQUIPO_idequipo_local INT NOT NULL,
  EQUIPO_idequipo_visitante INT NOT NULL,
  PRIMARY KEY (idpartido),
  KEY idx_partido_temporada_tipo (TEMPORADA_idtemporada, tipo),
  KEY idx_partido_cancha_fecha (CANCHA_idcancha, fecha_hora),
  CONSTRAINT chk_partido_equipos_distintos CHECK (EQUIPO_idequipo_local <> EQUIPO_idequipo_visitante),
  CONSTRAINT chk_partido_tipo_jornada CHECK (
    (tipo = 'regular' AND JORNADA_idjornada IS NOT NULL) OR
    (tipo = 'playoff' AND JORNADA_idjornada IS NULL)
  ),
  CONSTRAINT fk_partido_temporada FOREIGN KEY (TEMPORADA_idtemporada)
    REFERENCES temporada(idtemporada) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_partido_jornada FOREIGN KEY (JORNADA_idjornada)
    REFERENCES jornada(idjornada) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_partido_cancha FOREIGN KEY (CANCHA_idcancha)
    REFERENCES cancha(idcancha) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_partido_local FOREIGN KEY (EQUIPO_idequipo_local)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_partido_visitante FOREIGN KEY (EQUIPO_idequipo_visitante)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_partido_local_temporada FOREIGN KEY (EQUIPO_idequipo_local, TEMPORADA_idtemporada)
    REFERENCES equipo_has_temporada(EQUIPO_idequipo, TEMPORADA_idtemporada)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_partido_visitante_temporada FOREIGN KEY (EQUIPO_idequipo_visitante, TEMPORADA_idtemporada)
    REFERENCES equipo_has_temporada(EQUIPO_idequipo, TEMPORADA_idtemporada)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 13. resultado
-- ----------------------------------------------------------------------------
CREATE TABLE resultado (
  idresultado INT NOT NULL AUTO_INCREMENT,
  puntos_local SMALLINT UNSIGNED NOT NULL,
  puntos_visitante SMALLINT UNSIGNED NOT NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PARTIDO_idpartido INT NOT NULL,
  PRIMARY KEY (idresultado),
  UNIQUE KEY uq_resultado_partido (PARTIDO_idpartido),
  CONSTRAINT chk_resultado_sin_empate CHECK (puntos_local <> puntos_visitante),
  CONSTRAINT fk_resultado_partido FOREIGN KEY (PARTIDO_idpartido)
    REFERENCES partido(idpartido) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 14. fase_playoff
-- ----------------------------------------------------------------------------
CREATE TABLE fase_playoff (
  idfase_playoff INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  orden TINYINT UNSIGNED NOT NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  PRIMARY KEY (idfase_playoff),
  UNIQUE KEY uq_fase_temporada_orden (TEMPORADA_idtemporada, orden),
  CONSTRAINT chk_fase_orden CHECK (orden IN (1, 2, 3)),
  CONSTRAINT fk_fase_temporada FOREIGN KEY (TEMPORADA_idtemporada)
    REFERENCES temporada(idtemporada) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 15. enfrentamiento_playoff
-- ----------------------------------------------------------------------------
CREATE TABLE enfrentamiento_playoff (
  idenfrentamiento_playoff INT NOT NULL AUTO_INCREMENT,
  numero_cruce TINYINT UNSIGNED NOT NULL,
  FASE_PLAYOFF_idfase_playoff INT NOT NULL,
  EQUIPO_idequipo_superior INT NULL,
  EQUIPO_idequipo_inferior INT NULL,
  EQUIPO_idequipo_ganador INT NULL,
  PARTIDO_idpartido INT NULL,
  PRIMARY KEY (idenfrentamiento_playoff),
  UNIQUE KEY uq_fase_cruce (FASE_PLAYOFF_idfase_playoff, numero_cruce),
  UNIQUE KEY uq_enfrentamiento_partido (PARTIDO_idpartido),
  CONSTRAINT chk_playoff_equipos_distintos CHECK (
    EQUIPO_idequipo_superior IS NULL OR
    EQUIPO_idequipo_inferior IS NULL OR
    EQUIPO_idequipo_superior <> EQUIPO_idequipo_inferior
  ),
  CONSTRAINT chk_playoff_ganador_valido CHECK (
    EQUIPO_idequipo_ganador IS NULL OR
    EQUIPO_idequipo_ganador = EQUIPO_idequipo_superior OR
    EQUIPO_idequipo_ganador = EQUIPO_idequipo_inferior
  ),
  CONSTRAINT fk_enfrentamiento_fase FOREIGN KEY (FASE_PLAYOFF_idfase_playoff)
    REFERENCES fase_playoff(idfase_playoff) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_enfrentamiento_superior FOREIGN KEY (EQUIPO_idequipo_superior)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_enfrentamiento_inferior FOREIGN KEY (EQUIPO_idequipo_inferior)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_enfrentamiento_ganador FOREIGN KEY (EQUIPO_idequipo_ganador)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_enfrentamiento_partido FOREIGN KEY (PARTIDO_idpartido)
    REFERENCES partido(idpartido) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 16. campeonato
-- ----------------------------------------------------------------------------
CREATE TABLE campeonato (
  idcampeonato INT NOT NULL AUTO_INCREMENT,
  fecha_obtencion DATE NOT NULL,
  TEMPORADA_idtemporada INT NOT NULL,
  EQUIPO_idequipo INT NOT NULL,
  PRIMARY KEY (idcampeonato),
  UNIQUE KEY uq_campeonato_temporada (TEMPORADA_idtemporada),
  CONSTRAINT fk_campeonato_temporada FOREIGN KEY (TEMPORADA_idtemporada)
    REFERENCES temporada(idtemporada) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_campeonato_equipo FOREIGN KEY (EQUIPO_idequipo)
    REFERENCES equipo(idequipo) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 17. partido_has_arbitro
-- ----------------------------------------------------------------------------
CREATE TABLE partido_has_arbitro (
  idpartido_arbitro INT NOT NULL AUTO_INCREMENT,
  PARTIDO_idpartido INT NOT NULL,
  ARBITRO_idarbitro INT NOT NULL,
  funcion VARCHAR(30) NULL,
  PRIMARY KEY (idpartido_arbitro),
  UNIQUE KEY uq_partido_arbitro (PARTIDO_idpartido, ARBITRO_idarbitro),
  CONSTRAINT fk_partido_arbitro_partido FOREIGN KEY (PARTIDO_idpartido)
    REFERENCES partido(idpartido) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_partido_arbitro_arbitro FOREIGN KEY (ARBITRO_idarbitro)
    REFERENCES arbitro(idarbitro) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 18. jugador_has_partido
-- ----------------------------------------------------------------------------
CREATE TABLE jugador_has_partido (
  idjugador_partido INT NOT NULL AUTO_INCREMENT,
  JUGADOR_idjugador INT NOT NULL,
  PARTIDO_idpartido INT NOT NULL,
  puntos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  rebotes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  asistencias SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  faltas TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (idjugador_partido),
  UNIQUE KEY uq_jugador_partido (JUGADOR_idjugador, PARTIDO_idpartido),
  CONSTRAINT chk_estadisticas_no_negativas CHECK (
    puntos >= 0 AND rebotes >= 0 AND asistencias >= 0 AND faltas >= 0
  ),
  CONSTRAINT fk_estadistica_jugador FOREIGN KEY (JUGADOR_idjugador)
    REFERENCES jugador(idjugador) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_estadistica_partido FOREIGN KEY (PARTIDO_idpartido)
    REFERENCES partido(idpartido) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
