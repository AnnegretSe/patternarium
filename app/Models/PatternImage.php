<?php

namespace App\Models;

use Database\Factories\PatternImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo of a pattern (table "images"); one of them can be the cover.
 */
#[Fillable(['storage_path', 'original_name'])]
class PatternImage extends Model
{
    /** @use HasFactory<PatternImageFactory> */
    use HasFactory;

    protected $table = 'images';

    /** Preview sizes: longest side in pixels. "original" is served unchanged. */
    public const SIZES = ['tile' => 800, 'large' => 2000];

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }

    public function previewPath(string $size): string
    {
        return "{$this->pattern_id}/images/previews/{$this->id}-{$size}.jpg";
    }
}
