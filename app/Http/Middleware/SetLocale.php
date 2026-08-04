<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->preferred_locale
            ?? $request->session()->get('locale')
            ?? Locale::DEFAULT;

        if (! Locale::isSupported($locale)) {
            $locale = Locale::DEFAULT;
        }

        App::setLocale($locale);

        return $next($request);
    }
}
