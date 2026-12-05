<?php

use App\Http\Controllers\ContaController;
use App\Http\Controllers\ModeracaoController;
use App\Http\Controllers\PalavraController;
use App\Http\Controllers\SessaoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Públicas
Route::get('sessao', [SessaoController::class, 'show']);
Route::post('sessao', [SessaoController::class, 'store']);
Route::delete('sessao', [SessaoController::class, 'destroy']);
Route::get('palavras', [PalavraController::class, 'index']);
Route::get('palavras/{id}', [PalavraController::class, 'show'])->whereNumber('id');

// Qualquer usuário com login
Route::middleware('auth')->group(function () {
    Route::post('conta/senha', [ContaController::class, 'atualizarSenha']);
    Route::get('palavras/existe', [PalavraController::class, 'existe']);
    Route::post('palavras', [PalavraController::class, 'store']);
    Route::get('usuarios/{usuario}', [UsuarioController::class, 'show'])->whereNumber('usuario');

    // Professores e bolsistas
    Route::middleware('can:moderar')->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index']);
        Route::post('usuarios', [UsuarioController::class, 'store']);
        Route::delete('usuarios/{usuario}', [UsuarioController::class, 'destroy'])->whereNumber('usuario');

        Route::prefix('moderacao/{fila}')
            ->whereIn('fila', ['publicadas', 'pendentes'])
            ->controller(ModeracaoController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::get('{id}', 'show')->whereNumber('id');
                Route::post('{id}', 'update')->whereNumber('id');
                Route::delete('{id}', 'destroy')->whereNumber('id');
            });
        Route::post('moderacao/pendentes/{id}/aprovar', [ModeracaoController::class, 'aprovar'])->whereNumber('id');
    });
});
