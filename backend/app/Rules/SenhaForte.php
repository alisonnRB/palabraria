<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SenhaForte implements ValidationRule
{
    public const MINIMO = 10;
    public const MAXIMO = 128;

    private const OBVIAS = [
        '1234567890', '0123456789', '1111111111', 'qwertyuiop', 'password123',
        'senha12345', 'palabraria', 'palabraria123', 'abacaxi123', 'administrador',
    ];

    public function __construct(private readonly string $usuario = '') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || mb_strlen($value) < self::MINIMO) {
            $fail('A senha precisa ter pelo menos '.self::MINIMO.' caracteres.');

            return;
        }
        if (mb_strlen($value) > self::MAXIMO) {
            $fail('A senha pode ter no máximo '.self::MAXIMO.' caracteres.');

            return;
        }

        $minuscula = mb_strtolower($value);
        if (
            in_array($minuscula, self::OBVIAS, true)
            || count(array_unique(mb_str_split($minuscula))) < 4
            || (mb_strlen($this->usuario) >= 4 && str_contains($minuscula, mb_strtolower($this->usuario)))
        ) {
            $fail('Essa senha é fácil de adivinhar. Escolha outra (uma frase curta funciona bem).');
        }
    }
}
