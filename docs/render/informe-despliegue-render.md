# Informe de despliegue: Panel Farmacia en Render + Neon

**Fecha:** 30 de noviembre de 2026  
**Proyecto:** Panel administrativo de farmacia (Laravel 13 / PHP 8.3)  
**Repositorio:** https://github.com/Japo-art-byte/farmacia-laravel  
**Rama:** `main`  
**URL pública:** https://farmacia-b1p5.onrender.com  
**Dashboard Render:** https://dashboard.render.com/web/srv-dc6gu7dg1s2s73ch7qsg  
**Proveedor de base de datos:** Neon PostgreSQL (plan gratuito, región AWS US West 2 / Oregón)

---

## 1. Resumen ejecutivo

La aplicación quedó alojada en un **Web Service de Render** usando **Docker** sobre el plan gratuito, región **Oregón**, conectado a una base de datos **PostgreSQL administrada por Neon también en Oregón**. Docker no define un país por sí mismo: la ubicación la decide el Web Service de Render. Como el servicio ya estaba en Oregón —la región disponible más cercana para el usuario en Perú— se mantuvo la URL pública y se trasladó la base de datos desde Ohio. El código fuente vive en un repositorio público de GitHub y los despliegues se ejecutan manualmente desde el dashboard de Render.

| Dato | Valor |
| --- | --- |
| Servicio Render | `farmacia` |
| Service ID | `srv-dc6gu7dg1s2s73ch7qsg` |
| Blueprint ID | `exs-dc6gt0c9v7es73ds366g` |
| Runtime | Docker (`php:8.3-apache`) |
| Región Render | Oregón |
| Plan | Free |
| Health check | `/up` |
| Commit en producción | `9e0704b` |
| Estado del último deploy | `Deploy succeeded` |
| Último deploy | 25.7 s, disparado por actualización de `DB_URL` |
| Proyecto Neon activo | `Farmacia Oregon` |
| Neon project ID | `square-star-06869671` |
| Región Neon | AWS US West 2 (Oregón) |
| Branch Neon | `production` (`br-ancient-silence-bfezw4uc`) |
| Proyecto Neon de origen | `Farmacia` (`blue-surf-55511637`, Ohio) |
| Base de datos | `neondb` |
| Rol | `neondb_owner` |
| Tablas verificadas | 25 |

**Resultado final:** panel operativo, con Render y Neon en la misma región, sin errores `500` por imágenes y con mensajes flash simples cuando falla el guardado. La migración conservó el estado vigente de la base de datos; los datos alterados durante el smoke original se habían restaurado previamente.

![Historial de despliegues en Render](imagenes/01-render-deploys.png)

---

## 2. Arquitectura de alojamiento

```mermaid
flowchart LR
    U[Usuario / navegador] -->|HTTPS| R[Render Web Service<br/>Docker + Apache + PHP 8.3<br/>Oregón]
    GH[GitHub repo<br/>Japo-art-byte/farmacia-laravel] -->|deploy manual| R
    R -->|DB_URL con host directo| N[(Neon PostgreSQL<br/>Oregón<br/>branch production)]
    R -->|data URI JPEG| N
    R -->|/up health check| U
```

La imagen Docker es la misma en cualquier región; la proximidad se logra al ejecutar el Web Service y la base de datos en Oregón.

### 2.1 Flujo de build en Render

El `Dockerfile` usa tres etapas:

1. **Frontend:** `node:22-alpine`, `npm ci` y `npm run build` para generar `public/build/manifest.json`.
2. **Backend:** `composer:2`, `composer install --no-dev --prefer-dist --optimize-autoloader`.
3. **Runtime:** `php:8.3-apache` con `pdo_pgsql`, `pgsql`, `gd`, `intl`, `zip`, `bcmath` y `opcache`; `DocumentRoot` apunta a `/var/www/html/public`.

El contenedor expone el puerto `10000` y `entrypoint.sh` ajusta Apache a `PORT`/`10000` antes de iniciar `apache2-foreground`.

