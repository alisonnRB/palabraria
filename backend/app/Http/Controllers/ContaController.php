<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrocarSenhaRequest;
use App\Services\Autenticacao;
use Illuminate\Validation\ValidationException;

class ContaController extends Controller
{
    public function atualizarSenha(TrocarSenhaRequest $request, Autenticacao $autenticacao): array
    {
        if (! $autenticacao->conferirSenhaAtual($request->user(), $request->validated('atual'))) {
            throw ValidationException::withMessages(['atual' => 'A senha atual não confere.']);
        }

        $autenticacao->trocarSenha($request, $request->user(), $request->validated('nova'));

        return $this->ok();
    }
}
