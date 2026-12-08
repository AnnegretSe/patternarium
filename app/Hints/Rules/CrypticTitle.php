<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** Title made of digits only or a typical scan/download/shop default name. */
final class CrypticTitle extends SimpleRule
{
    public function key(): string
    {
        return 'cryptic_title';
    }

    /** Typical names of scans, downloads and shop defaults, optionally numbered. */
    private const PATTERN = '/^(?:[\d\s_\-.]+|(?:scan|img|image|dsc|download|dokument|document|datei|file|unbenannt|untitled|schnittmuster|pattern)[\s_\-]*(?:\(?\d*\)?)?)$/iu';

    public static function isCryptic(string $title): bool
    {
        return preg_match(self::PATTERN, trim($title)) === 1;
    }

    protected function applies(Pattern $pattern): bool
    {
        return self::isCryptic($pattern->title);
    }
}
