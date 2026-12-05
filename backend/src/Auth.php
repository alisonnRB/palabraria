<?php

declare(strict_types=1);

namespace Palabraria;

final class Auth
{
    private const INATIVIDADE = 2 * 3600;
    private const DURACAO_MAXIMA = 12 * 3600;
    private const JANELA = 15 * 60;

    /** Quantidade de erros permitidos na janela, por escopo. */
    private const LIMITE_USUARIO_IP = 5;
    private const LIMITE_USUARIO = 30;
    private const LIMITE_IP = 50;

    private const CREDENCIAIS = 'Usuário ou senha incorretos.';

    public static function entrar(mixed $usuario, mixed $senha): array
    {
        if (!is_string($usuario) || !is_string($senha) || $usuario === '' || $senha === '') {
            throw new HttpError(422, 'Preencha usuário e senha.');
        }
        if (strlen($usuario) > 200 || strlen($senha) > 512) {
            throw new HttpError(401, self::CREDENCIAIS);
        }

        $nome = mb_strtolower(trim($usuario));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $conta = Database::query(
            'SELECT id, user, senha, tipo FROM usuarios WHERE user = ?',
            [trim($usuario)]
        )->fetch();

        // O banco ignora acentos e maiúsculas, então o limite é contado pela conta encontrada.
        $alvo = $conta ? 'id:' . $conta['id'] : $nome;
        $chaves = [
            [hash('sha256', "ui|$alvo|$ip"), self::LIMITE_USUARIO_IP],
            [hash('sha256', "u|$alvo"), self::LIMITE_USUARIO],
            [hash('sha256', "i|$ip"), self::LIMITE_IP],
        ];
        $tentativas = self::registrarTentativa($chaves);

        // Mesmo sem a conta existir fazemos uma verificação, para o tempo de resposta não denunciar isso.
        $hash = $conta ? $conta['senha'] : self::hashFalso();
        $confere = password_verify($senha, $hash);
        // O sistema antigo removia marcações HTML da senha antes de gerar o hash.
        $legado = !$confere && str_starts_with($hash, '$2y$') && strip_tags($senha) !== $senha
            && password_verify(strip_tags($senha), $hash);

        if (!$conta || !($confere || $legado)) {
            error_log(sprintf('login recusado para "%s" de %s', addcslashes($nome, "\0..\37\""), $ip));
            throw new HttpError(401, self::CREDENCIAIS);
        }

        // Acertou: apaga os erros deste par usuário+IP e retira só esta tentativa dos outros contadores.
        Database::query('DELETE FROM tentativas_login WHERE chave = ?', [$chaves[0][0]]);
        Database::query('DELETE FROM tentativas_login WHERE id IN (?, ?)', [$tentativas[1], $tentativas[2]]);

        if (Senha::precisaRehash($conta['senha'])) {
            Database::query(
                'UPDATE usuarios SET senha = ? WHERE id = ?',
                [Senha::hash($senha), (int) $conta['id']]
            );
        }

        self::encerrarSessao();
        self::criarSessao((int) $conta['id']);

        return ['id' => (int) $conta['id'], 'user' => $conta['user'], 'tipo' => $conta['tipo']];
    }

    /** Usuário da sessão atual, sempre relido do banco (permissões e exclusões valem na hora). */
    public static function usuario(): ?array
    {
        $token = self::tokenDoCookie();
        if ($token === null) {
            return null;
        }

        $hash = hash('sha256', $token);
        $agora = time();
        $linha = Database::query(
            'SELECT u.id, u.user, u.tipo, s.ultimo_uso FROM sessoes s
             JOIN usuarios u ON u.id = s.usuario_id
             WHERE s.token_hash = ? AND s.expira_em > ? AND s.ultimo_uso > ?',
            [$hash, $agora, $agora - self::INATIVIDADE]
        )->fetch();

        if (!$linha) {
            return null;
        }

        if ($agora - (int) $linha['ultimo_uso'] > 60) {
            Database::query('UPDATE sessoes SET ultimo_uso = ? WHERE token_hash = ?', [$agora, $hash]);
        }

        return ['id' => (int) $linha['id'], 'user' => $linha['user'], 'tipo' => $linha['tipo']];
    }

