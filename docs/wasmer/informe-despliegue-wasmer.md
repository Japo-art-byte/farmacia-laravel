# Informe de despliegue: Panel Farmacia en Wasmer Edge

**Fecha:** 23 de noviembre de 2026  
**Proyecto:** Panel administrativo de farmacia (Laravel 13 / PHP 8.3)  
**Propietario Wasmer:** `lcr12345love`  
**Aplicación:** `farmacia`  
**URL pública:** https://farmacia.wasmer.app  
**Dashboard:** https://wasmer.io/apps/lcr12345love/farmacia

---

## 1. Resumen ejecutivo

La aplicación fue desplegada correctamente en el plan gratuito de Wasmer Edge (Hobby), usando:

- **Runtime:** paquete `php/php` versión `8.3.4` sobre WASI.
- **Servidor web:** servidor integrado de PHP apuntando a `/app/public`.
- **Base de datos:** PostgreSQL administrado por Wasmer en la región `fr-roub1`.
- **Migraciones:** job automático `migrate-and-seed` ejecutado después de cada despliegue.
- **Secretos:** `APP_KEY` y credenciales de base de datos administradas por Wasmer (nunca dentro del repositorio).

**Último despliegue realizado (incluye tus modificaciones):**

| Dato | Valor |
| --- | --- |
| Versión de app | `v22` |
| ID de deployment | `1363430` |
| Fecha | 2026-11-23 17:40:52 UTC |
| Package | `c9bf72a8404233a778d8629ba68aa8b2d0531841bdd1e70dabcd85f9c399ebf3` |
| Estado | `Ready` / sirviendo tráfico de producción |

**Cambios incluidos en este despliegue:**

- `resources/css/admin-theme.css` (nuevo tema visual del panel).
- `resources/views/layouts/admin.blade.php` (layout administrativo actualizado).
- `resources/views/auth/login.blade.php` y `resources/views/auth/register.blade.php` (pantallas de autenticación actualizadas).
- `public/assets/static/images/japo-koi.png` (logo/avatar nuevo).
- Assets Vite recompilados en `public/build/`.

**Verificación posterior al despliegue:**

| Comprobación | Resultado |
| --- | --- |
| `php artisan test --compact` | 103 passed, 566 assertions |
| `wasmer package build --check` | OK |
| `GET /` | `302` → `/login` |
| `GET /login` | `200` |
| `GET /assets/static/images/japo-koi.png` | `200` |
| Login `jap@gmail.com` / `12345678` | Redirige a `/home`, usuario "Japo" |

![Pantalla de login publicada](imagenes/01-login.png)

---

## 2. Requisitos previos

1. **Wasmer CLI** instalado (se usó la versión `7.5.0`).
   - En Windows el instalador deja el ejecutable en:
     ```powershell
     C:\Users\User\.wasmer\bin\wasmer.exe
     ```
   - Si el comando `wasmer` no se reconoce, reinicia la terminal o recarga el `PATH`:
     ```powershell
     $env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')
     ```
2. **Sesión iniciada** en Wasmer:
   ```powershell
   wasmer whoami
   # Logged into registry wasmer.io as user lcr12345love
   ```
3. **Node y PHP** disponibles localmente para compilar assets y correr tests.
4. **Cuenta Wasmer plan Hobby** (gratuita, sin tarjeta).

![Panel de la aplicación en el dashboard de Wasmer](imagenes/02-dashboard.png)

---

## 3. Preparar el proyecto antes de subirlo

Desde la raíz del proyecto (`C:\wamp64\www\farmacia`):

```powershell
# 1. Instalar dependencias JS (solo la primera vez o si cambió package.json)
npm install

# 2. Compilar los assets de Blade/Vite
npm run build

# 3. Verificar que Laravel sigue sano
php artisan test --compact

# 4. Verificar que el paquete WASI se puede construir
$env:Path += ";$Home\.wasmer\bin"
wasmer package build --check
```

> El archivo `public/build/manifest.json` debe existir después de `npm run build`. Sin él, las vistas `@vite(...)` fallan en producción.

> Nota: `resources/js/app.js` contiene solo un comentario, por lo que el archivo JS compilado `app-*.js` pesa 0 bytes. Esto es normal en este proyecto; el CSS sí se compila correctamente.

---

## 4. Archivos de configuración para Wasmer

### 4.1 `wasmer.toml`

```toml
[package]
entrypoint = "run"

[dependencies]
"php/php" = "=8.3.4"

[fs]
"/app/" = "."
"/config" = "config"

[[command]]
name = "run"
module = "php/php:php"
runner = "wasi"
[command.annotations.wasi]
main-args = ["-t", "/app/public", "-S", "localhost:8080"]

[[command]]
name = "migrate"
module = "php/php:php"
runner = "wasi"
[command.annotations.wasi]
main-args = ["/app/artisan", "migrate", "--force", "--seed"]
env = ["PHPRC=/config/"]
```

