<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Em HTTPS o cookie passa a ser Secure e com o prefixo __Host-. */
class ConfigurarCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isSecure() || config('session.secure')) {
            config(['session.secure' => true, 'session.cookie' => '__Host-sessao']);
        }

        $resposta = $next($request);
        $resposta->headers->set('Cache-Control', 'no-store');

        return $resposta;
    }
}
