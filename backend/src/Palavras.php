<?php

declare(strict_types=1);

namespace Palabraria;

final class Palavras
{
    private const PAGINA = 12;

    /** Nomes de tabela só saem desta lista, nunca direto da requisição. */
    private const FILAS = ['publicadas' => 'palavras', 'pendentes' => 'palavras_mod'];

    /** coluna => [rótulo, tamanho máximo, obrigatório] */
    private const CAMPOS = [
        'palavra' => ['palavra em espanhol', 200, true],
        'traducao' => ['palavra em português', 200, true],
        'descricao' => ['descrição', 5000, true],
        'classificacao1' => ['campo semântico', 200, false],
        'classificacao2' => ['segundo campo semântico', 200, false],
        'transcricao' => ['transcrição fonética', 200, false],
        'expressao1' => ['expressão 1', 2000, false],
        'expressao2' => ['expressão 2', 2000, false],
        'expressao3' => ['expressão 3', 2000, false],
        'expressao4' => ['expressão 4', 2000, false],
    ];

    private const COLUNAS_IMAGEM = ['imagem1', 'imagem2', 'imagem3', 'imagem4', 'imagem5', 'imagem6'];

    public static function buscar(string $fila): array
    {
        $tabela = self::tabela($fila);
        $termo = is_string($_GET['busca'] ?? null) ? mb_substr(trim($_GET['busca']), 0, 100) : '';
        $like = '%' . addcslashes($termo, '%_\\') . '%';
        $inicio = max(0, (int) ($_GET['inicio'] ?? 0));

        $linhas = Database::query(
            "SELECT id, palavra, traducao, descricao, imagem1 FROM $tabela
             WHERE palavra LIKE ? OR descricao LIKE ? OR traducao LIKE ?
             ORDER BY palavra, id LIMIT ? OFFSET ?",
            [$like, $like, $like, self::PAGINA + 1, $inicio]
        )->fetchAll();

        return [
            'itens' => array_slice($linhas, 0, self::PAGINA),
            'temMais' => count($linhas) > self::PAGINA,
        ];
    }

    public static function detalhar(string $fila, int $id): array
    {
        $tabela = self::tabela($fila);
        $colunas = implode(', ', ['id', ...array_keys(self::CAMPOS), ...self::COLUNAS_IMAGEM]);
        $palavra = Database::query("SELECT $colunas FROM $tabela WHERE id = ?", [$id])->fetch();

        if (!$palavra) {
            throw new HttpError(404, 'Palavra não encontrada.');
        }

        return $palavra;
    }

    public static function existe(): array
    {
        Auth::exigir();
        $palavra = Request::texto($_GET, 'palavra', 'palavra', 200);

        $total = (int) Database::query(
            'SELECT (SELECT COUNT(*) FROM palavras WHERE palavra = ?) + (SELECT COUNT(*) FROM palavras_mod WHERE palavra = ?)',
            [$palavra, $palavra]
        )->fetchColumn();

        return ['existe' => $total > 0];
    }

    public static function criar(array $dados): array
    {
        $usuario = Auth::exigir();
        // Contribuições de alunos (instituição) passam pela moderação.
        $fila = in_array($usuario['tipo'], ['admin', 'moderador'], true) ? 'publicadas' : 'pendentes';
        $tabela = self::tabela($fila);

        $valores = [];
        foreach (self::CAMPOS as $coluna => [$rotulo, $max, $obrigatorio]) {
            $valores[$coluna] = Request::texto($dados, $coluna, $rotulo, $max, $obrigatorio);
        }
        $valores['cadastrante'] = $usuario['id'];

        $imagens = Imagens::salvarEnviadas();
        $valores += $imagens;

        try {
            $colunas = implode(', ', array_keys($valores));
            $marcas = implode(', ', array_fill(0, count($valores), '?'));
            Database::query("INSERT INTO $tabela ($colunas) VALUES ($marcas)", array_values($valores));
        } catch (\Throwable $e) {
            Imagens::apagar($imagens);
            throw $e;
        }

        return ['id' => (int) Database::pdo()->lastInsertId(), 'fila' => $fila];
    }

    /** Altera só os campos enviados. */
    public static function atualizar(string $fila, int $id, array $dados): void
    {
        $tabela = self::tabela($fila);
        $atual = self::detalhar($fila, $id);

        $valores = [];
        foreach (self::CAMPOS as $coluna => [$rotulo, $max, $obrigatorio]) {
            if (array_key_exists($coluna, $dados)) {
                $valores[$coluna] = Request::texto($dados, $coluna, $rotulo, $max, $obrigatorio);
            }
        }

        $imagens = Imagens::salvarEnviadas();
        $valores += $imagens;
        if (!$valores) {
            return;
        }

        try {
            $atribuicoes = implode(', ', array_map(static fn($coluna) => "$coluna = ?", array_keys($valores)));
            Database::query("UPDATE $tabela SET $atribuicoes WHERE id = ?", [...array_values($valores), $id]);
        } catch (\Throwable $e) {
            Imagens::apagar($imagens);
            throw $e;
        }

        Imagens::apagar(array_intersect_key($atual, $imagens));
    }

    public static function aprovar(int $id): array
    {
        $colunas = implode(', ', [...array_keys(self::CAMPOS), ...self::COLUNAS_IMAGEM, 'cadastrante']);
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $existe = Database::query('SELECT id FROM palavras_mod WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$existe) {
                throw new HttpError(404, 'Palavra não encontrada.');
            }

            Database::query("INSERT INTO palavras ($colunas) SELECT $colunas FROM palavras_mod WHERE id = ?", [$id]);
            $novo = (int) $pdo->lastInsertId();
            Database::query('DELETE FROM palavras_mod WHERE id = ?', [$id]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return ['id' => $novo];
    }

    public static function excluir(string $fila, int $id): void
    {
        $tabela = self::tabela($fila);
        $palavra = self::detalhar($fila, $id);

        Database::query("DELETE FROM $tabela WHERE id = ?", [$id]);
        Imagens::apagar(array_intersect_key($palavra, array_flip(self::COLUNAS_IMAGEM)));
    }

    private static function tabela(string $fila): string
    {
        return self::FILAS[$fila] ?? throw new HttpError(404, 'Fila desconhecida.');
    }
}
