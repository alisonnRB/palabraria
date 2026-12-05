<?php

// Roda a cada início do container: cria as tabelas e, se não houver usuário algum, o admin inicial.

declare(strict_types=1);

use Palabraria\Database;
use Palabraria\Senha;

require __DIR__ . '/../src/bootstrap.php';

$sql = (string) file_get_contents(__DIR__ . '/../database/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);

foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
    Database::pdo()->exec($comando);
}

if ((int) Database::query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0) {
    $nome = getenv('ADMIN_USER') ?: 'admin';

    try {
        $senha = Senha::validar((string) getenv('ADMIN_PASSWORD'), $nome);
    } catch (\Throwable $e) {
        fwrite(STDERR, "ADMIN_PASSWORD inválida: {$e->getMessage()}\n");
        exit(1);
    }

    Database::query(
        "INSERT INTO usuarios (user, senha, tipo, cadastrante) VALUES (?, ?, 'admin', 0)",
        [$nome, Senha::hash($senha)]
    );
    echo "Usuário administrador \"$nome\" criado.\n";
}
