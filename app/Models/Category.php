<?php

namespace App\Models;

use App\Enums\Craft;
use App\Models\Concerns\HasBilingualName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A node in the category tree of one library (craft). Predefined categories carry a
 * fixed key; custom ones need only one of the two names.
 */
#[Fillable(['craft', 'parent_id', 'key', 'name_de', 'name_en', 'sort_order'])]
class Category extends Model
{
    use HasBilingualName;

    protected function casts(): array
    {
        return [
            'craft' => Craft::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsToMany<Pattern, $this>
     */
    public function patterns(): BelongsToMany
    {
        return $this->belongsToMany(Pattern::class);
    }
}
