<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\VerifyBotSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Points d'entrée signés du bot : groupe « api », sans session ni CSRF.
        then: function (): void {
            Route::middleware('api')->prefix('api/integrations')->name('integrations.')
                ->group(base_path('routes/integrations.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'noindex' => NoIndex::class,
            'bot.signature' => VerifyBotSignature::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pages d'erreur dans la charte du portail. En local, la page de
        // débogage de Laravel reste affichée pour les erreurs 500.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if (! in_array($status, [403, 404, 500, 503], true) || $request->expectsJson()) {
                return $response;
            }

            if ($status === 500 && app()->hasDebugModeEnabled()) {
                return $response;
            }

            $titles = [403 => 'Accès refusé', 404 => 'Page introuvable', 500 => 'Erreur du serveur', 503 => 'Maintenance en cours'];

            $shared = HandleInertiaRequests::portalProps();

            return Inertia::render('errors/error', [
                ...$shared,
                'name' => config('app.name'),
                'auth' => ['user' => $request->hasSession() ? $request->user() : null],
                'status' => $status,
                'seo' => ['title' => $titles[$status], 'description' => $shared['seo']['description']],
            ])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
