# Especificación Maestra Unificada del Proyecto
**Sistema de Gestión y Administración de Liga de Básquetbol Varonil (División 1)**

---

## 1. Stack Tecnológico Oficial (Integración de las 4 Unidades)

| Capa / Unidad | Tecnología | Responsabilidad en el sistema |
|---|---|---|
| **U1. Frontend** | **Angular** + **TypeScript** + **HTML5/CSS3** + **Bootstrap 5** | SPA organizada en componentes reutilizables, plantillas, directivas, enrutamiento (`Router`), formularios reactivos con validaciones en cliente y vistas responsivas (Portal Público y Panel Admin). |
| **U1/U2. Librerías UI** | **DataTables**, **SweetAlert2**, **Chart.js** | Tablas dinámicas con búsqueda/paginación/ordenamiento (**DataTables**), alertas y confirmaciones (**SweetAlert2**), gráficas en Dashboard y estadísticas (**Chart.js**). |
| **U2. Comunicación** | **AJAX (`HttpClient` / `Fetch API`) + JSON** | Peticiones asíncronas sin recargar la página para consultas, altas, ediciones, bajas lógicas y descarga de reportes; interceptor HTTP para adjuntar token Bearer y manejar errores. |
| **U3. Arquitectura** | **Patrón MVC integrado** | Separación de **Modelos** (Eloquent ORM en `app/Models`), **Controladores** (`app/Http/Controllers/Api`) y **Vistas** (plantillas **Blade** en `resources/views/reportes` para PDFs + vistas/plantillas de componentes en Angular). |
| **U4. Backend** | **Laravel** (PHP 8.2+) + **Laravel Sanctum** | Enrutamiento `routes/api.php`, validación con `FormRequest`, autenticación por tokens Bearer, lógica de negocio transaccional (`DB::transaction`), carga de logos y generación de reportes. |
| **Reportes** | **DomPDF (`barryvdh/laravel-dompdf`)** + **Excel (`PhpSpreadsheet` / `Maatwebsite/Excel` o CSV/XLSX)** | Exportación descargable de Tabla de Posiciones, Calendario de Jornadas, Estadísticas y Playoffs en **PDF** y **Excel**. |
| **Base de Datos** | **MySQL 8.0+ / MariaDB 10.4+ (`InnoDB`)** | Base de datos `liga_basquetbol` con **18 tablas de negocio** en minúsculas y protección referencial `ON DELETE RESTRICT`. |
| **Despliegue** | **GitHub + Railway** | Repositorio monorepo en GitHub conectado a Railway (Servicios: MySQL, Laravel API + Storage Volume y Frontend Angular o Vercel/Netlify). |

---

## 2. Trazabilidad: 14 Módulos ↔ 18 Tablas ↔ 17 Requerimientos Funcionales

| Módulo (Avance 1) | Tablas (`liga_basquetbol`) | Requerimientos Funcionales |
|---|---|---|
| M1. Administración de la liga | `temporada` | RF-03, RF-16 |
| M2. Gestión de equipos | `equipo`, `equipo_has_temporada` | RF-02, RF-03 |
| M3. Gestión de jugadores y entrenadores | `jugador`, `jugador_has_equipo`, `entrenador`, `entrenador_has_equipo` | RF-04, RF-05 |
| M4. Gestión de instalaciones | `cancha` | RF-06 |
| M5. Gestión de árbitros | `arbitro` | RF-06 |
| M6. Gestión del calendario | `jornada`, `partido` | RF-07, RF-17 |
| M7. Gestión de partidos | `partido`, `partido_has_arbitro` | RF-07, RF-08 |
| M8. Registro de resultados | `resultado`, `partido` | RF-09 |
| M9. Estadísticas | `jugador_has_partido` | RF-10, RF-16, RF-17 |
| M10. Tabla de posiciones | `temporada`, `equipo_has_temporada`, `partido`, `resultado` | RF-09, RF-12, RF-17 |
| M11. Playoffs | `fase_playoff`, `enfrentamiento_playoff`, `partido`, `resultado` | RF-13, RF-17 |
| M12. Campeonato | `campeonato` | RF-13 |
| M13. Consulta pública | Lectura pública sin autenticación | RF-11, RF-12, RF-13, RF-15 |
| M14. Administración de usuarios | `usuario` (+ `personal_access_tokens` de Sanctum) | RF-01, RF-14 |

---

## 3. Reglas de Negocio Consolidadas (RN-01 a RN-14)

