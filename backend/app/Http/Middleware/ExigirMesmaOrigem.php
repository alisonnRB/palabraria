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
                abort_unless($this->hostPermitido($host, $request), 403, 'Origem não permitida.');
            }
        }

        return $next($request);
    }

    /**
     * O host da origem precisa ser o que o navegador acessou: o cabeçalho Host ou, atrás de
     * um proxy confiável (ex.: o Vercel encaminhando /api para a hospedagem da API), o
     * X-Forwarded-Host. ORIGENS_PERMITIDAS libera hosts extras, separados por vírgula.
     */
    private function hostPermitido(string $host, Request $request): bool
    {
        $permitidos = [
            (string) $request->header('Host'),
            $request->getHttpHost(),
            ...array_map('trim', explode(',', (string) env('ORIGENS_PERMITIDAS', ''))),
        ];

        foreach ($permitidos as $permitido) {
            if ($permitido !== '' && strcasecmp($host, $permitido) === 0) {
                return true;
            }
        }

        return false;
    }
}
