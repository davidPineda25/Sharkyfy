#!/usr/bin/env bash
# Prepares Sharkyfy on macOS or Linux. Run it once.
set -euo pipefail
cd "$(dirname "$0")"

(
  cd Backend/laravel
  composer install --no-interaction
  if [ ! -f .env ]; then cp .env.example .env && php artisan key:generate; fi
  touch database/database.sqlite
  php artisan migrate --seed --force
  [ -e public/storage ] || php artisan storage:link
)
(cd Frontend/vue-project && npm ci)

echo 'Ready. Start the store with: ./start.sh'
