<?php

namespace App\Policies;

use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class UsuarioPolicy
{
    public function create(Usuario $atual, string $tipo): Response
    {
        return $atual->tipo === Usuario::ADMIN || ($atual->modera() && $tipo === Usuario::INSTITUICAO)
            ? Response::allow()
            : Response::deny('Moderadores só podem criar usuários do tipo instituição.');
    }

    public function delete(Usuario $atual, Usuario $alvo): Response
    {
        return $atual->modera() && $atual->nivel() < $alvo->nivel()
            ? Response::allow()
            : Response::deny('Você só pode excluir usuários de nível abaixo do seu.');
    }
}
