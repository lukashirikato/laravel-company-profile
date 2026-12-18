<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale')
            ?? $request->cookie('locale')
            ?? config('translations.default_locale');

        $supported = config('translations.supported_locales', ['id', 'en']);

        if (! in_array($locale, $supported, true)) {
            $locale = config('translations.default_locale');
        }

        app()->setLocale($locale);
        session(['locale' => $locale]);

        return $next($request);
    }
}