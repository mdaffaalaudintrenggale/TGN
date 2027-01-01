<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureMember;
use App\Http\Middleware\PurgePendingUploads;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'member' => EnsureMember::class,
        ]);

        $middleware->web(append: [PurgePendingUploads::class, SecurityHeaders::class]);

        $middleware->validateCsrfTokens(except: [
            'pembayaran/webhook/midtrans',
        ]);

        // Vercel terminates TLS at its edge and forwards X-Forwarded-* headers
        // to the container, so trust them for HTTPS detection and client IPs.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            $retryAfter = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));
            $message = 'Terlalu banyak percobaan. Silakan coba lagi dalam '.$retryAfter.' detik.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 429, $exception->getHeaders());
            }

            return response()->view('errors.429', [
                'retryAfter' => $retryAfter,
            ], 429, $exception->getHeaders());
        });
    })->create();
