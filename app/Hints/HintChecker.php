<?php

namespace App\Hints;

use App\Models\Pattern;
use App\Models\PatternHint;
use Illuminate\Support\Facades\DB;

/**
 * Brings the stored hints of a pattern in line with the rules. A hint whose cause is gone
 * is deleted together with its dismissal; one that is still found keeps its dismissal;
 * a new finding is a new, visible hint.
 */
final class HintChecker
{
    /**
     * @param  iterable<HintRule>  $rules
     */
    public function __construct(private readonly iterable $rules) {}

    /**
     * @param  bool  $withRelated  also refresh the patterns a hint points at (before and
     *                             after), so a possible duplicate shows up on both sides
     */
    public function refresh(Pattern $pattern, bool $withRelated = true): void
    {
        $pattern->refresh();
        // Rules read relations; load them fresh so nothing stale from before the save counts.
        $pattern->unsetRelations();
        $relatedBefore = $pattern->hints()->whereNotNull('related_pattern_id')->pluck('related_pattern_id')->all();
        $found = $this->findings($pattern);

        DB::transaction(function () use ($pattern, $found) {
            $stored = $pattern->hints()->get()->keyBy(fn (PatternHint $h) => $h->rule.'|'.$h->related_pattern_id);

            foreach ($stored as $key => $hint) {
                if (! isset($found[$key])) {
                    $hint->delete();
                }
            }
            foreach ($found as $key => [$rule, $relatedId]) {
                if (! $stored->has($key)) {
                    $pattern->hints()->create(['rule' => $rule, 'related_pattern_id' => $relatedId]);
                }
            }
        });

        if ($withRelated) {
            $related = array_unique([...$relatedBefore, ...array_filter(array_column($found, 1))]);
            foreach (Pattern::whereKey($related)->get() as $other) {
                $this->refresh($other, withRelated: false);
            }
        }
    }

    /**
     * What the rules find, without storing anything; works on an unsaved draft too, as
     * long as its relations (files, categories, manufacturer, coverImage) are set.
     *
     * @return array<string, array{0: string, 1: ?int}> "rule|related id" => [rule, related id]
     */
    public function findings(Pattern $pattern): array
    {
        $found = [];
        foreach ($this->rules as $rule) {
            foreach ($rule->check($pattern) as $relatedId) {
                $found[$rule->key().'|'.$relatedId] = [$rule->key(), $relatedId];
            }
        }

        return $found;
    }
}
