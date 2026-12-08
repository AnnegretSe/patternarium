<?php

namespace App\Support;

/**
 * The subtle paper texture behind the page (SPEC: Motive), on unless switched off in the
 * settings; remembered per browser in a cookie.
 */
final class PaperTexture
{
    public const COOKIE = 'texture';

    public static function enabled(): bool
    {
        return request()->cookie(self::COOKIE) !== 'off';
    }
}
