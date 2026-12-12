<?php

namespace App\Support;

/**
 * The subtle paper texture behind the page (SPEC: Motive), on unless switched off in the
 * settings; remembered per person or browser (App\Support\Preferences).
 */
final class PaperTexture
{
    public const COOKIE = 'texture';

    public static function enabled(): bool
    {
        return Preferences::get(self::COOKIE) !== 'off';
    }
}
