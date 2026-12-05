<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Autenticacao
{
    private const JANELA = 15 * 60;

    /** Erros permitidos na janela, por escopo. */
    private const LIMITE_USUARIO_IP = 5;
    private const LIMITE_USUARIO = 30;
    private const LIMITE_IP = 50;

    private const CREDENCIAIS = 'Usuário ou senha incorretos.';

    public function entrar(Request $request, string $nome, string $senha): Usuario
    {
        $conta = Usuario::where('user', $nome)->first();

        // O banco ignora acentos e maiúsculas, então o limite é contado pela conta encontrada.
        $alvo = $conta ? 'id:'.$conta->id : mb_strtolower($nome);
        $ip = $request->ip();
        $chaves = [
            'usuario_ip' => hash('sha256', "ui|$alvo|$ip"),
            'usuario' => hash('sha256', "u|$alvo"),
            'ip' => hash('sha256', "i|$ip"),
        ];
        $this->contarTentativa($chaves['usuario_ip'], self::LIMITE_USUARIO_IP);
        $this->contarTentativa($chaves['usuario'], self::LIMITE_USUARIO);
        $this->contarTentativa($chaves['ip'], self::LIMITE_IP);

        // Mesmo sem a conta existir fazemos uma verificação, para o tempo de resposta não denunciar isso.
        $confere = $this->conferir($senha, $conta?->senha ?? $this->hashFalso());

        if (! $conta || ! $confere) {
            Log::warning('login recusado', ['usuario' => $nome, 'ip' => $ip]);
            abort(401, self::CREDENCIAIS);
        }

        RateLimiter::clear($chaves['usuario_ip']);
        RateLimiter::decrement($chaves['usuario'], self::JANELA);
        RateLimiter::decrement($chaves['ip'], self::JANELA);

        if (Hash::needsRehash($conta->senha)) {
            $conta->update(['senha' => Hash::make($senha)]);
        }

        Auth::login($conta); // troca o identificador da sessão
        $request->session()->put('entrou_em', time());

        return $conta;
    }

    public function sair(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
    }

    public function conferirSenhaAtual(Usuario $usuario, string $atual): bool
    {
        $chave = hash('sha256', 'troca|'.$usuario->id);
        $this->contarTentativa($chave, self::LIMITE_USUARIO_IP);

        $confere = $this->conferir($atual, $usuario->senha);
        if ($confere) {
            RateLimiter::clear($chave);
        }

        return $confere;
    }

    /** Grava a senha nova, derruba os outros acessos e renova a sessão atual. */
    public function trocarSenha(Request $request, Usuario $usuario, string $nova): void
    {
        $usuario->update(['senha' => Hash::make($nova)]);
        $usuario->sessoes()->delete();
        $request->session()->regenerate(true);
        $request->session()->put('entrou_em', time());
    }

    private function conferir(string $senha, string $hash): bool
    {
        if (Hash::check($senha, $hash)) {
            return true;
        }

        // O sistema antigo removia marcações HTML da senha antes de gerar o hash.
        return str_starts_with($hash, '$2y$')
            && strip_tags($senha) !== $senha
            && Hash::check(strip_tags($senha), $hash);
    }

    /**
     * Conta antes de conferir a senha. A trava evita que requisições simultâneas percam
     * contagens e furem o limite.
     */
    private function contarTentativa(string $chave, int $limite): void
    {
        $total = Cache::lock("trava:$chave", 5)->block(3, fn () => RateLimiter::hit($chave, self::JANELA));

        if ($total > $limite) {
            abort(429, 'Muitas tentativas. Aguarde alguns minutos e tente de novo.', [
                'Retry-After' => (string) RateLimiter::availableIn($chave),
            ]);
        }
    }

    private function hashFalso(): string
    {
        return Cache::rememberForever('hash-falso', fn () => Hash::make(Str::random(40)));
    }
}
