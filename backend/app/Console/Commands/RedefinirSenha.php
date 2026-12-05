<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RedefinirSenha extends Command
{
    protected $signature = 'usuario:redefinir-senha {usuario}';

    protected $description = 'Gera uma senha nova, mostra uma única vez e encerra as sessões da conta';

    public function handle(): int
    {
        $usuario = Usuario::where('user', $this->argument('usuario'))->first();
        if (! $usuario) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $senha = Str::password(20, symbols: false);
        $usuario->update(['senha' => Hash::make($senha)]);
        $usuario->sessoes()->delete();
        Cache::flush(); // zera os bloqueios por tentativas

        $this->line("Nova senha de \"{$usuario->user}\": $senha");

        return self::SUCCESS;
    }
}
