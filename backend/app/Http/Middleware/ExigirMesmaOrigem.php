<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proteção contra CSRF, somada ao cookie SameSite=Strict: o cabeçalho próprio não pode
 * ser enviado por outro site sem CORS (que não habilitamos) e a origem, quando enviada,
 * precisa ser a mesma do servidor.
 */
class ExigirMesmaOrigem
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            abort_unless($request->header('X-Requested-With') === 'palabraria', 403, 'Requisição recusada.');

            if ($origem = $request->header('Origin')) {
                $partes = parse_url($origem) ?: [];
                $host = ($partes['host'] ?? '').(isset($partes['port']) ? ':'.$partes['port'] : '');
                abort_unless(strcasecmp($host, (string) $request->header('Host')) === 0, 403, 'Origem não permitida.');
            }
        }

        return $next($request);
    }
}
