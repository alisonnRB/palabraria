<?php

namespace App\Http\Middleware;

use App\Services\Autenticacao;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Mesmo em uso contínuo, a sessão termina depois do tempo máximo. */
class LimitarDuracaoDaSessao
{
    public function __construct(private readonly Autenticacao $autenticacao) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && time() - (int) $request->session()->get('entrou_em') > config('session.duracao_maxima')) {
            $this->autenticacao->sair($request);
        }

        return $next($request);
    }
}
