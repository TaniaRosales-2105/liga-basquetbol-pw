# Prompts Listos para Cargar en Cursor (Solo Código Funcional sobre Entorno Gráfico Existente)

> **Importante antes de empezar:**
> - **Antigravity ya creó toda la estructura de carpetas MVC y todo el entorno gráfico en Bootstrap 5** (`frontend/src/index.html`, `frontend/src/styles.css`, `frontend/src/assets/img/`, todos los `.component.html`/`.component.css` en `shared/`, `publico/` y `admin/`, y las plantillas Blade en `backend/resources/views/`).
> - **Cursor debe encargarse ÚNICAMENTE de programar el funcionamiento (código Laravel MVC y lógica Angular TypeScript)** conectándolo sobre esas vistas gráficas sin rediseñarlas ni sobrescribirlas.
> - Abre `PROYECTO FINAL PW` en **Cursor** y ejecuta **una fase a la vez (Fase 0 a Fase 6)**.

---

## Contexto Inicial (Copiar al abrir un chat nuevo en Cursor)

```text
Lee @docs/ESPECIFICACION_MAESTRA.md, @database/liga_basquetbol.sql y @.cursor/rules/arquitectura-proyecto.mdc.
En este proyecto la estructura MVC y todo el entorno gráfico en Bootstrap 5 YA están creados (revisa `frontend/src/app/` y `backend/resources/views/`).
Tu responsabilidad es implementar exclusivamente TODO EL FUNCIONAMIENTO Y CÓDIGO LÓGICO (Laravel MVC en `backend/` y Angular TypeScript/AJAX/DataTables/Chart.js/SweetAlert2 en `frontend/`) enlazando tus controladores, servicios y variables a las vistas gráficas existentes sin perder su diseño Bootstrap 5.
```

---

## Fase 0: Inicialización Segura de Laravel y Angular (Preservando Vistas Existentes)