![Servicio en el dashboard de Render](imagenes/02-render-servicio.png)

---

## 3. Herramientas utilizadas

| Herramienta | Uso principal | Evidencia |
| --- | --- | --- |
| Git + GitHub | Control de versiones, historial y origen del deploy | `05`, `06` |
| Render | Hosting del Web Service, variables, logs y despliegues | `01`, `02`, `03`, `04` |
| Neon | PostgreSQL administrado, branch `production`, tablas, roles | `07`, `08`, `09`, `10` |
| Docker | Imagen reproducible de la aplicación | `Dockerfile` |
| Apache + PHP 8.3 | Servidor web y runtime de Laravel | `Dockerfile` |
| Composer 2 | Dependencias PHP | `composer.json`, `composer.lock` |
| Node 22 / npm / Vite | Compilación de assets Blade | `Dockerfile` |
| `psql`, `pg_dump`, `pg_restore` | Migración y verificación de datos hacia Neon Oregón | Procedimiento interno |
| `curl.exe` | Smoke tests HTTP contra producción | Sección 8 |
| PHPUnit 12.5 | Suite de pruebas | 169 pruebas verdes |
| Laravel Pint 1.32 | Formato de código PHP | Sin diferencias |
| Laravel Boost / OpenCode | Automatización, inspección y capturas | Este informe |
| Wasmer CLI | Respaldos; no se publicó de nuevo allí | Informe previo |

### Versiones confirmadas

| Componente | Versión |
| --- | --- |
| PHP local | 8.3.28 |
| Laravel Framework | 13.39.0 |
| spatie/laravel-permission | 8.3.2 |
| PHPUnit | 12.5.42 |
| Laravel Pint | 1.32.1 |
| Laravel Boost | 2.10.4 |
| Laravel Pail | 1.2.7 |
| Laravel Tinker | 3.0.2 |
| Laravel UI | 4.6.3 |
| Node local | v24.20.0 |
| npm local | 11.19.0 |

---

## 4. Preparación local antes de publicar

Desde `C:\wamp64\www\farmacia`:

```powershell
npm install
npm run build
php artisan test --compact
vendor/bin/pint --format agent
php artisan route:list --except-vendor
```

Verificación final antes del push:

```text
php artisan test --compact
  Tests:   169 passed
  Assertions: 850

vendor/bin/pint --format agent
  passed
```

También se revisaron las rutas de imagen y las rutas administrativas con `php artisan route:list --except-vendor`.

---

## 5. Repositorio GitHub y commits

Se creó el repositorio público:

```text
https://github.com/Japo-art-byte/farmacia-laravel.git
```

Commits relevantes en `main`:

| Commit | Descripción |
| --- | --- |
| `7ccf6b9` | Prepara la aplicación Laravel para Render |
| `4e92211` | Quita `preDeployCommand` (no soportado en plan gratuito) |
| `78c9a56` | Confía headers proxy para generar redirects HTTPS correctos |
| `9e0704b` | Manejo de fallos de imagen con flash `error` simple |

El push se confirmó con:

```powershell
git ls-remote origin refs/heads/main
```

![Repositorio en GitHub](imagenes/05-github-repositorio.png)

![Historial de commits](imagenes/06-github-commits.png)

---

## 6. Configuración de Render

### 6.1 Blueprint `render.yaml`

```yaml
services:
  - type: web
    name: farmacia
    runtime: docker
    plan: free
    dockerfilePath: ./Dockerfile
    healthCheckPath: /up
    envVars:
      - key: APP_NAME
        value: Farmacia
      - key: APP_ENV
        value: production
      - key: APP_DEBUG
        value: "false"
      - key: APP_KEY
        sync: false
      - key: APP_URL
        sync: false
      - key: LOG_CHANNEL
        value: stderr
      - key: SESSION_DRIVER
        value: cookie
      - key: SESSION_SECURE_COOKIE
        value: "true"
      - key: CACHE_STORE
        value: array
      - key: DB_CONNECTION
        value: pgsql
      # Usar el host directo de Neon: el pooler rompe DB::transaction (SQLSTATE 25P02).
      - key: DB_URL
        sync: false
      - key: DB_SSLMODE
        value: require
      - key: FILESYSTEM_DISK
        value: local
```

