#!/bin/sh
set -e

PORT="${PORT:-10000}"

sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s|<VirtualHost \*:80>|<VirtualHost \*:${PORT}>|" /etc/apache2/sites-enabled/000-default.conf

# Aplicar migraciones pendientes en Neon al arrancar.
# Es idempotente (omite las ya aplicadas) y reintenta por si Neon aún no responde.
intentos=0
until php artisan migrate --force; do
    intentos=$((intentos + 1))
    if [ "$intentos" -ge 5 ]; then
        echo "ERROR: no se pudieron aplicar las migraciones tras ${intentos} intentos." >&2
        exit 1
    fi
    echo "Reintentando migraciones en 5s (${intentos}/5)..." >&2
    sleep 5
done

# Sincronizar matriz de roles/permisos (idempotente). Útil en Render free sin Shell.
php artisan db:seed --class=PermissionSeeder --force

exec apache2-foreground
