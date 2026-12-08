<?php

namespace App\Enums;

/**
 * Size of the tiles in the library grid, remembered per browser in a cookie.
 */
enum TileSize: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public const COOKIE = 'tile_size';

    public static function fromCookie(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Medium;
    }

    public function label(): string
    {
        return __('library.display.sizes.'.$this->value);
    }

    /** Grid columns for this size (literal classes for Tailwind). */
    public function gridClass(): string
    {
        return match ($this) {
            self::Small => 'grid-cols-[repeat(auto-fill,minmax(8rem,1fr))] gap-4',
            self::Medium => 'grid-cols-[repeat(auto-fill,minmax(11rem,1fr))] gap-6',
            self::Large => 'grid-cols-[repeat(auto-fill,minmax(16rem,1fr))] gap-6',
        };
    }
}
