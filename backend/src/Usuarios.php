<?php

declare(strict_types=1);

namespace Palabraria;

use PDOException;

final class Usuarios
{
    /** Quanto menor o número, mais permissões. */
    private const NIVEL = ['admin' => 1, 'moderador' => 2, 'instituicao' => 3];

    public static function listar(): array
    {
        Auth::exigirModerador();

        return Database::query('SELECT id, user, tipo FROM usuarios ORDER BY user')->fetchAll();
    }

    public static function detalhar(int $id): array
    {
        $atual = Auth::exigir();
        if ($atual['id'] !== $id && !in_array($atual['tipo'], ['admin', 'moderador'], true)) {
            throw new HttpError(403, 'Você não tem permissão para isso.');
        }

        $usuario = self::buscar($id);
        $contribuicoes = static fn(string $tabela): array => Database::query(
            "SELECT id, palavra, traducao, descricao, imagem1 FROM $tabela WHERE cadastrante = ? ORDER BY palavra",
            [$id]
        )->fetchAll();

        return [
            'usuario' => $usuario,
            'aprovadas' => $contribuicoes('palavras'),
            'pendentes' => $contribuicoes('palavras_mod'),
        ];
    }

    public static function criar(array $dados): void
    {
        $atual = Auth::exigirModerador();

        $nome = Request::texto($dados, 'user', 'usuário', 60);
        if (!preg_match('/^[\p{L}\p{N}._@ -]{3,60}$/u', $nome)) {
            throw new HttpError(422, 'O usuário deve ter de 3 a 60 letras, números, espaços ou . _ - @');
        }

        $tipo = $dados['tipo'] ?? '';
        if (!is_string($tipo) || !isset(self::NIVEL[$tipo])) {
            throw new HttpError(422, 'Escolha o nível de permissão.');
        }
        if ($atual['tipo'] !== 'admin' && $tipo !== 'instituicao') {
            throw new HttpError(403, 'Moderadores só podem criar usuários do tipo instituição.');
        }

        $senha = Senha::validar($dados['senha'] ?? null, $nome);

        try {
            Database::query(
                'INSERT INTO usuarios (user, senha, tipo, cadastrante) VALUES (?, ?, ?, ?)',
                [$nome, Senha::hash($senha), $tipo, $atual['id']]
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new HttpError(409, 'Esse usuário já existe.');
            }
            throw $e;
        }
    }

    public static function excluir(int $id): void
    {
        $atual = Auth::exigirModerador();
        $alvo = self::buscar($id);

        if ((self::NIVEL[$atual['tipo']]) >= (self::NIVEL[$alvo['tipo']] ?? 3)) {
            throw new HttpError(403, 'Você só pode excluir usuários de nível abaixo do seu.');
        }

        // As sessões da conta são apagadas em cascata.
        Database::query('DELETE FROM usuarios WHERE id = ?', [$id]);
    }

    private static function buscar(int $id): array
    {
        $usuario = Database::query('SELECT id, user, tipo FROM usuarios WHERE id = ?', [$id])->fetch();
        if (!$usuario) {
            throw new HttpError(404, 'Usuário não encontrado.');
        }

        return $usuario;
    }
}