- **RN-01. Participación por temporada:** Un equipo puede inscribirse una sola vez por temporada (`UNIQUE (EQUIPO_idequipo, TEMPORADA_idtemporada)`).
- **RN-02. Cupo de la liga:** Cada temporada define `cupo_equipos` (default **19**). Se rechazan inscripciones si el total de inscritos activos alcanza el cupo.
- **RN-03. Plantilla por temporada:** Un jugador puede tener como máximo **un equipo activo** (`fecha_baja IS NULL`) en una temporada, y no puede repetirse `numero_camiseta` (0–99) entre jugadores activos del mismo equipo y temporada.
- **RN-04. Identidad de partido:** Local y visitante deben ser distintos (`EQUIPO_idequipo_local <> EQUIPO_idequipo_visitante`) y ambos estar inscritos en la temporada.
- **RN-05. Calendario regular:** Todos contra todos a una vuelta. Con 19 equipos: **19 jornadas**, 9 partidos y 1 equipo en descanso (*bye*) por jornada ($19 \times 18 / 2 = 171$ partidos).
- **RN-06. Resultado único y sin empates:** Un único resultado por partido (`puntos_local <> puntos_visitante`). Guardar el resultado cambia `partido.estado` a `'finalizado'`.
- **RN-07. Puntuación y desempate (Estándar FIBA):**
  - **2 puntos** por victoria, **1 punto** por derrota, computando solo partidos con `tipo = 'regular'` y `estado = 'finalizado'`.
  - **Criterios de desempate:** 1) Puntos totales, 2) Duelo directo entre empatados, 3) Diferencia de puntos ($PF - PC$), 4) Puntos a favor ($PF$).
- **RN-08. Clasificación a playoffs:** Clasifican los **8 mejores** de la fase regular. Cuartos de Final: Cruce 1 (`1.º vs 8.º`), Cruce 2 (`4.º vs 5.º`), Cruce 3 (`2.º vs 7.º`), Cruce 4 (`3.º vs 6.º`).
- **RN-09. Eliminación directa (Cuadro fijo):** Al registrar el resultado de un partido de playoff, se actualiza automáticamente `EQUIPO_idequipo_ganador`:
  - **Semifinal 1:** Ganador Cruce 1 vs. Ganador Cruce 2
  - **Semifinal 2:** Ganador Cruce 3 vs. Ganador Cruce 4
  - **Final:** Ganador Semifinal 1 vs. Ganador Semifinal 2
  - Se bloquea editar un resultado de playoff si el enfrentamiento de la siguiente fase ya tiene partido programado o finalizado.
- **RN-10. Campeonato único:** Un solo campeón por temporada en `campeonato`, habilitado tras finalizar la final.
- **RN-11. Estadística individual:** Puntos, rebotes, asistencias y faltas enteros no negativos; un registro por jugador-partido; el jugador debe pertenecer al equipo local o visitante en esa temporada.
- **RN-12. Arbitraje y traslapes horarios:** Múltiples árbitros por partido sin duplicados. Ventana de **120 minutos** (`[fecha_hora, fecha_hora + 120 min)`) para bloquear traslapes en cancha y árbitro.
- **RN-13. Acceso a la información:** Rutas `/api/publico/*` abiertas sin token (omitiendo datos privados/usuarios). Toda ruta administrativa exige `auth:sanctum` (token Bearer válido).
- **RN-14. Integridad histórica y baja lógica:** Catálogos con `activo = 0`; temporadas cerradas (`estado = 'finalizada'`) son de solo lectura; `ON DELETE RESTRICT` en base de datos.

---

## 4. Requerimientos Funcionales (RF-01 a RF-17) — API Laravel + Angular

