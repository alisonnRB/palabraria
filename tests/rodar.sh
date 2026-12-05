#!/bin/sh
# Sobe uma cópia isolada (outras portas e volumes), roda os testes e apaga tudo.
set -eu
cd "$(dirname "$0")/.."

export DB_PASSWORD=somente-para-teste ADMIN_USER=admin ADMIN_PASSWORD='senha inicial de teste 7'
export SITE_ADDRESS=:80 BIND_ADDRESS=127.0.0.1 HTTP_PORT=18080 HTTPS_PORT=18443 COOKIE_SECURE=false
compose() { docker compose -p palabraria-teste "$@"; }

trap 'compose down -v >/dev/null 2>&1' EXIT
compose up -d --build --wait >/dev/null
PORTA=$HTTP_PORT python3 -I tests/smoke.py || { compose logs --tail 40 api web; exit 1; }
