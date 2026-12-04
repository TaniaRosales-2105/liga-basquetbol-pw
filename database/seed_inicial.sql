-- ============================================================================
-- Datos iniciales (Seed) para el primer administrador del sistema
-- ============================================================================
-- NOTA: En Laravel también se incluirá un DatabaseSeeder (`AdminSeeder`) que
-- crea este usuario usando Hash::make(...) automáticamente al desplegar.
-- Si ejecutas este SQL manualmente, genera el hash en PHP con:
--   php -r "echo password_hash('TuPasswordSegura123!', PASSWORD_BCRYPT) . PHP_EOL;"
-- y reemplaza '<HASH_GENERADO_CON_PHP>'.
-- ============================================================================

USE liga_basquetbol;

INSERT INTO usuario (nombre, usuario, contrasena_hash, correo, rol, activo)
VALUES (
  'Administrador General',
  'admin',
  '<HASH_GENERADO_CON_PHP>',
  'admin@ligabasquetbol.local',
  'superadmin',
  1
);