Puntos importantes:

- `APP_KEY`, `APP_URL` y `DB_URL` se cargan en el dashboard de Render (`sync: false`), nunca en el repositorio.
- `LOG_CHANNEL=stderr` envía los logs de Laravel al visor de logs de Render.
- `SESSION_SECURE_COOKIE=true` es correcto porque toda la app sirve por HTTPS.
- `DB_CONNECTION=pgsql` y `DB_SSLMODE=require` son obligatorios para Neon.
- No se usa `DATABASE_URL`; `config/database.php` lee `DB_URL`.
- No hay `preDeployCommand`: el plan gratuito de Render responde `pre-deploy command is not supported for free tier services`.

### 6.2 Variables sensibles

Solo se muestran las claves; los valores quedan en el dashboard:

| Variable | Tipo | Observación |
| --- | --- | --- |
| `APP_KEY` | Secreto | Mismo valor usado en el despliegue anterior de Wasmer |
| `APP_URL` | Configuración | `https://farmacia-b1p5.onrender.com` |
| `DB_URL` | Secreto | Cadena del proyecto `Farmacia Oregon` con **host directo**, sin `-pooler` |

La captura siguiente tiene los valores de las variables deliberadamente ocultos:

![Variables de entorno de Render con valores ocultos](imagenes/04-render-variables.png)

### 6.3 Proxy y HTTPS

En `bootstrap/app.php` se añadió:

```php
$middleware->trustProxies(at: '*');
```

Sin esto, los `redirect()->back()` y las rutas generadas podían salir con `http://` aunque la petición entrara por HTTPS.

### 6.4 Despliegue

Render conecta el repositorio por su URL pública. Auto-Deploy no quedó habilitado, por lo que el flujo usado fue:

1. Confirmar que `main` apunta a `9e0704b`.
2. En Render → **Deploys** → **Manual Deploy**.
3. Esperar a `Deploy succeeded`.
4. Revisar logs y ejecutar smoke tests.
5. Tras el cambio de región de Neon, guardar la nueva `DB_URL`; Render ejecutó un deploy por actualización de entorno que terminó en 25.7 s.

![Logs de la aplicación en Render](imagenes/03-render-logs.png)

> En el plan gratuito, Render suspende la instancia tras ~15 minutos de inactividad. La primera petición puede tardar ~50 segundos en responder.

---

## 7. Base de datos Neon

### 7.1 Recursos creados

| Dato | Valor |
| --- | --- |
| Proyecto activo | `Farmacia Oregon` |
| Project ID | `square-star-06869671` |
| Región | AWS US West 2 (Oregón) |
| Plan | Free |
| Branch principal | `production` |
| Branch ID | `br-ancient-silence-bfezw4uc` |
| Base de datos | `neondb` |
| Rol propietario | `neondb_owner` |
| Tablas en `public` | 25 |

Render no permite cambiar la región de un servicio existente y Docker no tiene una región propia: la ubicación la define el Web Service. Por eso se mantuvo el servicio en Oregón y se creó un proyecto Neon en `aws-us-west-2`, en lugar de recrear la app en otra región y cambiar la URL pública. El proyecto anterior `Farmacia` (`blue-surf-55511637`, Ohio) se conservó como origen de la migración; `DB_URL` ya apunta al proyecto nuevo.

![Vista general del proyecto en Neon](imagenes/07-neon-proyecto.png)

![Tablas del esquema `public`](imagenes/08-neon-tablas.png)

![Base de datos `neondb`](imagenes/09-neon-bases.png)

![Roles de Neon](imagenes/10-neon-roles.png)