```text
Ejecuta la FASE 0 verificando el entorno e instalando Laravel y Angular SIN sobrescribir las vistas ya creadas:

1. Revisa versiones locales (`php -v` o `C:\xampp\php\php.exe -v`, `composer -V`, `node -v`, `npm.cmd -v`). En PowerShell usa `npm.cmd` si `npm.ps1` está bloqueado. Si falta PHP o Composer en PATH, infórmalo antes de continuar.
2. Inicializa Laravel en `_tmp_backend` (`composer create-project laravel/laravel _tmp_backend`) y copia su contenido dentro de `backend/` **SIN sobrescribir** `backend/resources/views/layouts/reporte_base.blade.php` ni `backend/resources/views/reportes/*.blade.php`. Elimina `_tmp_backend` y los `.gitkeep` innecesarios.
3. Inicializa Angular (con Routing y CSS, sin SSR) en `_tmp_frontend` y copia `package.json`, `angular.json`, `tsconfig*.json` y el arranque (`main.ts`, `app.config.ts` / `app.routes.ts`) dentro de `frontend/` **SIN sobrescribir** `frontend/src/index.html`, `frontend/src/styles.css`, `frontend/src/assets/img/*` ni ninguno de los archivos `.component.html` y `.component.css` ya existentes en `frontend/src/app/`. Elimina `_tmp_frontend`.
4. Instala las dependencias:
   - En `backend/`: `laravel/sanctum`, `barryvdh/laravel-dompdf` y `phpoffice/phpspreadsheet` (o `maatwebsite/excel` compatible).
   - En `frontend/`: `bootstrap`, `@popperjs/core`, `sweetalert2`, `chart.js`, `datatables.net`, `datatables.net-bs5` y `jquery`.
5. Configura `frontend/src/environments/environment.ts` y `environment.prod.ts` con `apiUrl`.
6. Comprueba que `php artisan --version` y `ng version` respondan correctamente.
```

---

## Fase 1: Backend MVC — Base de Datos, 18 Modelos Eloquent y Autenticación (`RF-01`, `RF-14`)

```text
Ejecuta la FASE 1 en `backend/` siguiendo el patrón MVC y @database/liga_basquetbol.sql:

1. Configura `.env` y `config/database.php` para MySQL (`liga_basquetbol`).
2. Crea migraciones y seeders coherentes con las 18 tablas en minúsculas (`temporada`, `equipo`, `jugador`, `entrenador`, `arbitro`, `cancha`, `jornada`, `usuario`, `equipo_has_temporada`, `jugador_has_equipo`, `entrenador_has_equipo`, `partido`, `resultado`, `fase_playoff`, `enfrentamiento_playoff`, `campeonato`, `partido_has_arbitro`, `jugador_has_partido`) más `personal_access_tokens` de Sanctum.
3. Crea los **18 Modelos Eloquent** en `backend/app/Models/` con `$table` en minúsculas, `$primaryKey` exacta, `$timestamps = false` donde corresponda, relaciones (`belongsTo`, `hasMany`, `belongsToMany`) y `scopeActivos`.
4. Configura `Usuario` como autenticador (`Authenticatable`, `HasApiTokens`, campo `contrasena_hash`).
5. Crea `AdminSeeder` (`usuario: admin`, rol `superadmin`, `Hash::make`) y `DemoLigaSeeder` (1 temporada con 19 equipos, jugadores, canchas, árbitros y partidos de prueba).
6. Crea `AuthController` (`POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`) con bloqueo temporal tras 5 intentos fallidos (`intentos_fallidos`, `bloqueado_hasta`) y error genérico (`RF-01`).
7. Crea `UsuarioController` (`RF-14`: CRUD usuarios admin + baja lógica + cambio de contraseña, restringido a `superadmin`, impidiendo autodesactivarse o dejar el sistema sin un `superadmin` activo).
8. Configura CORS en `config/cors.php` leyendo `FRONTEND_URL`.
```

---

## Fase 2: Backend MVC — Catálogos, Inscripciones, Plantillas y Calendario (`RF-02` a `RF-08`)

```text
Ejecuta la FASE 2 en `backend/` implementando Controladores y FormRequests según @docs/ESPECIFICACION_MAESTRA.md:

1. Crea clases `FormRequest` en `backend/app/Http/Requests/` para validar todas las entradas y responder JSON 422 claro.
2. Implementa los Controladores API en `backend/app/Http/Controllers/Api/`:
   - `EquipoController` (`RF-02`): CRUD, baja lógica (`activo = 0`) y subida validada de `logo` (jpg/png/webp, máx 2 MB en `storage/app/public/logos`).
   - `TemporadaController` (`RF-03`): CRUD y cierre de temporada (`PATCH /api/temporadas/{id}/cerrar` -> `estado = 'finalizada'`); bloquear cambios si está finalizada (`RN-14`).
   - `InscripcionController` (`RF-03`): inscribir/retirar equipos validando unicidad (`RN-01`) y cupo máximo (`cupo_equipos = 19`, `RN-02`).
   - `JugadorController` y `PlantillaController` (`RF-04`): CRUD jugadores + asignación a equipo/temporada validando máximo 1 equipo activo por jugador en la temporada (`RN-03`) y dorsal único (0–99) en ese equipo.
   - `EntrenadorController` (`RF-05`): CRUD y asignación histórica por equipo/temporada.
   - `CanchaController` y `ArbitroController` (`RF-06`): CRUD con baja lógica.
   - `JornadaController` y `PartidoController` (`RF-07`): alta manual y **generador automático Round-Robin** (para 19 equipos: 19 jornadas, 9 juegos + 1 descanso por jornada, 171 encuentros). Validar equipos distintos e inscritos (`RN-04`), sin duplicar cruces (`RN-05`) y sin traslape de cancha en ventana de **120 minutos** (`RN-12`).
   - `PartidoArbitroController` (`RF-08`): asignar/quitar árbitros validando no duplicado y no traslape horario de **120 minutos** (`RN-12`).
3. Registra todas las rutas protegidas con `auth:sanctum` en `backend/routes/api.php`.
```

---

## Fase 3: Backend MVC — Resultados, Estadísticas, FIBA, Playoffs, Dashboard y Reportes (`RF-09` a `RF-13`, `RF-16`, `RF-17`)

```text
Ejecuta la FASE 3 en `backend/`:

1. Crea en `backend/app/Services/`:
   - `ClasificacionFibaService`: calcula la tabla de posiciones sobre partidos `tipo = 'regular'` y `estado = 'finalizado'` con reglas **FIBA** (2 pts victoria, 1 pt derrota; desempate: puntos totales → duelo directo → diferencia de puntos → puntos a favor).
   - `PlayoffBracketService`: genera los 4 cruces de Cuartos (`1v8`, `4v5`, `2v7`, `3v6`) con el Top 8; aplica **cuadro fijo** en Semifinales (`G1v8 vs G4v5`, `G2v7 vs G3v6`) y Final (`GSF1 vs GSF2`); actualiza automáticamente `EQUIPO_idequipo_ganador` al guardar marcador de playoff y bloquea cambios si la siguiente ronda ya tiene partido.
2. Implementa los Controladores:
   - `ResultadoController` (`RF-09`): guarda marcador (`puntos_local <> puntos_visitante`, sin empates), cambia `partido.estado = 'finalizado'`, bloquea temporadas cerradas.
   - `EstadisticaController` (`RF-10`): guarda estadísticas individuales (`>= 0`) validando pertenencia del jugador al equipo local o visitante del partido (`RN-11`).
   - `PlayoffController` y `CampeonatoController` (`RF-13`): generar playoffs, programar partido de cruce (ventana 120 min) y registrar campeón único tras la Final (`RN-10`).
   - `PublicoController` (`RF-11`, `RF-12`, `RF-13`, `RF-15`): endpoints públicos sin token para temporadas, equipos/plantillas, partidos/resultados, posiciones FIBA, estadísticas/líderes y playoffs/campeón (sin exponer datos privados).
   - `DashboardController` (`RF-16`): KPIs y series JSON para las gráficas Chart.js del Dashboard.
   - `ReporteController` (`RF-17`): usa las **vistas Blade ya existentes** en `backend/resources/views/reportes/` (`posiciones_pdf.blade.php`, `calendario_pdf.blade.php`, `playoffs_pdf.blade.php`) con DomPDF y genera exportaciones Excel (`.xlsx`) de posiciones y estadísticas.
```

---

## Fase 4: Frontend Angular — Lógica Core, Shared y Portal Público

```text
Ejecuta la FASE 4 en `frontend/` conectando la lógica TypeScript a las vistas Bootstrap 5 YA EXISTENTES:

1. Crea en `frontend/src/app/core/`:
   - Interfaces/modelos TypeScript en `models/` para todas las respuestas API.
   - `ApiService` (consumo `HttpClient` + JSON hacia `environment.apiUrl`).
   - `AuthService`, `AuthInterceptor` (Bearer Token + manejo de errores 401/403/422/500), `AuthGuard` y `SuperadminGuard`.
   - `AlertService` con **SweetAlert2** (éxito, error, advertencia y confirmación).
2. Crea los `.component.ts` correspondientes a los componentes compartidos ya maquetados en `frontend/src/app/shared/components/`:
   - `navbar.component.ts` (poblar selector global de temporada y rutas activas).
   - `sidebar.component.ts` (mostrar enlaces según rol y botón de cerrar sesión).
   - `footer.component.ts`.
   - Enlaza sus plantillas `.component.html` existentes manteniendo el diseño Bootstrap 5 intacto.
3. Crea los `.component.ts` y configura las rutas en `app.routes.ts` para las 6 páginas públicas ya maquetadas en `frontend/src/app/publico/pages/`:
   - `inicio`, `equipos` (con carga de plantilla en `#modalPlantillaPublica`), `calendario` (con **DataTables** en `#tablaCalendarioPublico` y descarga PDF), `posiciones` (con **DataTables** en `#tablaPosicionesPublico`, resaltado `.fila-playoff` Top 8 y descargas PDF/Excel), `estadisticas` (líderes, **Chart.js** en `#chartTopAnotadores`, **DataTables** en `#tablaEstadisticasPublico` y descarga Excel) y `playoffs` (cuadro fijo + campeón + descarga PDF).
4. Revisa los comentarios `<!-- [CURSOR]: ... -->` en cada `.component.html` y sustituye los datos estáticos de ejemplo por los bindings reales de Angular manteniendo las clases Bootstrap 5 intactas.
```

---

## Fase 5: Frontend Angular — Lógica del Panel Administrativo

```text
Ejecuta la FASE 5 en `frontend/` conectando toda la lógica administrativa sobre las 12 vistas Bootstrap 5 YA EXISTENTES en `frontend/src/app/admin/pages/`:

1. Crea los `.component.ts` con `ReactiveFormsModule`, validaciones en cliente, llamadas AJAX/JSON, **DataTables** y confirmaciones **SweetAlert2** para:
   - `login` (`RF-01`)
   - `dashboard` (`RF-16`, inicializando **Chart.js** en `#chartPuntosEquipos` y `#chartEstadoPartidos`)
   - `temporadas` (`RF-03`: CRUD, cierre de temporada e inscripciones con barra `X / 19`)
   - `equipos` (`RF-02`: subida de logo con `FormData`, vista previa y baja lógica)
   - `jugadores` (`RF-04`: catálogo y plantillas por equipo/temporada)
   - `entrenadores` (`RF-05`)
   - `canchas-arbitros` (`RF-06`)
   - `partidos` (`RF-07`, `RF-08`: generador Round-Robin, alta manual y modal `#modalAsignarArbitro`)
   - `resultados-estadisticas` (`RF-09`, `RF-10`: marcador sin empates y tabla editable por jugador)
   - `playoffs-admin` (`RF-13`: generar Cuartos Top 8, programar cruces y oficializar campeón)
   - `usuarios` (`RF-14`: protegido por `SuperadminGuard`)
   - `reportes` (`RF-17`: descarga Blob de PDF y Excel)
2. Conserva intacta la maquetación Bootstrap 5 de cada `.component.html` y `.component.css`, actualizando únicamente los bindings de Angular y las tablas dinámicas.
3. Verifica que `ng build` compile sin errores.
```

---

## Fase 6: Producción y Despliegue (`GitHub + Railway`)

```text
Ejecuta la FASE 6 para preparar el despliegue completo en GitHub y Railway:

1. En `backend/`:
   - Agrega `Dockerfile` o `nixpacks.toml` + `start.sh` para Railway (`php artisan config:cache`, `php artisan route:cache`, `php artisan storage:link` y arranque en `$PORT`).
   - Agrega endpoint `GET /api/health` que valide conexión a MySQL.
   - Asegura CORS dinámico con `FRONTEND_URL` y uso de variables de entorno para MySQL.
2. En `frontend/`:
   - Verifica `ng build --configuration production` sin errores.
   - Agrega `Dockerfile` / configuración Nginx con fallback SPA (`try_files $uri $uri/ /index.html;`) para desplegar en Railway (o configuración equivalente para Vercel/Netlify).
3. Crea `docs/GUIA_DESPLIEGUE_RAILWAY.md` con instrucciones paso a paso para publicar repositorio en GitHub, base MySQL, Laravel (con Railway Volume en `/app/storage/app/public`) y Angular en Internet.
```