Puntos importantes:

- `entrypoint = "run"` obliga a Edge a iniciar el servidor web y no el comando de migración.
- El comando `migrate` se usa únicamente desde el job `post-deployment`.
- El montaje `/config` expone `config/php.ini` al comando de migración.

### 4.2 `app.yaml`

```yaml
kind: wasmer.io/App.v0
name: farmacia
owner: lcr12345love
package: .
description: Panel administrativo de farmacia

capabilities:
  database:
    engine: postgres

locality:
  regions:
    - fr-roub1

scaling:
  mode: single_concurrency

jobs:
  - name: migrate-and-seed
    trigger: post-deployment
    timeout: 5m
    action:
      execute:
        command: migrate
app_id: da_nkPI5tJUqArV
```

Puntos importantes:

- `capabilities.database.engine: postgres` crea/vincula la base administrada.
- `trigger: post-deployment` garantiza que las migraciones y los seeders corran después de cada versión nueva.
- No se define un bloque `env` con `DB_CONNECTION`, porque eso provocó el incidente descrito en la sección 9. Los valores por defecto de Laravel se ajustaron en `config/*.php`.

### 4.3 `.wasmerignore`

```gitignore
.env
.env.*
node_modules
tests
.git
public/storage
```

> `public/storage` debe excluirse: es un symlink y su inclusión rompe la construcción WASI (`symlink target ... must be relative and stay within the volume`).

### 4.4 `server.php`

```php
<?php

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($uri !== '/' && is_file(__DIR__.'/public'.$uri)) {
    return false;
}

require __DIR__.'/public/index.php';
```

### 4.5 `config/php.ini` (usado por el comando `migrate`)

```ini
opcache.validate_timestamps = 0
opcache.file_update_protection = 0
opcache.max_file_size = 0

upload_max_filesize = "20M"
post_max_size = "25M"
```

### 4.6 Ajustes en la configuración de Laravel

En `config/database.php`:

```php
'default' => env('DB_CONNECTION', 'pgsql'),
// ...
'sslmode' => env('DB_SSLMODE', 'require'),
// ...
'database' => env('DB_DATABASE', env('DB_NAME', 'laravel')),
```

En `config/app.php`:

```php
'name' => env('APP_NAME', 'Farmacia'),
'url' => env('APP_URL', 'https://farmacia.wasmer.app'),
```