### 7.2 Migración a Oregón

El estado actual se copió desde el proyecto `Farmacia` (Ohio) al proyecto `Farmacia Oregon` (Oregón) con un volcado personalizado de PostgreSQL. La contraseña del rol se restableció desde la consola de Neon y el valor resultante quedó únicamente en `DB_URL` de Render.

```powershell
pg_dump --format=custom --no-owner --no-privileges --file=farmacia-neon-oregon.dump $DB_URL_ORIGEN
pg_restore --dbname=$DB_URL_DESTINO --format=custom --clean --if-exists --no-owner --no-privileges --exit-on-error farmacia-neon-oregon.dump
```

Después de restaurar se verificaron los recuentos clave en el proyecto nuevo:

| Tabla | Registros |
| --- | --- |
| `ajustes` | 1 |
| `users` | 9 |
| `productos` | 12 |
| `roles` | 5 |
| `permissions` | 47 |
| `migrations` | 25 |

También se compararon valores concretos entre origen y destino: el logo vigente tiene 24,951 caracteres de `data URI`, el avatar del empleado 1 tiene 390,227 caracteres y el producto 9 conserva la ruta `assets/images/productos/DER-001.jpg`. La migración copió el estado vigente; no revirtió cambios posteriores al smoke original.

### 7.3 Host directo vs. pooler (se mantiene tras el cambio de región)

Se detectó que el hostname *pooler* de Neon provocaba este error dentro de transacciones con `pdo_pgsql`:

```text
SQLSTATE[25P02]: In failed sql transaction:
current transaction is aborted, commands ignored until end of transaction block
```

La causa se aisló con una reproducción local:

- Con el host pooler: `beginTransaction()` + primer `SELECT` funciona, pero el siguiente query falla con `25P02`.
- Con el host directo (mismo nombre sin `-pooler`): la transacción termina correctamente.

**Corrección:** `DB_URL` en Render usa el host directo de Neon. Al copiar la cadena del proyecto nuevo desde la consola, se normalizó el hostname para quitar `-pooler` antes de guardarla. El valor completo no se incluye en este informe.

---

## 8. Verificación funcional en producción

### 8.1 Smoke HTTP

Se ejecutó contra `https://farmacia-b1p5.onrender.com` con una sesión autenticada:

| Petición | Resultado |
| --- | --- |
| `GET /up` | `200` |
| `GET /` sin sesión | `302` → `/login` |
| `GET /login` sin sesión | `200` |
| `GET /no-existe` | `404` |
| `GET /admin/ajustes` | `200` |
| `GET /admin/empleados` | `200` |
| `GET /admin/productos` | `200` |
| `GET /admin/denominaciones` | `200` |
| `GET /admin/roles` | `200` |
| `GET /admin/usuarios` | `200` |
| `GET /admin/ajustes/logo` | `200`, `image/jpeg` |
| `GET /admin/productos/9/imagen` | `302` → asset público |

Después del cambio de región se repitieron tres mediciones de `/up` con la instancia ya activa:

| Prueba | Tiempo total | TTFB |
| --- | --- | --- |
| `/up` #1 | 0.295 s | 0.295 s |
| `/up` #2 | 0.291 s | 0.291 s |
| `/up` #3 | 0.290 s | 0.279 s |

Estos tiempos describen la app caliente; el plan gratuito de Render sigue suspendiendo la instancia tras ~15 minutos de inactividad y la primera petición puede tardar ~50 segundos.

![Pantalla de login publicada](imagenes/11-app-login.png)

![Endpoint de salud `/up`](imagenes/12-app-salud.png)

![Imagen pública de producto](imagenes/13-app-imagen-producto.png)

### 8.2 Pruebas de escritura con imagen y estado migrado

Las pruebas de escritura se ejecutaron con el commit `9e0704b`, antes del cambio de región:

