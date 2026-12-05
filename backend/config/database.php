<?php

// As demais opções da conexão (DB_HOST, DB_USERNAME...) vêm dos padrões do Laravel.
// DB_CONNECTION=mysql serve para bancos compatíveis com MySQL (ex.: TiDB Cloud); com TLS,
// aponte MYSQL_ATTR_SSL_CA para o arquivo de certificados (ex.: /etc/ssl/certs/ca-certificates.crt).
return [
    'default' => env('DB_CONNECTION', 'mariadb'),
];
