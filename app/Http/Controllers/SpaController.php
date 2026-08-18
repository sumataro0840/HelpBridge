<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Contracts\View\View;

class SpaController extends Controller
{
    public function __invoke(): View
    {
        $translations = collect(array_keys(Locale::OPTIONS))
            ->mapWithKeys(fn (string $locale): array => [
                $locale => trans('ui', [], $locale),
            ])
            ->all();

        return view('app', [
            'bootstrap' => [
                'appName' => config('app.name', 'HelpBridge'),
                'apiBaseUrl' => url('/api'),
                'defaultLocale' => Locale::DEFAULT,
                'locales' => Locale::OPTIONS,
                'translations' => $translations,
            ],
        ]);
    }
}