| Acción | Resultado |
| --- | --- |
| `PUT /admin/empleados/1` con avatar JPEG | `302`, avatar guardado como `data:image/jpeg;base64,…` |
| `PUT /admin/productos/9` con imagen JPEG | `302`, imagen guardada como `data URI` |
| Revisión de logs | Sin `production.ERROR` recientes |

Los datos alterados por ese smoke se restauraron en su momento. Después de migrar a Oregón se validó el estado vigente en el proyecto nuevo: logo de 24,951 caracteres de `data URI` (18,695 bytes JPEG servidos por `/admin/ajustes/logo`), avatar del empleado 1 de 390,227 caracteres y producto 9 con `assets/images/productos/DER-001.jpg`. La migración no revirtió cambios posteriores realizados en producción.

---

## 9. Manejo de imágenes y errores

### 9.1 Almacenamiento

Las imágenes se guardan como **data URI** dentro de PostgreSQL:

- No dependen de `public/storage`.
- Se convierten a JPEG optimizado (máximo 1200 px, calidad 82) cuando GD está disponible.
- Si la conversión falla, se conserva el contenido original leído del archivo.
- Los endpoints `imagen()`, `avatar()` y `logo()` redirigen a assets antiguos o sirven la data URI desde la base.
- Si consultar la base falla, se sirve un placeholder SVG en lugar de un `500`.

### 9.2 Fallo al guardar

Se centralizó el comportamiento en `app/Http/Controllers/Controller.php`:

```php
public const CODIGO_ERROR_IMAGEN = 9001;

protected static function imagenDataUri(UploadedFile $archivo, string $etiqueta): string
{
    $contenido = $archivo->getContent();

    if ($contenido === '') {
        throw new RuntimeException("No se pudo guardar {$etiqueta}.", self::CODIGO_ERROR_IMAGEN);
    }

    $contenido = self::optimizarJpeg($contenido) ?: $contenido;

    return 'data:image/jpeg;base64,'.base64_encode($contenido);
}

protected static function falloAlGuardarImagen(Throwable $e, string $etiqueta): never
{
    throw new RuntimeException("No se pudo guardar {$etiqueta}.", self::CODIGO_ERROR_IMAGEN, $e);
}
```

Y en `bootstrap/app.php`:

```php
$exceptions->render(function (RuntimeException $e, Request $request) {
    if ($e->getCode() !== Controller::CODIGO_ERROR_IMAGEN) {
        return false;
    }

    return redirect()->back()->withInput()->with('error', $e->getMessage());
});
```

Resultado para el usuario: notificación simple con mensajes como:

```text
No se pudo guardar la imagen del producto.
No se pudo guardar el avatar del empleado.
No se pudo guardar el logo.
```

Sin stacktrace, sin página `500` y sin exponer detalles de la base de datos.

### 9.3 Controladores alcanzados

| Controlador | Cambio |
| --- | --- |
| `ProductosController` | `store()` y `update()` capturan fallos de imagen/guardado |
| `EmpleadoController` | `store()` y `update()` son transaccionales y capturan fallos de avatar |
| `AjusteController` | `store()` captura fallos de logo |
| `InspeccionTecnicaController` | `store()`, `update()` y `destroy()` son transaccionales y capturan fallos de regeneración |

### 9.4 Pruebas nuevas

Se añadieron cuatro pruebas feature:

- Fallo al guardar avatar de empleado conserva el avatar anterior.
- Fallo al guardar imagen de producto no crea el registro.
- Fallo al guardar logo conserva el logo anterior.
- Fallo al regenerar imagen desde inspección técnica revierte la transacción.

Suite completa: **169 pruebas, 850 aserciones, todas verdes**.

---

## 10. Incidentes resueltos

