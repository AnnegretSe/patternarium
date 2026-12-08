<?php

namespace App\Support;

/**
 * The language of the interface, chosen in the settings and remembered per browser in a
 * cookie like the theme. Without a choice the configured default (APP_LOCALE) applies.
 */
final class Language
{
    public const COOKIE = 'locale';

    /** Supported languages; each has a complete set of files in lang/. */
    public const SUPPORTED = ['de', 'en'];

    public static function fromCookie(?string $value): string
    {
        return in_array($value, self::SUPPORTED, true) ? $value : (string) config('app.locale');
    }
}
