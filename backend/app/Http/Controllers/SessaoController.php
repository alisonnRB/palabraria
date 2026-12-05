<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\Autenticacao;
use Illuminate\Http\Request;

class SessaoController extends Controller
{
    public function __construct(private readonly Autenticacao $autenticacao) {}

    public function show(Request $request): array
    {
        return ['usuario' => $request->user() ? new UsuarioResource($request->user()) : null];
    }

    public function store(LoginRequest $request): array
    {
        $usuario = $this->autenticacao->entrar($request, $request->validated('user'), $request->validated('senha'));

        return ['usuario' => new UsuarioResource($usuario)];
    }

    public function destroy(Request $request): array
    {
        $this->autenticacao->sair($request);

        return $this->ok();
    }
}
