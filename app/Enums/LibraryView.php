<?php

namespace App\Enums;

/**
 * How the library shows patterns: tiles, or a compact list for large collections.
 * Remembered per browser in a cookie.
 */
enum LibraryView: string
{
    case Grid = 'grid';
    case List = 'list';

    public const COOKIE = 'library_view';

    public static function fromCookie(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Grid;
    }

    public function label(): string
    {
        return __('library.display.views.'.$this->value);
    }
}
