<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language toggle's stored locale (set by GET /admin/locale/{locale})
 * to every request. Registered twice on purpose: in the web group (covers
 * Livewire update requests, which never touch panel middleware) and at the
 * end of the Filament panel middleware stack (covers panel page loads).
 * Idempotent, so running both on the same request is harmless.
 */
class SetSessionLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale(session()->get('locale', config('app.locale')));

        return $next($request);
    }
}
