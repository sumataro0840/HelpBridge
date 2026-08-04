<?php

namespace App\Support;

class Locale
{
    public const DEFAULT = 'ja';

    public const OPTIONS = [
        'ja' => '日本語',
        'en' => 'English',
        'zh_CN' => '简体中文',
        'vi' => 'Tiếng Việt',
        'ko' => '한국어',
    ];

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::OPTIONS);
    }
}
