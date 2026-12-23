<?php

use App\Core\Http\ApiExceptionRenderer;
use App\Modules\Identity\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Con una password temporanea si possono usare solo le rotte per cambiarla.
        $middleware->appendToGroup('api', EnsurePasswordChanged::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Formato di errore uniforme per tutte le risposte delle API (ADR 0015).
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
