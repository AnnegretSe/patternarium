<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A stored finding of a hint rule ("Nacharbeiten"); dismissed_at hides it while the cause lasts. */
#[Fillable(['rule', 'related_pattern_id', 'dismissed_at'])]
class PatternHint extends Model
{
    protected function casts(): array
    {
        return ['dismissed_at' => 'datetime'];
    }

    /**
     * @param  Builder<PatternHint>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('dismissed_at');
    }

    /**
     * Hides the hint while its cause lasts. For a possible duplicate the pair counts: the
     * other pattern's hint about this one is hidden too.
     */
    public function dismiss(): void
    {
        $this->pairQuery()->update(['dismissed_at' => now()]);
    }

    public function restore(): void
    {
        $this->pairQuery()->update(['dismissed_at' => null]);
    }

    /** @return Builder<PatternHint> this hint and, if it points at a pattern, its mirror */
    private function pairQuery(): Builder
    {
        return self::query()->whereKey($this->id)->when($this->related_pattern_id, fn (Builder $query) => $query->orWhere(fn (Builder $mirror) => $mirror
            ->where('rule', $this->rule)
            ->where('pattern_id', $this->related_pattern_id)
            ->where('related_pattern_id', $this->pattern_id)));
    }

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function relatedPattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class, 'related_pattern_id');
    }
}
