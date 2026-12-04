# Checklist de Auditoría Final (Antigravity ↔ Cursor)

Usa esta lista cuando **Cursor** termine de programar el código funcional para verificar que todo cumple con la rúbrica oficial del Proyecto Final:

## 1. Integridad del Diseño y Estructura MVC
- [ ] Se respetó la estructura de carpetas MVC en `backend/` (Modelos, Controladores, Vistas Blade, Rutas) y `frontend/` (`core/`, `shared/`, `publico/`, `admin/`).
- [ ] Se conservó el diseño **Bootstrap 5** en todas las vistas sin romper el layout responsivo ni los estilos de `frontend/src/styles.css`.

## 2. Cobertura Obligatoria de las 4 Unidades
- [ ] **Unidad 1 (Angular):** Componentes reutilizables, plantillas, eventos, data-binding, formularios reactivos con validaciones y rutas SPA.
- [ ] **Unidad 2 (AJAX + JSON):** Operaciones CRUD y consultas asíncronas sin recargar página intercambiando JSON.
- [ ] **Unidad 3 (MVC):** Separación clara de Modelos (`app/Models`), Vistas (`resources/views/reportes` + plantillas Angular) y Controladores (`app/Http/Controllers/Api`).
- [ ] **Unidad 4 (Laravel):** Rutas `routes/api.php`, controladores, modelos Eloquent, `FormRequest` y autenticación Sanctum.

## 3. Librerías y Módulos Exigidos
- [ ] **Dashboard** con KPIs y gráficas reales usando **Chart.js** (`#chartPuntosEquipos`, `#chartEstadoPartidos`, `#chartTopAnotadores`).
- [ ] Tablas dinámicas con **DataTables** funcionando en portal público y panel admin.
- [ ] Alertas y confirmaciones con **SweetAlert2**.
- [ ] Descarga funcional de **Reportes PDF** (usando las vistas Blade en `backend/resources/views/reportes/`) y **Excel**.

## 4. Reglas de Negocio y Despliegue
- [ ] Las **18 tablas** en minúsculas de [liga_basquetbol.sql](file:///c:/xampp/htdocs/PROG_WEB_AVANZADO/PROYECTO%20FINAL%20PW/database/liga_basquetbol.sql) y las **14 reglas de negocio (RN-01 a RN-14)** funcionan correctamente (FIBA 2/1, sin empates, cupo 19, 19 jornadas, traslapes 120 min, cuadro fijo de playoffs, baja lógica y cierre de temporada).
- [ ] Código subido a **GitHub** (sin `.env`, `vendor/` ni `node_modules/`) y publicado en Internet en **Railway** (Frontend, Backend, MySQL, almacenamiento persistente de logos y URL pública HTTPS).