| # | Incidente | Causa | Solución |
| --- | --- | --- | --- |
| 1 | Render rechazaba el `preDeployCommand` | No soportado en plan gratuito | Se eliminó del blueprint |
| 2 | Redirects salían con `http://` | Proxy de Render no era confiado | `trustProxies(at: '*')` |
| 3 | `500` al editar empleados/productos | Host pooler de Neon abortaba transacciones (`25P02`) | `DB_URL` cambiado al host directo |
| 4 | Fallos de imagen mostraban `500` | Excepciones sin render callback | Flash `error` centralizado |
| 5 | Logo cambiado durante smoke | Prueba real de subida | Restaurado desde respaldo local |
| 6 | Koyeb descartado | Exigía tarjeta y plan desde `$29/mes` | Se mantuvo Render free |
| 7 | Render Postgres descartado | Expira a los 30 días en plan free | Se usó Neon free |
| 8 | Neon en Ohio, lejos del Web Service | Distancia entre la app y la base de datos | Proyecto `Farmacia Oregon` creado en `aws-us-west-2`, migrado con `pg_dump`/`pg_restore` y `DB_URL` actualizado |
| 9 | No se podía mover Render de región | Render no permite cambiar la región de un servicio existente | Se mantuvo Oregón, ya era la opción más cercana; la URL pública no cambió |

---

## 11. Seguridad y buenas prácticas

- `APP_DEBUG=false` en producción.
- `APP_KEY`, `DB_URL` y contraseñas solo existen en los dashboards de Render/Neon.
- La nueva cadena de conexión se copió y normalizó sin mostrar secretos en el chat ni en las capturas.
- Las capturas de variables de entorno tienen los valores ocultos.
- Registro público desactivado.
- Permisos Spatie aplicados mediante middleware.
- Cambios de rol propios y de `Super Admin` restringidos.
- Imágenes almacenadas en base de datos; no se depende de enlaces simbólicos ni de `public/storage`.
- Wasmer permanece operativo como respaldo, pero no se volvió a publicar allí.
- No se hicieron commits ni pushes sin aprobación; el último push fue autorizado explícitamente.

---

## 12. Cómo publicar futuras modificaciones

```powershell
cd C:\wamp64\www\farmacia

# Si cambias CSS/JS/Blade con @vite:
npm run build

# Verificación local
php artisan test --compact
vendor/bin/pint --format agent

# Tras aprobación
git add .
git commit -m "Descripción del cambio"
git push origin main
```

Luego, en Render:

1. Entrar a **Deploys**.
2. **Manual Deploy**.
3. Esperar `Deploy succeeded`.
4. Revisar logs.
5. Repetir smoke tests.

Si hay una migración nueva:

- Render no ejecuta migraciones automáticamente en este plan.
- Usar **Shell** de Render y ejecutar:

```bash
php artisan migrate --force
```

> No volver a usar el hostname `-pooler` de Neon en `DB_URL`.

---

## 13. Anexo: índice de capturas

| Imagen | Contenido |
| --- | --- |
| `imagenes/01-render-deploys.png` | Último deploy por actualización de `DB_URL`: `Deploy succeeded` en 25.7 s, commit `9e0704b` |
| `imagenes/02-render-servicio.png` | Resumen del Web Service en Render |
| `imagenes/03-render-logs.png` | Logs de la aplicación |
| `imagenes/04-render-variables.png` | Variables de entorno con valores ocultos |
| `imagenes/05-github-repositorio.png` | Repositorio público en GitHub |
| `imagenes/06-github-commits.png` | Historial de commits en `main` |
| `imagenes/07-neon-proyecto.png` | Proyecto `Farmacia Oregon` y branch `production` en AWS US West 2 |
| `imagenes/08-neon-tablas.png` | 25 tablas del esquema `public` en el proyecto migrado |
| `imagenes/09-neon-bases.png` | Base de datos `neondb` en el proyecto migrado |
| `imagenes/10-neon-roles.png` | Rol `neondb_owner` en el proyecto migrado |
| `imagenes/11-app-login.png` | Pantalla de acceso publicada |
| `imagenes/12-app-salud.png` | Respuesta del health check `/up` |
| `imagenes/13-app-imagen-producto.png` | Asset público de producto servido desde Render |
