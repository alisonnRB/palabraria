#!/bin/sh
# Cria o .env com senhas aleatórias. Num .env existente, só acrescenta o que estiver faltando.
set -eu
cd "$(dirname "$0")"

gerar() { LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 24; }
chave() { printf 'base64:%s' "$(head -c 32 /dev/urandom | base64)"; }

umask 077
if [ ! -e .env ]; then
    cp .env.example .env
    echo "Arquivo .env criado. O usuário e a senha do administrador estão nele (ADMIN_USER e ADMIN_PASSWORD)."
fi

preencher() {
    if grep -q "^$1=." .env; then return; fi
    grep -v "^$1=" .env > .env.novo || true
    printf '%s=%s\n' "$1" "$2" >> .env.novo
    mv .env.novo .env
    echo "$1 gerado no .env."
}

preencher APP_KEY "$(chave)"
preencher DB_PASSWORD "$(gerar)"
preencher ADMIN_PASSWORD "$(gerar)"
preencher EXEMPLOS_SENHA "$(gerar)"
chmod 600 .env
