<?php

declare(strict_types=1);

namespace Palabraria;

use PDO;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        return self::$pdo ??= new PDO(
            sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                getenv('DB_HOST') ?: 'db',
                getenv('DB_NAME') ?: 'palabraria'
            ),
            getenv('DB_USER') ?: 'palabraria',
            (string) getenv('DB_PASSWORD'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    /** Executa uma consulta sempre com parâmetros ligados. */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $chave => $valor) {
            $stmt->bindValue(
                is_int($chave) ? $chave + 1 : $chave,
                $valor,
                match (true) {
                    is_int($valor) => PDO::PARAM_INT,
                    $valor === null => PDO::PARAM_NULL,
                    default => PDO::PARAM_STR,
                }
            );
        }
        $stmt->execute();

        return $stmt;
    }
}