Esto permite que la app funcione con las variables que Wasmer inyecta automáticamente (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`) sin depender de un bloque `env` en `app.yaml`.

---

## 5. Crear la app y configurar secretos

Si la app aún no existe, se crea automáticamente con el primer despliegue. Para asegurar el nombre:

```powershell
wasmer app create --name farmacia --owner lcr12345love
```

> Precaución: `wasmer app create --dir .` sobrescribe un `app.yaml` existente. Si eso ocurre, restaura el contenido de la sección 4.2.

Los secretos se administran desde la CLI (no se versionan):

```powershell
# Ver secretos actuales
wasmer app secrets list

# Crear APP_KEY (solo si no existe)
php artisan key:generate --show
wasmer app secrets create APP_KEY "base64:..."

# Borrar un secreto temporal
wasmer app secrets delete APP_DEBUG
```

Secretos actualmente configurados:

- `APP_KEY`
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`
- `WASMER_API_TOKEN`

![Variables de entorno de la app](imagenes/07-environment.png)

> No vuelvas a crear `APP_KEY` con otro valor sin antes rotar sesiones/cookies: se invalidarían los logins activos.

---

## 6. Base de datos PostgreSQL

Wasmer inyecta automáticamente las credenciales de la base vinculada. En el dashboard se ve el recurso conectado:

| Dato | Valor |
| --- | --- |
| Nombre | `db_a988149f` |
| Motor | PostgreSQL |
| Host | `psql.fr-roub1.bengt.wasmernet.com` |
| Puerto | `20184` |
| Región | `fr-roub1` |
| Tamaño actual | ~8.9 MB |

![Base de datos vinculada](imagenes/05-database.png)

La migración usa `DB_SSLMODE=require` por defecto, tal como exige Wasmer.

---

## 7. Desplegar

Comando usado (desde la raíz del proyecto):

```powershell
$env:Path += ";$Home\.wasmer\bin"
wasmer deploy --non-interactive --bump
```

Salida real del último despliegue:

```text
Loading local package (manifest path: C:\wamp64\www\farmacia\.)

Deploying app farmacia (lcr12345love) to Wasmer Edge...

✔ App farmacia (lcr12345love) deployed successfully.

Live:    https://farmacia.wasmer.app
Manage:  https://wasmer.io/apps/lcr12345love/farmacia

Waiting for new deployment to become available...
𖥔 Deployment complete
```

- `--non-interactive` evita preguntas en terminales automatizadas.
- `--bump` es **obligatorio en cada despliegue**: sin él, Wasmer rechaza la versión porque el package ya existe (`The version X already exists for package`).

![Historial de despliegues](imagenes/03-deployments.png)

---

## 8. Migraciones y seeders automáticos

El job `migrate-and-seed` definido en `app.yaml` se ejecuta después de cada deployment:

```text
INFO  Running migrations.
INFO  Nothing to migrate.
INFO  Seeding database.
  Database\Seeders\RoleSeeder ......... DONE
  Database\Seeders\SuperAdminSeeder ... DONE
  Database\Seeders\AjusteSeeder ....... DONE
```

Datos cargados en la base de producción:

| Tabla | Registros |
| --- | --- |
| `empleados` | 6 |
| `roles` | 5 |
| `categorias` | 8 |
| `laboratorios` | 8 |
| `sucursales` | 2 |
| `migrations` | 16 |

![Logs del job de migración](imagenes/04-logs.png)

![Job migrate-and-seed en el dashboard](imagenes/08-jobs.png)

---

## 9. Verificación final

```powershell
curl.exe -sS -o NUL -w "root=%{http_code}\n" https://farmacia.wasmer.app/
curl.exe -sS -o NUL -w "login=%{http_code}\n" https://farmacia.wasmer.app/login
curl.exe -sS -o NUL -w "logo=%{http_code}\n" https://farmacia.wasmer.app/assets/static/images/japo-koi.png
```

Resultado:

```text
root=302
login=200
logo=200
```

Luego se inició sesión en el navegador con `jap@gmail.com` / `12345678` y se confirmó el acceso a `/home`:

![Panel principal autenticado](imagenes/06-home.png)

---

## 10. Incidente resuelto: `500 Internal Server Error`

Durante el despliegue inicial la app respondía 500 incluso para archivos estáticos.

**Diagnóstico:**

1. Los logs de Wasmer no mostraban error de Laravel porque el fallo ocurría al arrancar la app.
2. Al activar temporalmente `debug: true` en `app.yaml` y el secreto `APP_DEBUG`, Laravel mostró:
   ```text
   SQLSTATE[42P01]: Undefined table: 7 ERROR: relation "sessions" does not exist
   ```
3. La base PostgreSQL estaba vacía: el job de migración corría con el default de Laravel (`sqlite`), mientras el servidor web usaba `pgsql` por la variable `DB_CONNECTION` definida en `app.yaml`.

**Corrección aplicada:**

- Se cambió el default en `config/database.php` a `pgsql`.
- Se eliminó el bloque `env` de `app.yaml` para evitar sobrescrituras conflictivas.
- Se volvió a desplegar con `--bump`, el job migró contra PostgreSQL y se crearon las 24 tablas.
- Se desactivó `debug` y se borró el secreto `APP_DEBUG`.

**Lección:** en Wasmer, cuando se usa la base administrada, conviene fijar el default de conexión en la configuración de Laravel y dejar que Wasmer inyecte solo las credenciales.

---

## 11. Cómo publicar futuras modificaciones

Cada vez que hagas cambios en el proyecto:

```powershell
cd C:\wamp64\www\farmacia

# Si cambiaste CSS/JS/Blade con @vite:
npm run build

# Verificación rápida
php artisan test --compact

# Subir a Wasmer
$env:Path += ";$Home\.wasmer\bin"
wasmer deploy --non-interactive --bump
```

Si agregas una migración nueva, no hay que hacer nada extra: el job `migrate-and-seed` la ejecutará automáticamente después del despliegue.

---

## 12. Anexo: índice de capturas

| Imagen | Contenido |
| --- | --- |
| `imagenes/01-login.png` | Pantalla de login publicada con el nuevo tema |
| `imagenes/02-dashboard.png` | Resumen de la app en Wasmer |
| `imagenes/03-deployments.png` | Historial de despliegues (versión `v22` activa) |
| `imagenes/04-logs.png` | Logs con migraciones y seeders |
| `imagenes/05-database.png` | Base PostgreSQL vinculada |
| `imagenes/06-home.png` | Panel autenticado con el nuevo diseño |
| `imagenes/07-environment.png` | Variables de entorno de la aplicación |
| `imagenes/08-jobs.png` | Job `migrate-and-seed` habilitado |
