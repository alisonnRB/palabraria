#!/bin/sh
set -e

# O Render informa a porta pela variável PORT (padrão 10000).
sed -i "s/__PORT__/${PORT:-10000}/" /etc/nginx/http.d/default.conf

# O Render gera APP_KEY como 32 bytes em base64, sem o prefixo que o Laravel espera.
case "$APP_KEY" in
    base64:*) ;;
    ?*) export APP_KEY="base64:$APP_KEY" ;;
esac

mkdir -p /tmp/storage/framework/views /var/uploads
chown -R www-data:www-data /tmp/storage /var/uploads

# -p mantém as variáveis de ambiente (banco, APP_KEY...) ao trocar de usuário.
as_www() { su -p -s /bin/sh www-data -c "$*"; }

as_www "php artisan migrate --force"
as_www "php artisan db:seed --class=AdminInicialSeeder --force"

# O disco desta hospedagem é apagado a cada reinício. Com EXEMPLOS_NA_INICIALIZACAO=true,
# as contas e palavras de exemplo (com imagens) são recriadas sempre que o servidor sobe.
if [ "$EXEMPLOS_NA_INICIALIZACAO" = "true" ]; then
    as_www "php artisan db:seed --class=ExemplosSeeder --force"
fi

php-fpm --daemonize
exec nginx -g 'daemon off;'
