#!/bin/sh
# Sobe uma cópia isolada (outras portas e volumes), roda os testes e apaga tudo.
set -eu
cd "$(dirname "$0")/.."

export DB_PASSWORD=somente-para-teste ADMIN_USER=admin ADMIN_PASSWORD='senha inicial de teste 7'
export APP_KEY='base64:c29tZW50ZS1wYXJhLXRlc3RlLTMyLWJ5dGVzLWFxdWk=' EXEMPLOS_SENHA='exemplo somente teste 3'
export SITE_ADDRESS=:80 BIND_ADDRESS=127.0.0.1 HTTP_PORT=18080 HTTPS_PORT=18443 COOKIE_SECURE=false
compose() { docker compose -p palabraria-teste "$@"; }

trap 'compose down -v >/dev/null 2>&1' EXIT
compose up -d --build --wait >/dev/null
falhou() { compose logs --tail 40 api web; exit 1; }

PORTA=$HTTP_PORT python3 -I tests/smoke.py || falhou

# Duas vezes: o seeder precisa poder ser repetido sem duplicar nada.
echo "Dados de exemplo"
compose exec -T api php artisan db:seed --class=ExemplosSeeder --force >/dev/null || falhou
compose exec -T api php artisan db:seed --class=ExemplosSeeder --force >/dev/null || falhou
PORTA=$HTTP_PORT python3 -I tests/exemplos.py com || falhou
compose exec -T api php artisan exemplos:remover >/dev/null || falhou
PORTA=$HTTP_PORT python3 -I tests/exemplos.py sem || falhou
