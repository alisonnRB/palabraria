<?php

declare(strict_types=1);

namespace Palabraria;

final class Request
{
    /** Corpo JSON, ou campos de formulário quando a requisição traz arquivos. */
    public static function body(): array
    {
        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
            return $_POST;
        }

        $corpo = json_decode((string) file_get_contents('php://input', false, null, 0, 100_000), true);

        return is_array($corpo) ? $corpo : [];
    }

    public static function texto(array $dados, string $campo, string $rotulo, int $max, bool $obrigatorio = true): string
    {
        $valor = $dados[$campo] ?? '';
        if (!is_string($valor) || !mb_check_encoding($valor, 'UTF-8')) {
            throw new HttpError(422, "Campo inválido: $rotulo.");
        }

        $valor = trim($valor);
        if ($obrigatorio && $valor === '') {
            throw new HttpError(422, "Preencha o campo: $rotulo.");
        }
        if (mb_strlen($valor) > $max) {
            throw new HttpError(422, "O campo $rotulo aceita no máximo $max caracteres.");
        }

        return $valor;
    }

    /**
     * Proteção contra CSRF, somada ao cookie SameSite=Strict: o cabeçalho próprio não pode
     * ser enviado por outro site sem CORS (que não habilitamos) e a origem, quando enviada,
     * precisa ser a mesma do servidor.
     */
    public static function exigirMesmaOrigem(): void
    {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'palabraria') {
            throw new HttpError(403, 'Requisição recusada.');
        }

        $origem = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origem === '') {
            return;
        }

        $partes = parse_url($origem);
        $host = ($partes['host'] ?? '') . (isset($partes['port']) ? ':' . $partes['port'] : '');
        if (strcasecmp($host, $_SERVER['HTTP_HOST'] ?? '') !== 0) {
            throw new HttpError(403, 'Origem não permitida.');
        }
    }

    public static function https(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on' || getenv('COOKIE_SECURE') === 'true';
    }
}
