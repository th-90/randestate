<?php

use App\Http\Middleware\SetApiLocaleFromAcceptLanguage;
use App\Http\Middleware\SetSessionLocale;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Applies the admin language toggle's stored locale. Appended to the
        // web group so Livewire update requests (which bypass the Filament
        // panel middleware stack) re-render in the selected language too.
        $middleware->web(append: [SetSessionLocale::class]);

        // Set the API locale from Accept-Language before routing, so even an
        // unmatched-path 404 renders in the client's language. Prepended to
        // the global stack (not the api group) because group middleware never
        // runs for unmatched routes; the middleware itself is inert outside
        // /api so Filament's locale handling is untouched.
        $middleware->prepend(SetApiLocaleFromAcceptLanguage::class);

        $middleware->throttleApi('api');

        // Without this, every visitor behind a reverse proxy shares a single
        // rate-limit bucket and the lead limiters become site-wide. Defaults to
        // trusting nothing; set TRUSTED_PROXIES (comma-separated IPs/CIDRs, or
        // '*') when deploying behind a load balancer.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));

        $middleware->trustProxies(at: $trustedProxies ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // Keep Laravel's {message, errors} envelope: the four lead forms
            // depend on it to map messages onto fields.
            if ($e instanceof ValidationException) {
                return null;
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return response()->json(['message' => __('api.not_found')], 404);
            }

            if ($e instanceof ThrottleRequestsException) {
                return response()->json(
                    ['message' => __('api.rate_limited')],
                    429,
                    ['Retry-After' => $e->getHeaders()['Retry-After'] ?? 60],
                );
            }

            // API responses never expose internals, even with APP_DEBUG=true:
            // a debug 404 otherwise returns a full stack trace to the browser.
            report($e);

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return response()->json([
                'message' => $status < 500 ? $e->getMessage() : __('api.server_error'),
            ], $status);
        });
    })->create();
