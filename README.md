# Sistema de Gestión y Administración de Liga de Básquetbol Varonil (División 1)

Espacio de trabajo compartido entre **Antigravity** y **Cursor** bajo arquitectura **MVC (Angular + Laravel + MySQL + Bootstrap 5)**.

## División de Responsabilidades

- **Antigravity (ya completado):**
  - Diseño de base de datos (`database/liga_basquetbol.sql`) y especificación técnica (`docs/ESPECIFICACION_MAESTRA.md`).
  - Estructura completa de carpetas MVC (`backend/` y `frontend/`).
  - **Entorno gráfico completo en Bootstrap 5:** tema (`frontend/src/styles.css`), layouts compartidos (`navbar`, `sidebar`, `footer`), 6 vistas del Portal Público, 12 vistas del Panel Administrativo y 4 plantillas Blade PDF en `backend/resources/views/`.
- **Cursor (desarrollo funcional):**
  - Todo el código lógico y funcional en `backend/` (Laravel MVC: Modelos, Controladores, FormRequests, Servicios, Rutas, Seeders, Sanctum, PDF/Excel) y `frontend/` (Angular: lógica `.ts`, `core/` services/guards/interceptors, routing, enlace a las vistas Bootstrap 5, DataTables, Chart.js y SweetAlert2).

## Cómo trabajar en Cursor

1. Abre la carpeta raíz `PROYECTO FINAL PW` en **Cursor**.
2. Abre `prompts/PROMPT_MAESTRO_CURSOR.md` y ejecuta los prompts **fase por fase (Fase 0 a Fase 6)**.
3. Verifica con `prompts/CHECKLIST_VERIFICACION.md` antes de subir a **GitHub** y desplegar en **Railway**.
