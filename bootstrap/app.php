<?php

use App\Actions\Seo\BuildSeoMetadata;
use App\Http\Middleware\EnsureNoindexHeader;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware(['web', 'auth'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);
        $middleware->redirectUsersTo('/admin');
        $middleware->append(EnsureNoindexHeader::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?Response {
            if (! in_array($response->statusCode(), [403, 404, 419, 500], true)) {
                return null;
            }

            $request = $response->request;

            if ($request->expectsJson()) {
                return null;
            }

            // Admin, settings, and API routes keep their native error handling.
            if ($request->is('admin', 'admin/*', 'settings', 'settings/*', 'api', 'api/*')) {
                return null;
            }

            $rendered = $response->render('errors/error', [
                'status' => $response->statusCode(),
                'seo' => app(BuildSeoMetadata::class)->forError($response->statusCode()),
            ])->toResponse($request);

            $rendered->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $rendered;
        });
    })->create();