    public static function exigir(string ...$tipos): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            throw new HttpError(401, 'Faça login para continuar.');
        }
        if ($tipos && !in_array($usuario['tipo'], $tipos, true)) {
            throw new HttpError(403, 'Você não tem permissão para isso.');
        }

        return $usuario;
    }

    public static function exigirModerador(): array
    {
        return self::exigir('admin', 'moderador');
    }

    public static function trocarSenha(mixed $atual, mixed $nova): void
    {
        $usuario = self::exigir();
        $chaves = [[hash('sha256', 'troca|' . $usuario['id']), self::LIMITE_USUARIO_IP]];
        self::registrarTentativa($chaves);

        $hash = Database::query('SELECT senha FROM usuarios WHERE id = ?', [$usuario['id']])->fetchColumn();
        if (!is_string($atual) || !password_verify($atual, (string) $hash)) {
            throw new HttpError(422, 'A senha atual não confere.');
        }

        $nova = Senha::validar($nova, $usuario['user']);
        if ($nova === $atual) {
            throw new HttpError(422, 'A nova senha precisa ser diferente da atual.');
        }

        Database::query('UPDATE usuarios SET senha = ? WHERE id = ?', [Senha::hash($nova), $usuario['id']]);
        Database::query('DELETE FROM tentativas_login WHERE chave = ?', [$chaves[0][0]]);

        // Derruba todas as sessões (inclusive em outros aparelhos) e abre uma nova só para este.
        Database::query('DELETE FROM sessoes WHERE usuario_id = ?', [$usuario['id']]);
        self::criarSessao($usuario['id']);
    }

    public static function sair(): void
    {
        self::encerrarSessao();
        self::enviarCookie('', time() - 3600);
    }

    private static function criarSessao(int $usuarioId): void
    {
        $token = bin2hex(random_bytes(32));
        $agora = time();

        Database::query(
            'DELETE FROM sessoes WHERE expira_em <= ? OR ultimo_uso <= ?',
            [$agora, $agora - self::INATIVIDADE]
        );
        Database::query(
            'INSERT INTO sessoes (token_hash, usuario_id, ultimo_uso, expira_em) VALUES (?, ?, ?, ?)',
            [hash('sha256', $token), $usuarioId, $agora, $agora + self::DURACAO_MAXIMA]
        );
        self::enviarCookie($token, 0);
    }

    private static function encerrarSessao(): void
    {
        $token = self::tokenDoCookie();
        if ($token !== null) {
            Database::query('DELETE FROM sessoes WHERE token_hash = ?', [hash('sha256', $token)]);
        }
    }

    private static function nomeDoCookie(): string
    {
        // O prefixo __Host- só é aceito pelo navegador em cookies Secure.
        return Request::https() ? '__Host-sessao' : 'sessao';
    }

    private static function tokenDoCookie(): ?string
    {
        $token = $_COOKIE[self::nomeDoCookie()] ?? null;

        return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) ? $token : null;
    }

    private static function enviarCookie(string $valor, int $expira): void
    {
        setcookie(self::nomeDoCookie(), $valor, [
            'expires' => $expira,
            'path' => '/',
            'secure' => Request::https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    /**
     * Confere os limites e grava a tentativa antes de verificar a senha. A trava no banco
     * impede que requisições simultâneas passem juntas pela contagem. Devolve os ids gravados.
     */
    private static function registrarTentativa(array $chaves): array
    {
        if ((int) Database::query("SELECT GET_LOCK('palabraria_tentativas', 5)")->fetchColumn() !== 1) {
            throw new HttpError(503, 'Servidor ocupado. Tente novamente.');
        }

        try {
            $agora = time();
            $desde = $agora - self::JANELA;
            Database::query('DELETE FROM tentativas_login WHERE quando <= ?', [$desde]);

            foreach ($chaves as [$chave, $limite]) {
                $total = (int) Database::query(
                    'SELECT COUNT(*) FROM tentativas_login WHERE chave = ? AND quando > ?',
                    [$chave, $desde]
                )->fetchColumn();

                if ($total >= $limite) {
                    throw new HttpError(
                        429,
                        'Muitas tentativas. Aguarde alguns minutos e tente de novo.',
                        ['Retry-After' => (string) self::JANELA]
                    );
                }
            }

            $ids = [];
            foreach ($chaves as [$chave]) {
                Database::query('INSERT INTO tentativas_login (chave, quando) VALUES (?, ?)', [$chave, $agora]);
                $ids[] = (int) Database::pdo()->lastInsertId();
            }

            return $ids;
        } finally {
            Database::query("SELECT RELEASE_LOCK('palabraria_tentativas')");
        }
    }

    private static function hashFalso(): string
    {
        // Hash argon2id de um valor aleatório descartado, com os parâmetros padrão do PHP.
        $arquivo = sys_get_temp_dir() . '/hash-falso';
        $hash = @file_get_contents($arquivo);
        if (!$hash) {
            $hash = Senha::hash(bin2hex(random_bytes(32)));
            @file_put_contents($arquivo, $hash);
        }

        return $hash;
    }
}
