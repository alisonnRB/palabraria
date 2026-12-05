<?php

declare(strict_types=1);

use Palabraria\Auth;
use Palabraria\HttpError;
use Palabraria\Palavras;
use Palabraria\Request;
use Palabraria\Usuarios;

require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function rotear(string $metodo, string $caminho): mixed
{
    $fila = '(publicadas|pendentes)';
    $rotas = [
        ['GET', 'sessao', fn() => ['usuario' => Auth::usuario()]],
        ['POST', 'sessao', function () {
            $dados = Request::body();
            return ['usuario' => Auth::entrar($dados['user'] ?? null, $dados['senha'] ?? null)];
        }],
        ['DELETE', 'sessao', fn() => Auth::sair()],
        ['POST', 'conta/senha', function () {
            $dados = Request::body();
            Auth::trocarSenha($dados['atual'] ?? null, $dados['nova'] ?? null);
        }],

        ['GET', 'usuarios', fn() => Usuarios::listar()],
        ['POST', 'usuarios', fn() => Usuarios::criar(Request::body())],
        ['GET', 'usuarios/(\d{1,9})', fn($id) => Usuarios::detalhar((int) $id)],
        ['DELETE', 'usuarios/(\d{1,9})', fn($id) => Usuarios::excluir((int) $id)],

        ['GET', 'palavras', fn() => Palavras::buscar('publicadas')],
        ['GET', 'palavras/existe', fn() => Palavras::existe()],
        ['GET', 'palavras/(\d{1,9})', fn($id) => Palavras::detalhar('publicadas', (int) $id)],
        ['POST', 'palavras', fn() => Palavras::criar(Request::body())],

        ['GET', "moderacao/$fila", function ($f) {
            Auth::exigirModerador();
            return Palavras::buscar($f);
        }],
        ['GET', "moderacao/$fila/(\d{1,9})", function ($f, $id) {
            Auth::exigirModerador();
            return Palavras::detalhar($f, (int) $id);
        }],
        ['POST', "moderacao/$fila/(\d{1,9})", function ($f, $id) {
            Auth::exigirModerador();
            Palavras::atualizar($f, (int) $id, Request::body());
        }],
        ['POST', 'moderacao/pendentes/(\d{1,9})/aprovar', function ($id) {
            Auth::exigirModerador();
            return Palavras::aprovar((int) $id);
        }],
        ['DELETE', "moderacao/$fila/(\d{1,9})", function ($f, $id) {
            Auth::exigirModerador();
            Palavras::excluir($f, (int) $id);
        }],
    ];

    foreach ($rotas as [$verbo, $padrao, $acao]) {
        if ($verbo === $metodo && preg_match("#^/api/$padrao$#", $caminho, $partes)) {
            return $acao(...array_slice($partes, 1));
        }
    }

    throw new HttpError(404, 'Rota não encontrada.');
}

try {
    $metodo = $_SERVER['REQUEST_METHOD'];
    if ($metodo !== 'GET') {
        Request::exigirMesmaOrigem();
    }

    $resultado = rotear($metodo, (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    echo json_encode($resultado ?? ['ok' => true], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (HttpError $e) {
    http_response_code($e->status);
    foreach ($e->headers as $nome => $valor) {
        header("$nome: $valor");
    }
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // Detalhes internos vão só para o log.
    error_log((string) $e);
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno. Tente novamente.'], JSON_UNESCAPED_UNICODE);
}
