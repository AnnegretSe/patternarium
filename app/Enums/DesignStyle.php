<?php

namespace App\Enums;

use App\Support\Preferences;

/**
 * The design (theme) of the interface, chosen independently of the colour mode
 * (release 2, ticket 03; SPEC: Gestaltung). Set as data-style on <html>.
 */
enum DesignStyle: string
{
    case Steampunk = 'steampunk';
    case Atelier = 'atelier';

    public const COOKIE = 'style';

    public static function fromCookie(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Steampunk;
    }

    public static function current(): self
    {
        return self::fromCookie(Preferences::get(self::COOKIE));
    }

    public function label(): string
    {
        return __('settings.appearance.styles.'.$this->value);
    }
}
