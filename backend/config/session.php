<?php

return [
    'driver' => 'database',
    'table' => 'sessions',
    'lifetime' => 120,          // minutos sem uso
    'expire_on_close' => true,
    'duracao_maxima' => 12 * 3600, // segundos desde o login
    'encrypt' => false,
    'cookie' => 'sessao',       // vira __Host-sessao em HTTPS (ver ConfigurarCookie)
    'path' => '/',
    'domain' => null,
    'secure' => (bool) env('COOKIE_SECURE', false),
    'http_only' => true,
    'same_site' => 'strict',
];
