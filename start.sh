#!/usr/bin/env bash
# Starts the API and the storefront. Press Ctrl + C to stop both.
set -euo pipefail
cd "$(dirname "$0")"

(cd Backend/laravel && exec php artisan serve --port=8000) &
api=$!
trap 'kill "$api" 2>/dev/null || true' EXIT

echo 'Store: http://localhost:5173'
cd Frontend/vue-project && npm run dev
