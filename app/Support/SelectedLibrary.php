<?php

namespace App\Support;

use App\Enums\Craft;

/**
 * The library chosen in the header switcher, remembered per browser in a cookie.
 * null means "all libraries" — also the default on the very first visit.
 */
final class SelectedLibrary
{
    public const COOKIE = 'library';

    public const ALL = 'all';

    /** Five years: the choice stays until changed. */
    public const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    public static function current(): ?Craft
    {
        return Craft::tryFrom((string) request()->cookie(self::COOKIE));
    }

    /**
     * Every valid switcher value, in display order.
     *
     * @return list<string>
     */
    public static function choices(): array
    {
        return [...array_map(fn (Craft $craft) => $craft->value, Craft::cases()), self::ALL];
    }
}
