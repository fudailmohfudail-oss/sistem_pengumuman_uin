<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Global middleware agar respons 404/error/healthcheck (/up) juga menerima security headers
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Set session cookie Secure otomatis saat diakses lewat HTTPS / Cloudflare Tunnel (sebelum StartSession)
        // serta nonaktifkan cookie XSRF-TOKEN (non-HttpOnly) karena seluruh form memakai @csrf hidden input
        $middleware->web(
            prepend: [
                \App\Http\Middleware\ConfigureSecureSessionCookie::class,
            ],
            replace: [
                \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class => \App\Http\Middleware\VerifyCsrfToken::class,
            ],
        );

        $trustedProxies = env('TRUSTED_PROXIES');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = trim($trustedProxies) === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->alias([
            'admin.auth'  => \App\Http\Middleware\AdminAuthenticate::class,
            'super.admin' => \App\Http\Middleware\SuperAdminOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
