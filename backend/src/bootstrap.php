<?php

declare(strict_types=1);

spl_autoload_register(static function (string $classe): void {
    if (str_starts_with($classe, 'Palabraria\\')) {
        require __DIR__ . '/' . substr($classe, strlen('Palabraria\\')) . '.php';
    }
});
