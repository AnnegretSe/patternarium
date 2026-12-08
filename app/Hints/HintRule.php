<?php

namespace App\Hints;

use App\Models\Pattern;

/**
 * One check of "Nacharbeiten" (SPEC: Hinweis-System). Hints never block anything.
 */
interface HintRule
{
    /** Stable key, stored in pattern_hints.rule and used for the texts (hints.rules.{key}). */
    public function key(): string;

    /**
     * What the rule finds for this pattern: [] when all is well, [null] for a plain hint,
     * or the ids of related patterns (one hint each, e.g. possible duplicates).
     *
     * Read the pattern through its relations (files, categories, manufacturer, coverImage),
     * not through queries on them: the import preview checks unsaved drafts whose
     * relations are set by hand (ImportHints).
     *
     * @return list<int|null>
     */
    public function check(Pattern $pattern): array;
}
