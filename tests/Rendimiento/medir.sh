#!/usr/bin/env bash
# Measures as in production (debug off, config, routes and views cached) without touching this checkout's own caches.
# Usage: tests/Rendimiento/medir.sh [--solo=texto] [--json=ruta] [--explicar]
set -euo pipefail
cd "$(dirname "$0")/../.."
cache="$(mktemp -d)"
trap 'rm -rf "$cache"' EXIT
export APP_ENV=production APP_DEBUG=false DB_DATABASE=ciln_rendimiento DB_PORT="${DB_PORT:-5434}" DB_HOST=127.0.0.1
export CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=database MAIL_MAILER=array LOG_CHANNEL=stderr
export APP_CONFIG_CACHE="$cache/config.php" APP_ROUTES_CACHE="$cache/routes.php" APP_EVENTS_CACHE="$cache/events.php" VIEW_COMPILED_PATH="$cache/views"
mkdir -p "$cache/views" "$cache/opcache"
php artisan config:cache --quiet
php artisan route:cache --quiet
php artisan event:cache --quiet
php artisan view:cache --quiet
php -d memory_limit="${MEMORIA:-1G}" -d opcache.enable_cli=1 -d opcache.max_accelerated_files=20000 -d opcache.memory_consumption=256 tests/Rendimiento/medir.php "$@"
