<?php

use App\Exceptions\Handler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Force JSON for every exception, regardless of Accept header.
        $exceptions->shouldRenderJsonWhen(fn(Request $request, \Throwable $e) => true);

        // Delegate formatting to our Handler so every error uses the same JSON envelope.
        $exceptions->render(function (\Throwable $e,Request $request) {
            return app(Handler::class)->render($request, $e);
        });
    })
    ->create();
