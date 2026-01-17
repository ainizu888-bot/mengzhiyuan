#!/usr/bin/env bash
set -euo pipefail

backend_dir="${1:-backend}"

if [[ ! -d "$backend_dir" ]]; then
  echo "backend dir not found: $backend_dir" >&2
  exit 1
fi

if [[ ! -f "$backend_dir/.env" ]]; then
  echo "$backend_dir/.env not found" >&2
  exit 1
fi

command -v php >/dev/null 2>&1 || { echo "php not found" >&2; exit 1; }
command -v composer >/dev/null 2>&1 || { echo "composer not found" >&2; exit 1; }

pushd "$backend_dir" >/dev/null

composer install --no-dev --optimize-autoloader

php artisan migrate --force --no-interaction
php artisan storage:link --no-interaction || true
php artisan config:cache
php artisan route:cache || true

popd >/dev/null

echo "Backend deploy steps done"

