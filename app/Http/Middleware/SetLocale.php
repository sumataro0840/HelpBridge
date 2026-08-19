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
        $user = $request->hasSession()
            ? $request->user()
            : $request->user('api');

        $requestedLocale = $request->header('X-HelpBridge-Locale');

        $locale = (Locale::isSupported($requestedLocale) ? $requestedLocale : null)
            ?? $user?->preferred_locale
            ?? ($request->hasSession() ? $request->session()->get('locale') : null)
            ?? $this->fromAcceptLanguage($request->header('Accept-Language'))
            ?? Locale::DEFAULT;

        if (! Locale::isSupported($locale)) {
            $locale = Locale::DEFAULT;
        }

        App::setLocale($locale);

        return $next($request);
    }

    private function fromAcceptLanguage(?string $header): ?string
    {
        if (blank($header)) {
            return null;
        }

        $candidate = str_replace('-', '_', trim(explode(';', explode(',', $header)[0])[0]));

        if (Locale::isSupported($candidate)) {
            return $candidate;
        }

        return match (strtolower(explode('_', $candidate)[0])) {
            'ja' => 'ja',
            'en' => 'en',
            'zh' => 'zh_CN',
            'vi' => 'vi',
            'ko' => 'ko',
            default => null,
        };
    }
}
