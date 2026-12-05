<?php

use App\Http\Middleware\ConfigurarCookie;
use App\Http\Middleware\ExigirMesmaOrigem;
use App\Http\Middleware\LimitarDuracaoDaSessao;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php')
    ->withMiddleware(function (Middleware $middleware): void {
        // Sem CORS: a interface é servida pela mesma origem.
        // Texto vazio continua vazio, como as colunas do banco esperam.
        $middleware->remove([HandleCors::class, ConvertEmptyStringsToNull::class]);
        $middleware->trimStrings(except: ['senha', 'atual', 'nova']);
        $middleware->redirectGuestsTo(fn () => null);

        // Atrás de proxies (Caddy local, ou Vercel + balanceador na hospedagem): IP, host e
        // HTTPS reais do visitante vêm nos cabeçalhos X-Forwarded-*.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        // A ordem importa: recusa origem estranha antes de abrir a sessão.
        $middleware->group('api', [
            ExigirMesmaOrigem::class,
            ConfigurarCookie::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            LimitarDuracaoDaSessao::class,
            SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn () => true);

        // Todo erro sai no formato {"erro": "..."}, sem detalhes internos.
        $exceptions->render(function (Throwable $e) {
            [$status, $mensagem, $cabecalhos] = match (true) {
                $e instanceof ValidationException => [422, $e->validator->errors()->first(), []],
                $e instanceof AuthenticationException => [401, 'Faça login para continuar.', []],
                $e instanceof PostTooLargeException => [413, 'Os arquivos enviados são grandes demais.', []],
                $e instanceof HttpExceptionInterface => [
                    $e->getStatusCode(),
                    match (true) {
                        $e->getStatusCode() === 404 => 'Não encontrado.',
                        $e->getStatusCode() === 405 => 'Método não permitido.',
                        $e->getMessage() === 'This action is unauthorized.' => 'Você não tem permissão para isso.',
                        default => $e->getMessage(),
                    },
                    $e->getHeaders(),
                ],
                default => [500, 'Erro interno. Tente novamente.', []],
            };

            return response()->json(['erro' => $mensagem], $status, $cabecalhos, JSON_UNESCAPED_UNICODE);
        });
    })->create();
