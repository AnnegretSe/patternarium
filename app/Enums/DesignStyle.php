<?php

namespace App\Enums;

use App\Support\Preferences;

/**
 * The design (theme) of the interface, chosen independently of the colour mode
 * (release 2, ticket 03; release 3, ticket 02; SPEC: Gestaltung). Set as data-style on <html>.
 */
enum DesignStyle: string
{
    case Steampunk = 'steampunk';
    case Atelier = 'atelier';
    case Garnkorb = 'garnkorb';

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

    /**
     * Whether the design has a background texture that the settings can switch off:
     * linen paper for steampunk, a knit texture for garnkorb, none for atelier.
     */
    public function hasTexture(): bool
    {
        return $this !== self::Atelier;
    }

    /** Label and hint of the texture option, named after this design's texture. */
    public function textureLabel(): string
    {
        return __('settings.appearance.textures.'.$this->value.'.label');
    }

    public function textureHint(): string
    {
        return __('settings.appearance.textures.'.$this->value.'.hint');
    }
}
