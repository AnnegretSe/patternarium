<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * A free label for special information such as collar shape, shared by all libraries.
 * Matched by either name, ignoring case; duplicates that slip in are merged in ticket 14.
 */
#[Fillable(['key', 'name_de', 'name_en'])]
class Tag extends Model
{
    use HasBilingualName;

    /** The tag with this name in either language, if any. */
    public static function findByName(string $name): ?self
    {
        return self::all()->first(fn (Tag $tag) => $tag->hasName($name));
    }

    /**
     * The tag with this name, created if new; a new tag gets the name in the current
     * language only. Null for an empty name.
     */
    public static function findOrCreateByName(string $name): ?self
    {
        $name = self::cleanName($name);
        if ($name === null) {
            return null;
        }

        return self::findByName($name)
            ?? self::create([app()->getLocale() === 'en' ? 'name_en' : 'name_de' => $name]);
    }

    /**
     * Display names of tags whose German or English name contains the typed text;
     * those starting with it first. A few hundred tags at most, so filtered in PHP
     * (SQLite's lower() knows no umlauts).
     *
     * @param  list<string>  $except  display names already chosen
     * @return list<string>
     */
    public static function suggestionsFor(string $typed, array $except = [], int $limit = 8): array
    {
        $needle = self::normalizeName($typed);
        if ($needle === '') {
            return [];
        }
        $except = array_map(self::normalizeName(...), $except);

        return self::all()
            ->map(function (Tag $tag) use ($needle) {
                $names = array_filter([self::normalizeName((string) $tag->name_de), self::normalizeName((string) $tag->name_en)]);
                $starts = collect($names)->contains(fn (string $n) => str_starts_with($n, $needle));
                $contains = $starts || collect($names)->contains(fn (string $n) => str_contains($n, $needle));

                return $contains ? ['name' => $tag->name, 'rank' => $starts ? 0 : 1] : null;
            })
            ->filter()
            ->reject(fn (array $hit) => in_array(self::normalizeName($hit['name']), $except, true))
            ->sortBy([['rank', 'asc'], [fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name'])]])
            ->pluck('name')
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return BelongsToMany<Pattern, $this>
     */
    public function patterns(): BelongsToMany
    {
        return $this->belongsToMany(Pattern::class);
    }

    /**
     * Tags that at least one pattern of the given patterns query uses, by display name.
     *
     * @return Collection<int, Tag>
     */
    public static function usedBy(Builder $patterns): Collection
    {
        return self::query()
            ->whereHas('patterns', fn ($query) => $query->whereIn('patterns.id', $patterns->select('patterns.id')))
            ->get()
            ->sortBy(fn (Tag $tag) => $tag->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
