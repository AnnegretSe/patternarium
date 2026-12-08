<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Normalizer;

/**
 * For entries with name_de and name_en (categories, tags): "name" is the one of the
 * current language, else the one that exists (SPEC: Zweisprachigkeit).
 */
trait HasBilingualName
{
    /**
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(function (): string {
            $preferred = app()->getLocale() === 'en'
                ? [$this->name_en, $this->name_de]
                : [$this->name_de, $this->name_en];

            foreach ($preferred as $name) {
                if (filled($name)) {
                    return $name;
                }
            }

            return '';
        });
    }

    /** Whether one of the two names equals $name, ignoring case and spacing. */
    public function hasName(string $name): bool
    {
        $needle = self::normalizeName($name);

        return $needle !== ''
            && in_array($needle, [self::normalizeName((string) $this->name_de), self::normalizeName((string) $this->name_en)], true);
    }

    /** Trims and collapses whitespace; null for an empty name. */
    public static function cleanName(?string $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name) ?? '');

        return $name === '' ? null : $name;
    }

    public static function normalizeName(string $name): string
    {
        $name = (string) self::cleanName($name);

        return mb_strtolower(Normalizer::normalize($name, Normalizer::FORM_C) ?: $name);
    }
}