| ID | Funcionalidad | Endpoints Laravel (`/api/...`) | Controlador / Modelos |
|---|---|---|---|
| **RF-01** | Inicio y cierre de sesión | `POST /api/auth/login`<br>`POST /api/auth/logout`<br>`GET /api/auth/me` | `AuthController`<br>`Usuario` |
| **RF-02** | Equipos (CRUD + logo + baja lógica) | `GET /api/equipos`<br>`POST /api/equipos`<br>`PUT/POST /api/equipos/{id}`<br>`PATCH /api/equipos/{id}/estado` | `EquipoController`<br>`Equipo` |
| **RF-03** | Temporadas, cierre e inscripciones | `GET/POST/PUT /api/temporadas`<br>`PATCH /api/temporadas/{id}/cerrar`<br>`POST /api/inscripciones` | `TemporadaController`, `InscripcionController`<br>`Temporada`, `EquipoHasTemporada` |
| **RF-04** | Jugadores y plantillas | `GET/POST/PUT /api/jugadores`<br>`POST /api/plantillas/asignar`<br>`PATCH /api/plantillas/{id}/baja` | `JugadorController`, `PlantillaController`<br>`Jugador`, `JugadorHasEquipo` |
| **RF-05** | Entrenadores y asignaciones | `GET/POST/PUT /api/entrenadores`<br>`POST /api/entrenadores/asignar` | `EntrenadorController`<br>`Entrenador`, `EntrenadorHasEquipo` |
| **RF-06** | Canchas y árbitros | `GET/POST/PUT /api/canchas`<br>`GET/POST/PUT /api/arbitros` | `CanchaController`, `ArbitroController`<br>`Cancha`, `Arbitro` |
| **RF-07** | Jornadas y partidos regulares | `GET/POST /api/jornadas`<br>`GET/POST/PUT /api/partidos` | `JornadaController`, `PartidoController`<br>`Jornada`, `Partido` |
| **RF-08** | Asignación de árbitros a partidos | `POST /api/partidos/{id}/arbitros`<br>`DELETE /api/partidos/{id}/arbitros/{idArbitro}` | `PartidoArbitroController`<br>`PartidoHasArbitro` |
| **RF-09** | Captura y edición de resultados | `POST /api/resultados` | `ResultadoController`<br>`Resultado`, `Partido` |
| **RF-10** | Estadísticas por jugador y partido | `GET /api/partidos/{id}/estadisticas`<br>`POST /api/estadisticas` | `EstadisticaController`<br>`JugadorHasPartido` |
| **RF-11** | Consulta pública: calendario y resultados | `GET /api/publico/temporadas`<br>`GET /api/publico/partidos` | `PublicoController`<br>`Partido`, `Resultado` |
| **RF-12** | Consulta pública: posiciones FIBA y líderes | `GET /api/publico/posiciones`<br>`GET /api/publico/estadisticas` | `PublicoController`<br>`Partido`, `Resultado`, `JugadorHasPartido` |
| **RF-13** | Playoffs (cuadro fijo) y campeón | `POST /api/playoffs/generar`<br>`POST /api/playoffs/programar-partido`<br>`POST /api/campeonatos`<br>`GET /api/publico/playoffs` | `PlayoffController`, `CampeonatoController`, `PublicoController`<br>`FasePlayoff`, `EnfrentamientoPlayoff`, `Campeonato` |
| **RF-14** | Gestión de usuarios administradores (M14) | `GET/POST/PUT /api/usuarios`<br>`PATCH /api/usuarios/{id}/estado` | `UsuarioController`<br>`Usuario` |
| **RF-15** | Consulta pública: equipos y plantillas (M13) | `GET /api/publico/equipos`<br>`GET /api/publico/equipos/{id}/plantilla` | `PublicoController`<br>`Equipo`, `JugadorHasEquipo` |
| **RF-16** | **Dashboard administrativo (Chart.js)** | `GET /api/dashboard/resumen` | `DashboardController`<br>Consultas agregadas Eloquent |
| **RF-17** | **Reportes PDF y Excel** | `GET /api/reportes/posiciones/pdf`<br>`GET /api/reportes/posiciones/excel`<br>`GET /api/reportes/calendario/pdf`<br>`GET /api/reportes/estadisticas/excel` | `ReporteController`<br>Vistas Blade PDF + exportación XLSX |

---

## 5. Estructura de Carpetas del Monorepo (GitHub + Railway)

```text
PROYECTO FINAL PW/
├── .gitignore
├── database/
│   ├── liga_basquetbol.sql       # Script DDL definitivo (18 tablas en minúsculas)
│   └── seed_inicial.sql          # Referencia de seed SQL manual
├── docs/
│   ├── ESPECIFICACION_MAESTRA.md
│   └── GUIA_CORRECCIONES_AVANCES.md
├── backend/                      # Proyecto Laravel (Root Directory en Railway)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/               # 18 modelos Eloquent + User/Usuario
│   │   └── Services/             # ClasificacionFibaService, PlayoffBracketService
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── resources/views/reportes/ # Vistas Blade para PDFs (MVC en Laravel)
│   ├── routes/api.php
│   └── composer.json
└── frontend/                     # Proyecto Angular (SPA)
    ├── src/app/
    │   ├── core/                 # AuthService, ApiService, Guards, Interceptors
    │   ├── shared/               # Navbar, Sidebar, DataTableWrapper, AlertService (SweetAlert2)
    │   ├── publico/              # Inicio, Calendario, Posiciones, Equipos, Playoffs
    │   └── admin/                # Login, Dashboard (Chart.js), CRUDs y Reportes
    ├── angular.json
    └── package.json
```

---

## 6. Arquitectura de Despliegue (GitHub + Railway)

1. **Repositorio en GitHub:** Subir el monorepo (`frontend/`, `backend/`, `database/`, `docs/`) a GitHub.
2. **Base de datos MySQL en Railway:** Crear el servicio **MySQL** dentro del proyecto de Railway y cargar el esquema (`liga_basquetbol.sql` o `php artisan migrate --seed`).
3. **Backend Laravel en Railway:**
   - Conectar al repo de GitHub configurando **Root Directory** = `/backend`.
   - Configurar variables de entorno: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `CORS_ALLOWED_ORIGINS`.
   - **Almacenamiento persistente de logos:** Montar un **Railway Volume** en `/app/storage/app/public` (y ejecutar `php artisan storage:link` en el arranque) para evitar pérdida de logos en redeploys.
4. **Frontend Angular publicado en Internet:**
   - Conectar `environment.prod.ts` (`apiUrl`) a la URL pública HTTPS del backend en Railway.
   - Publicar desde el mismo repo de GitHub (Root Directory = `/frontend`) ya sea como servicio estático en **Railway** (Nginx/Caddy con fallback SPA a `index.html`) o en **Vercel / Netlify**.
