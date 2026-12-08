<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Normalizer;

/**
 * Whoever publishes a pattern: a company, label or individual designer.
 * Shared by all libraries; unique by name, ignoring case.
 */
#[Fillable(['name'])]
class Manufacturer extends Model
{
    protected static function booted(): void
    {
        static::saving(function (Manufacturer $manufacturer) {
            $manufacturer->name = self::clean($manufacturer->name);
            $manufacturer->normalized_name = self::normalize($manufacturer->name);
        });
    }

    /**
     * The manufacturer with this name (any case), created if new; null for an empty name.
     */
    public static function findOrCreateByName(?string $name): ?self
    {
        $name = self::clean((string) $name);
        if ($name === '') {
            return null;
        }

        return self::firstWhere('normalized_name', self::normalize($name)) ?? self::create(['name' => $name]);
    }

    /** The manufacturer with this name (any case), without creating one. */
    public static function findByName(string $name): ?self
    {
        $name = self::clean($name);

        return $name === '' ? null : self::firstWhere('normalized_name', self::normalize($name));
    }

    public static function existsWithName(string $name): bool
    {
        return self::where('normalized_name', self::normalize(self::clean($name)))->exists();
    }

    /**
     * Names containing the typed text, those starting with it first.
     *
     * @return list<string>
     */
    public static function suggestionsFor(string $typed, int $limit = 8): array
    {
        $needle = self::normalize(self::clean($typed));
        if ($needle === '') {
            return [];
        }
        $pattern = '%'.addcslashes($needle, '\\%_').'%';

        return self::query()
            ->whereRaw("normalized_name LIKE ? ESCAPE '\\'", [$pattern])
            ->orderByRaw('CASE WHEN normalized_name LIKE ? THEN 0 ELSE 1 END', [addcslashes($needle, '\\%_').'%'])
            ->orderBy('normalized_name')
            ->limit($limit)
            ->pluck('name')
            ->all();
    }

    /**
     * @return HasMany<Pattern, $this>
     */
    public function patterns(): HasMany
    {
        return $this->hasMany(Pattern::class);
    }

    private static function clean(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    }

    private static function normalize(string $name): string
    {
        return mb_strtolower(Normalizer::normalize($name, Normalizer::FORM_C) ?: $name);
    }
}
