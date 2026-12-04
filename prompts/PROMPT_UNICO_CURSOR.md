# Prompt Único de Un Solo Texto para Cursor

Copia y pega completo el siguiente bloque en el chat de **Cursor** (con la carpeta `PROYECTO FINAL PW` abierta):

```text
Actúa como desarrollador Full-Stack Senior en Laravel (PHP 8.2+) y Angular (TypeScript). Vamos a trabajar en esta carpeta compartida donde TODA la estructura de carpetas MVC, la base de datos (`database/liga_basquetbol.sql`), la especificación (`docs/ESPECIFICACION_MAESTRA.md`) y TODO el entorno gráfico en Bootstrap 5 (`frontend/src/index.html`, `frontend/src/styles.css`, `frontend/src/assets/img/*`, `frontend/src/app/app.component.html`, los 21 componentes en `frontend/src/app/shared/`, `publico/` y `admin/`, y las 4 plantillas Blade PDF en `backend/resources/views/`) YA fueron creados.

Tu única responsabilidad es desarrollar TODO EL FUNCIONAMIENTO Y CÓDIGO LÓGICO del sistema respetando estrictamente la arquitectura Modelo–Vista–Controlador (MVC), las reglas de `.cursor/rules/arquitectura-proyecto.mdc` y SIN sobrescribir ni rediseñar las vistas HTML/CSS/Bootstrap/Blade existentes (solo agrega los bindings de Angular y la lógica necesaria respetando intacto el diseño Bootstrap 5).

Cumple exactamente con los siguientes pasos en orden:

1. ENTORNO E INICIALIZACIÓN SEGURA (SIN BORRAR VISTAS EXISTENTES):
- Verifica versiones locales de PHP (`php -v` o `C:\xampp\php\php.exe -v`), Composer, Node.js y `npm.cmd` (en PowerShell usa `npm.cmd` si `npm.ps1` está bloqueado). Si falta alguna herramienta en PATH, repórtalo claramente.
- Inicializa Laravel en `_tmp_backend` (`composer create-project laravel/laravel _tmp_backend`) y mueve su contenido a `backend/` SIN sobrescribir `backend/resources/views/layouts/reporte_base.blade.php` ni `backend/resources/views/reportes/*.blade.php`. Elimina `_tmp_backend`.
- Inicializa Angular (Routing + CSS, sin SSR) en `_tmp_frontend` y mueve `package.json`, `angular.json`, `tsconfig*.json` y archivos base (`main.ts`, `app.config.ts`, `app.routes.ts`) a `frontend/` SIN sobrescribir `frontend/src/index.html`, `frontend/src/styles.css`, `frontend/src/assets/img/*`, `app.component.html/.css` ni ningún `.component.html`/`.component.css` existente en `shared/`, `publico/` y `admin/`. Elimina `_tmp_frontend` y los `.gitkeep` innecesarios.
- Instala dependencias: en `backend/` (`laravel/sanctum`, `barryvdh/laravel-dompdf`, `phpoffice/phpspreadsheet` o `maatwebsite/excel`); en `frontend/` (`bootstrap`, `@popperjs/core`, `sweetalert2`, `chart.js`, `datatables.net`, `datatables.net-bs5`, `jquery`).

2. BACKEND LARAVEL (MODELO–VISTA–CONTROLADOR + API REST JSON):
- Configura MySQL (`liga_basquetbol`) en `.env` y `config/database.php`, además de CORS dinámico en `config/cors.php` leyendo `FRONTEND_URL`.
- Crea migraciones y los **18 Modelos Eloquent** en `backend/app/Models/` mapeando exactamente las 18 tablas en minúsculas de `database/liga_basquetbol.sql` (`temporada`, `equipo`, `jugador`, `entrenador`, `arbitro`, `cancha`, `jornada`, `usuario`, `equipo_has_temporada`, `jugador_has_equipo`, `entrenador_has_equipo`, `partido`, `resultado`, `fase_playoff`, `enfrentamiento_playoff`, `campeonato`, `partido_has_arbitro`, `jugador_has_partido`) con llaves primarias personalizadas, relaciones (`belongsTo`, `hasMany`, `belongsToMany`), `scopeActivos`, `ON DELETE RESTRICT`, baja lógica (`activo = 0`) y `Usuario` como autenticador Sanctum (`contrasena_hash`).
- Crea `AdminSeeder` (`usuario: admin`, rol `superadmin`, `Hash::make`) y `DemoLigaSeeder` (1 temporada con 19 equipos inscritos, canchas, árbitros, jugadores y encuentros de ejemplo).
- Crea `FormRequest` en `backend/app/Http/Requests/` para todas las validaciones y Servicios de dominio en `backend/app/Services/`:
  - `ClasificacionFibaService`: calcula tabla de posiciones con estándar FIBA (2 pts victoria, 1 pt derrota; solo partidos `tipo = 'regular'` y `estado = 'finalizado'`; desempate: puntos → duelo directo → diferencia de puntos → puntos a favor).
  - `PlayoffBracketService`: genera Cuartos con el Top 8 (`1v8`, `4v5`, `2v7`, `3v6`), aplica cuadro fijo en Semifinales (`G1v8 vs G4v5`, `G2v7 vs G3v6`) y Final (`GSF1 vs GSF2`), actualiza `EQUIPO_idequipo_ganador` automáticamente al guardar marcador de playoff y bloquea cambios si la siguiente ronda ya inició.
- Implementa los Controladores MVC/API en `backend/app/Http/Controllers/Api/` y sus rutas en `backend/routes/api.php` cubriendo RF-01 a RF-17 y RN-01 a RN-14:
  - `AuthController` (login con bloqueo temporal tras 5 intentos fallidos y error genérico, logout, me) y `UsuarioController` (solo `superadmin`, sin autodesactivarse).
  - `EquipoController` (subida validada de logo jpg/png/webp máx. 2 MB en `storage/app/public/logos` + baja lógica), `TemporadaController` (incluyendo cierre de temporada y bloqueo de edición en finalizadas), `InscripcionController` (cupo máx. 19 y sin duplicar).
  - `JugadorController`, `PlantillaController` (máx. 1 equipo activo por jugador en la temporada y dorsal único 0–99), `EntrenadorController`, `CanchaController`, `ArbitroController`.
  - `JornadaController`, `PartidoController` (alta manual + generador Round-Robin para 19 equipos: 19 jornadas, 9 juegos + 1 descanso por jornada, 171 juegos; sin equipos repetidos ni traslape de cancha en ventana de 120 min), `PartidoArbitroController` (sin duplicar ni traslape de 120 min).
  - `ResultadoController` (sin empates `puntos_local <> puntos_visitante`, cambia `partido.estado = 'finalizado'`), `EstadisticaController` (valores >= 0, jugador perteneciente al equipo local o visitante).
  - `PlayoffController`, `CampeonatoController` (1 campeón tras la Final), `PublicoController` (endpoints públicos sin token ni datos privados), `DashboardController` (KPIs y series para Chart.js) y `ReporteController` (PDFs usando exactamente las vistas Blade en `backend/resources/views/reportes/` con DomPDF + archivos Excel `.xlsx`).
  - Endpoint `GET /api/health` para monitoreo.

3. FRONTEND ANGULAR (CONECTADO AL ENTORNO GRÁFICO BOOTSTRAP 5 EXISTENTE):
- Implementa `frontend/src/environments/environment.ts` y `environment.prod.ts`, modelos/interfaces en `core/models/`, `ApiService` (HttpClient + JSON), `AuthService`, `AuthInterceptor`, `AuthGuard`, `SuperadminGuard` y `AlertService` (SweetAlert2).
- Implementa los `.component.ts` y configura `app.routes.ts` para `app.component`, `navbar`, `sidebar`, `footer`, las 6 páginas de `publico/pages/` (`inicio`, `equipos`, `calendario`, `posiciones`, `estadisticas`, `playoffs`) y las 12 páginas de `admin/pages/` (`login`, `dashboard`, `temporadas`, `equipos`, `jugadores`, `entrenadores`, `canchas-arbitros`, `partidos`, `resultados-estadisticas`, `playoffs-admin`, `usuarios`, `reportes`).
- Conecta en las vistas Bootstrap 5 existentes: `ReactiveFormsModule` con validaciones, **DataTables** (`#tablaCalendarioPublico`, `#tablaPosicionesPublico`, `#tablaEstadisticasPublico` y tablas admin), **Chart.js** (`#chartTopAnotadores`, `#chartPuntosEquipos`, `#chartEstadoPartidos`), **SweetAlert2** en todas las alertas/confirmaciones y descarga Blob de reportes PDF/Excel.

4. PREPARACIÓN PARA GITHUB + RAILWAY Y VERIFICACIÓN:
- Agrega `Dockerfile` / `nixpacks.toml` + `start.sh` en `backend/` (storage:link, caches y puerto `$PORT` de Railway), configuración Nginx con fallback SPA en `frontend/`, y `docs/GUIA_DESPLIEGUE_RAILWAY.md`.
- Compila y verifica que `ng build --configuration production` y las pruebas de sintaxis/rutas Laravel (`php artisan route:list` / `test`) pasen sin errores. Escribe código claro y bien organizado para que pueda explicarse en defensa oral.
```
