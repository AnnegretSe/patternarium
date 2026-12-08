<?php

namespace App\Enums;

/**
 * Colour mode of the interface. "System" follows prefers-color-scheme.
 */
enum Theme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';

    public const COOKIE = 'theme';

    public static function fromCookie(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::System;
    }

    public function label(): string
    {
        return __('settings.appearance.themes.'.$this->value);
    }
}
