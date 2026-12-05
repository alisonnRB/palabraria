<?php

declare(strict_types=1);

namespace Palabraria;

/** Erro cuja mensagem pode ser mostrada a quem fez a requisição. */
final class HttpError extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message, public readonly array $headers = [])
    {
        parent::__construct($message);
    }
}
