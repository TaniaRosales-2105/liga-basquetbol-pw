# Guía Paso a Paso de Despliegue en GitHub y Railway

Esta guía detalla cómo publicar el sistema completo en Internet cumpliendo con el indicador obligatorio de evaluación (**Frontend + Backend + MySQL + Almacenamiento + Dominio HTTPS**).

---

## Paso 1: Subir el repositorio a GitHub

1. Instala **Git** si aún no lo tienes (`https://git-scm.com/download/win`).
2. En la carpeta raíz `PROYECTO FINAL PW`, abre una terminal y ejecuta:
   ```bash
   git init
   git add .
   git commit -m "Proyecto Final: Liga de Basquetbol Angular + Laravel MVC"
   git branch -M main
   git remote add origin https://github.com/TU-USUARIO/liga-basquetbol-pw.git
   git push -u origin main
   ```
   *(El archivo `.gitignore` ya excluye `.env`, `backend/vendor/` y `frontend/node_modules/`).*

---

## Paso 2: Crear Proyecto y Base de Datos MySQL en Railway

1. Inicia sesión en [Railway](https://railway.app/) con tu cuenta de GitHub.
2. Haz clic en **New Project → Provision MySQL**.
3. En la pestaña **Variables** del servicio MySQL anota: `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`.

---

## Paso 3: Desplegar el Backend Laravel en Railway

1. Dentro del mismo proyecto en Railway, haz clic en **+ New → GitHub Repo** y selecciona tu repositorio.
2. Ve a **Settings → Source → Root Directory** y escribe: `/backend`.
3. En **Settings → Networking**, haz clic en **Generate Domain** para obtener la URL pública HTTPS del backend (ej. `https://liga-backend.up.railway.app`).
4. En **Settings → Volumes**, agrega un **Volume** con Mount Path:
   `/app/storage/app/public`
   *(Esto garantiza que los logos subidos de los equipos no se pierdan en reinicios o redeploys).*
5. En **Variables**, configura:
   - `APP_NAME=Liga de Basquetbol Div 1`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` *(genera una clave ejecutando `php artisan key:generate --show`)*
   - `APP_URL=https://TU-BACKEND.up.railway.app`
   - `FRONTEND_URL=https://TU-FRONTEND.up.railway.app`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=${{MySQL.MYSQLHOST}}`
   - `DB_PORT=${{MySQL.MYSQLPORT}}`
   - `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`
   - `DB_USERNAME=${{MySQL.MYSQLUSER}}`
   - `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`
6. Railway compilará usando `backend/Dockerfile`, ejecutará `php artisan migrate --force` y `AdminSeeder`, y expondrá `/api/health`.
   - *(Opcional para cargar los 19 equipos de demostración en producción, abre la terminal del servicio o ejecuta una vez el `DemoLigaSeeder`)*:
     `php artisan db:seed --class=DemoLigaSeeder --force`

---

## Paso 4: Conectar y Desplegar el Frontend Angular

1. Antes del último `git push` (o editando el archivo), abre `frontend/src/environments/environment.prod.ts` y reemplaza las URLs de ejemplo por el dominio HTTPS generado para tu backend:
   ```ts
   export const environment = {
     production: true,
     apiUrl: 'https://TU-BACKEND.up.railway.app/api',
     storageBaseUrl: 'https://TU-BACKEND.up.railway.app',
   };
   ```
2. Sube el cambio a GitHub (`git add . && git commit -m "Configurar URL prod" && git push`).
3. En el mismo proyecto de Railway, haz clic en **+ New → GitHub Repo**, selecciona el mismo repositorio y configura **Settings → Source → Root Directory**: `/frontend`.
4. Ve a **Settings → Networking → Generate Domain** para obtener la URL pública del sistema (ej. `https://liga-basquetbol.up.railway.app`).
5. Actualiza `FRONTEND_URL` en las variables del Backend con esa URL exacta (sin barra final `/`).

---

## Credenciales iniciales del Administrador

- **Usuario:** `admin`
- **Contraseña inicial:** `Admin123!` *(Cámbiala al ingresar al panel).*
