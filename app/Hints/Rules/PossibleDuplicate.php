<?php

namespace App\Hints\Rules;

use App\Hints\HintRule;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Support\SearchText;

/**
 * Another pattern holding the same file (SHA-256), or one of the same manufacturer with a
 * very similar title. One hint per other pattern (pattern_hints.related_pattern_id).
 */
final class PossibleDuplicate implements HintRule
{
    /** Below this length (after normalising) titles must match exactly: "Lotte" ≠ "Lotta". */
    private const MIN_LENGTH_FOR_TYPOS = 8;

    private const MAX_TYPOS = 2;

    public function key(): string
    {
        return 'possible_duplicate';
    }

    public function check(Pattern $pattern): array
    {
        // Loaded relations, so an unsaved draft (import preview) is checked the same way.
        $ids = PatternFile::query()
            ->whereIn('checksum_sha256', $pattern->files->pluck('checksum_sha256')->filter()->all())
            ->when($pattern->exists, fn ($query) => $query->where('pattern_id', '!=', $pattern->id))
            ->distinct()
            ->pluck('pattern_id')
            ->all();

        if ($pattern->manufacturer_id !== null) {
            Pattern::query()
                ->where('manufacturer_id', $pattern->manufacturer_id)
                ->when($pattern->exists, fn ($query) => $query->whereKeyNot($pattern->id))
                ->get(['id', 'title'])
                ->each(function (Pattern $other) use ($pattern, &$ids) {
                    if (self::similarTitles($pattern->title, $other->title)) {
                        $ids[] = $other->id;
                    }
                });
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /** Same after folding case, umlauts and punctuation, or a typo or two in a longer title. */
    public static function similarTitles(string $a, string $b): bool
    {
        $a = self::normalise($a);
        $b = self::normalise($b);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }

        return min(strlen($a), strlen($b)) >= self::MIN_LENGTH_FOR_TYPOS
            && levenshtein($a, $b) <= self::MAX_TYPOS;
    }

    private static function normalise(string $title): string
    {
        $text = strtr(SearchText::fold($title), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $text = transliterator_transliterate('Any-Latin; Latin-ASCII', $text) ?: $text;

        return preg_replace('/[^a-z0-9]+/', '', $text) ?? '';
    }
}
