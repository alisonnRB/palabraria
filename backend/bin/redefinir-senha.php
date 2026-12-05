<?php

// Uso: docker compose exec api php bin/redefinir-senha.php <usuario>
// Gera uma senha nova, mostra uma única vez e encerra as sessões da conta.

declare(strict_types=1);

use Palabraria\Database;
use Palabraria\Senha;

require __DIR__ . '/../src/bootstrap.php';

$nome = $argv[1] ?? '';
$id = Database::query('SELECT id FROM usuarios WHERE user = ?', [$nome])->fetchColumn();

if ($id === false) {
    fwrite(STDERR, "Uso: php bin/redefinir-senha.php <usuario existente>\n");
    exit(1);
}

$senha = rtrim(strtr(base64_encode(random_bytes(15)), '+/', '-_'), '=');
Database::query('UPDATE usuarios SET senha = ? WHERE id = ?', [Senha::hash($senha), (int) $id]);
Database::query('DELETE FROM sessoes WHERE usuario_id = ?', [(int) $id]);
Database::query('DELETE FROM tentativas_login');

echo "Nova senha de \"$nome\": $senha\n";
