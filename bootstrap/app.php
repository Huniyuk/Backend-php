<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai proxy (ngrok) agar Laravel mendeteksi request HTTPS dengan benar.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'otp.verified' => \App\Http\Middleware\EnsureOtpVerified::class,
            'active.kost' => \App\Http\Middleware\EnsureUserHasActiveKost::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApiRequest = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApiRequest);

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak terautentikasi. Silakan login terlebih dahulu.',
                ], 401);
            }
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Anda tidak memiliki hak akses untuk tindakan ini.',
                ], 403);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data yang dikirim tidak valid.',
                    'errors'  => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                $message = $e instanceof ModelNotFoundException
                    ? 'Data tidak ditemukan.'
                    : ($e->getMessage() ?: 'Endpoint atau data tidak ditemukan.');

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 404);
            }
        });

        $exceptions->render(function (ConflictHttpException $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Terjadi konflik pada aturan bisnis.',
                ], 409);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Permintaan gagal diproses.',
                ], $e->getStatusCode());
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) use ($isApiRequest) {
            if ($isApiRequest($request)) {
                Log::error('Unhandled API exception', [
                    'exception' => get_class($e),
                    'message'   => $e->getMessage(),
                    'url'       => $request->fullUrl(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => config('app.debug')
                        ? ($e->getMessage() ?: 'Terjadi kesalahan pada server.')
                        : 'Terjadi kesalahan internal pada server.',
                ], 500);
            }
        });
    })->create();
