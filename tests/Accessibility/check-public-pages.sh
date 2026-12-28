#!/usr/bin/env bash
# Serves the application with an empty database and checks its public pages.
# Expects the environment of the CI step "Check accessibility of the public pages".
set -euo pipefail

APP_KEY=$(php artisan key:generate --show --no-ansi)
export APP_KEY
touch "$DB_DATABASE"
php artisan migrate --force --seed --quiet
php artisan serve --host=127.0.0.1 --port=8000 --no-reload > /dev/null 2>&1 &
server=$!
trap 'kill "$server"' EXIT
curl --silent --fail --output /dev/null --retry 30 --retry-delay 1 --retry-connrefused http://127.0.0.1:8000/up

node tests/Accessibility/check.mjs http://127.0.0.1:8000 \
    / /impressum /datenschutz /tos /barrierefreiheit /license /changelog /api-docs /game /blog /en/blog \
    /standard/login /standard/register /standard/password-reset/request
