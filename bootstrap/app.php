<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel 13 replacement for Kernel.php $middlewareAliases (Lecture 06 uses Laravel 11 Kernel).
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // SOAP clients (SoapUI, PHP SoapClient) cannot send a CSRF token -> exclude the SOAP endpoint.
        // (Laravel 13 replacement for the $except array of VerifyCsrfToken in Laravel 11.)
        $middleware->validateCsrfTokens(except: ['soap']);

        // ngrok (public https:// address for demos) forwards requests from this computer and tells
        // Laravel the original scheme/host in X-Forwarded-* headers. Trust those headers only when they
        // come from localhost, so links/assets are generated as https:// and outsiders cannot fake them.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Run SetLocale on every web request (after the session has started).
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
