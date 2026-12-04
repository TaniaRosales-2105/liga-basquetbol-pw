# Guía Exacta de Correcciones para los Avances 1, 2 y 3 (Alineada al Proyecto Final)

Este documento detalla los cambios exactos que debes aplicar en tus documentos de los **Avances 1, 2 y 3** y en tu documento técnico final de 13 apartados para cumplir al 100% con los requisitos oficiales de la materia **Programación Web Avanzado** utilizando **Angular + Laravel + MySQL**, publicados mediante **GitHub + Railway**.

---

## 1. Correcciones para el 1er. Avance (`_U1`)

### A. Sección 3: Módulos del sistema (págs. 4–5)
- **Agregar mención explícita al Dashboard y Reportes** exigidos en la guía del Proyecto Final:
  - El **Módulo 1 / Panel Administrativo** incorpora un **Dashboard** con indicadores generales y gráficas (**Chart.js**).
  - Los módulos de **Tabla de Posiciones, Calendario, Estadísticas y Playoffs** integran generación de **Reportes en PDF/Excel** y tablas dinámicas (**DataTables**).

### B. Sección 4: Tecnologías que empleará (pág. 6)
- **Corregir:** El Avance 1 solo mencionaba Angular, TypeScript y Componentes/Plantillas. Debe describir la integración completa de las **4 unidades**:
  1. **Unidad 1 — Angular + TypeScript + Bootstrap 5:** SPA con componentes reutilizables, plantillas, directivas, formularios reactivos con validación, **DataTables**, **SweetAlert2** y **Chart.js**.
  2. **Unidad 2 — AJAX / JSON:** Consumo asíncrono mediante `HttpClient` / `Fetch API` intercambiando JSON con el backend.
  3. **Unidad 3 — Patrón de Diseño MVC:** Separación estricta de **Modelos** (Eloquent), **Vistas** (plantillas Blade para reportes PDF en servidor + vistas/plantillas de componentes en Angular) y **Controladores** (API REST y Reportes en Laravel).
  4. **Unidad 4 — Laravel (PHP 8.2+) + MySQL:** Framework backend encargado de rutas API, validaciones FormRequest, autenticación por token (**Laravel Sanctum**), ORM Eloquent sobre la base de datos `liga_basquetbol` y generación de reportes PDF/Excel.

---

## 2. Correcciones para el 2do. Avance (`_U2`)

### A. Lista de entidades (pág. 3) y diagramas (págs. 4–7)
- Corregir `18. Jugador_Has_Part` → `18. Jugador_Has_Partido`.
- Corregir `Enfrentamiento_Palyoof` / `Fase_playoof` / `Fase_Playoof` → `Enfrentamiento_Playoff` / `Fase_Playoff`.
- Regenerar el diagrama de Workbench importando [liga_basquetbol.sql](file:///c:/xampp/htdocs/PROG_WEB_AVANZADO/PROYECTO%20FINAL%20PW/database/liga_basquetbol.sql) para que coincidan exactamente los nombres de columnas, PKs y FKs (incluyendo `TEMPORADA_idtemporada` en `jugador_has_equipo` y `entrenador_has_equipo`).

### B. Ajustes críticos al SQL para Laravel y Railway (Linux)
Se conservan las **18 tablas** de negocio, con estas mejoras clave en [liga_basquetbol.sql](file:///c:/xampp/htdocs/PROG_WEB_AVANZADO/PROYECTO%20FINAL%20PW/database/liga_basquetbol.sql):
1. **Nombres de tablas en minúsculas (`temporada`, `equipo`, `partido`, etc.):** Crucial porque MySQL en Railway corre sobre Linux (`lower_case_table_names=0`, sensible a mayúsculas/minúsculas), evitando errores al consultar desde Laravel en producción.
2. **`temporada`:** Incorpora `division`, `cupo_equipos` (`19`), `puntos_victoria` (`2`), `puntos_derrota` (`1`), `estado` (`planificada`, `en_curso`, `finalizada`) y `activo`.
3. **Baja lógica e integridad histórica (`RN-14`):** Campo `activo` en catálogos y reemplazo de `ON DELETE CASCADE` históricos por `ON DELETE RESTRICT`.
4. **`partido` y `resultado`:** `tipo` (`regular` | `playoff`), `estado` (`programado` | `finalizado` | `cancelado`), FKs compuestas contra `equipo_has_temporada` y `CHECK (puntos_local <> puntos_visitante)` (sin empates en básquetbol).
5. **`usuario`:** Incluye `rol` (`admin`, `superadmin`), `activo`, `intentos_fallidos` y `bloqueado_hasta`. *(Nota: al instalar Laravel Sanctum en el backend, las tablas técnicas del framework como `migrations` y `personal_access_tokens` conviven con las 18 tablas del dominio de la liga).*

---

## 3. Correcciones para el 3er. Avance (`_U3`)

### A. Reglas de negocio (págs. 2–4)
- **RN-05:** 19 equipos a una vuelta = **19 jornadas**, 9 partidos y 1 descanso (*bye*) por jornada (171 partidos).
- **RN-07:** **Estándar FIBA** (2 pts victoria, 1 pt derrota; desempate por duelo directo, diferencia de puntos y puntos a favor; solo partidos regulares finalizados).
- **RN-08 y RN-09:** **Cuadro fijo** de playoffs (`1v8` vs `4v5`, `2v7` vs `3v6`), avance automático al registrar el marcador y bloqueo de edición si la ronda siguiente ya inició.
- **RN-12:** Ventana de **120 minutos** para validar traslape de cancha y árbitro.

### B. Requerimientos Funcionales y rutas API (págs. 4–11)
- **Cambiar rutas de ejemplo `/api/*.php` por rutas REST de Laravel:** Por ejemplo `/api/auth/login`, `/api/equipos`, `/api/temporadas`, `/api/partidos`, `/api/resultados`, `/api/playoffs/generar`, `/api/publico/posiciones`, `/api/reportes/posiciones/pdf`.
- **Incorporar los requerimientos faltantes exigidos por el Proyecto Final:**
  - **RF-14:** Gestión de usuarios administradores (Módulo 14).
  - **RF-15:** Consulta pública de equipos y plantillas (Módulo 13).
  - **RF-16:** **Dashboard administrativo** con KPIs y gráficas dinámicas (**Chart.js**).
  - **RF-17:** **Generación de Reportes PDF y Excel** (tabla de posiciones, calendario, estadísticas y playoffs).
  - Uso transversal de **DataTables** y **SweetAlert2** en vistas de Angular.
