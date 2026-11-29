<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        $middleware->statefulApi();
        
        // Exclude Google OAuth callback from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'api/auth/google/callback',
            'api/auth/google',
            'api/auth/google/mobile',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
