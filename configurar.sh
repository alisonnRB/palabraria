#!/bin/sh
# Cria o .env com senhas aleatórias. Não sobrescreve um .env existente.
set -eu
cd "$(dirname "$0")"

if [ -e .env ]; then
    echo ".env já existe; nada foi alterado."
    exit 0
fi

gerar() { LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 24; }

umask 077
sed -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(gerar)/" \
    -e "s/^ADMIN_PASSWORD=.*/ADMIN_PASSWORD=$(gerar)/" .env.example > .env

echo "Arquivo .env criado. O usuário e a senha do administrador estão nele (ADMIN_USER e ADMIN_PASSWORD)."
