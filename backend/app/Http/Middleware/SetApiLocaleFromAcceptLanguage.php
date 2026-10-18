<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Localise the public API from the request's Accept-Language header.
 *
 * Prepended to the global stack (see bootstrap/app.php) so the locale is set
 * before routing, FormRequest validation, and exception rendering — including
 * for unmatched paths where routing itself throws the 404.
 */
class SetApiLocaleFromAcceptLanguage
{
    /**
     * Locales the public API can render.
     *
     * @var list<string>
     */
    private const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        // Inert outside the API so the Filament panel keeps its own locale handling.
        if ($request->is('api/*', 'api')) {
            App::setLocale($this->resolveLocale($request));
        }

        return $next($request);
    }

    /**
     * The first supported language in the header, region subtags collapsed to
     * the primary tag, in client-preference order. Anything unsupported (an
     * absent header, a lone `fr`, …) falls back to the configured locale.
     *
     * Request::getPreferredLanguage() cannot be used here: for an unsupported
     * or missing header it silently returns the first entry of the locales
     * list instead of honouring the configured default.
     */
    private function resolveLocale(Request $request): string
    {
        foreach ($request->getLanguages() as $tag) {
            $primary = explode('_', $tag, 2)[0];

            if (in_array($primary, self::SUPPORTED, true)) {
                return $primary;
            }
        }

        return (string) config('app.locale');
    }
}
