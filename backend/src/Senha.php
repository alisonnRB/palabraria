<?php

declare(strict_types=1);

namespace Palabraria;

final class Senha
{
    public const MINIMO = 10;
    public const MAXIMO = 128;

    private const OBVIAS = [
        '1234567890', '0123456789', '1111111111', 'qwertyuiop', 'password123',
        'senha12345', 'palabraria', 'palabraria123', 'abacaxi123', 'administrador',
    ];

    public static function validar(mixed $senha, string $usuario): string
    {
        if (!is_string($senha) || mb_strlen($senha) < self::MINIMO) {
            throw new HttpError(422, 'A senha precisa ter pelo menos ' . self::MINIMO . ' caracteres.');
        }
        if (mb_strlen($senha) > self::MAXIMO) {
            throw new HttpError(422, 'A senha pode ter no máximo ' . self::MAXIMO . ' caracteres.');
        }

        $minuscula = mb_strtolower($senha);
        if (
            in_array($minuscula, self::OBVIAS, true)
            || count(array_unique(mb_str_split($minuscula))) < 4
            || (mb_strlen($usuario) >= 4 && str_contains($minuscula, mb_strtolower($usuario)))
        ) {
            throw new HttpError(422, 'Essa senha é fácil de adivinhar. Escolha outra (uma frase curta funciona bem).');
        }

        return $senha;
    }

    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_ARGON2ID);
    }

    public static function precisaRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID);
    }
}
