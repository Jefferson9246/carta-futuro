<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Envio acima do post_max_size: o PHP descarta o corpo inteiro. Para o Inertia,
        // responde com uma mensagem que a interface mostra sem sair do formulário.
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = 'O envio passou do limite de tamanho. Tente com menos fotos, imagens menores ou um áudio mais curto.';

            return $request->header('X-Inertia')
                ? response()->json(['message' => $message], 413)
                : response($message, 413);
        });
    })->create();
