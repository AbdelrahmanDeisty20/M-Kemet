<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            $locale = $request->header('Accept-Language')
                ?? $request->header('lang')
                ?? $request->get('lang')
                ?? config('app.locale', 'ar');
        } else {
            $locale = ($request->hasSession() ? $request->session()->get('locale') : null)
                ?? $request->cookie('filament_language_switch_locale')
                ?? $request->get('lang')
                ?? 'ar';
        }

        // Extract primary language code (e.g. 'en-US' => 'en')
        if (is_string($locale)) {
            $locale = strtolower(substr($locale, 0, 2));
        }

        if (in_array($locale, ['ar', 'en'], true)) {
            app()->setLocale($locale);
        } else {
            app()->setLocale('ar');
        }

        return $next($request);
    }
}
