<?php

namespace App\Models;

use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Enums\ThumbnailStatus;
use Database\Factories\PatternFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['craft', 'title', 'thumbnail_status', 'thumbnail_updated_at', 'cover_image_id', 'manufacturer_id', 'difficulty'])]
class Pattern extends Model
{
    /** @use HasFactory<PatternFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'craft' => Craft::class,
            'thumbnail_status' => ThumbnailStatus::class,
            'thumbnail_updated_at' => 'datetime',
            'difficulty' => Difficulty::class,
        ];
    }

    /**
     * @return HasMany<PatternFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(PatternFile::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Newest first.
     *
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest()->latest('id');
    }

    /**
     * @return HasMany<PatternHint, $this>
     */
    public function hints(): HasMany
    {
        return $this->hasMany(PatternHint::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * @return HasMany<PatternImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PatternImage::class);
    }

    /**
     * @return BelongsTo<PatternImage, $this>
     */
    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(PatternImage::class, 'cover_image_id');
    }

    public function thumbnailPath(): string
    {
        return "{$this->id}/thumbnail.jpg";
    }
}
