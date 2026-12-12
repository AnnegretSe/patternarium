<?php

namespace App\Models;

use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Enums\FactSheetField;
use App\Enums\ThumbnailStatus;
use App\Files\PatternImageStore;
use App\Models\Concerns\HasPersonalStatus;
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

    use HasPersonalStatus;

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

    /**
     * The image shown as tile image (SPEC: Kachelbild): the cover; in plotting (release 3)
     * without a cover an image named like a mockup. Null means the generated thumbnail
     * (first motif or PDF) or the placeholder.
     */
    public function tileImage(): ?PatternImage
    {
        if ($this->coverImage !== null || ! $this->craft->hasMotifs()) {
            return $this->coverImage;
        }

        $images = app(PatternImageStore::class);

        return $this->images->sortBy('id')->first(fn (PatternImage $image) => $images->isMockup($image->original_name));
    }

    public function thumbnailPath(): string
    {
        return "{$this->id}/thumbnail.jpg";
    }

    // --- Fact sheet (Steckbrief, release 2) ---

    /**
     * The filled fact sheet fields of the pattern's own library, in display order.
     * Values of other libraries stay stored but are not part of it.
     *
     * @return list<array{field: FactSheetField, value: string}>
     */
    public function factSheet(): array
    {
        $rows = [];
        foreach ($this->craft->factSheetFields() as $field) {
            $value = $this->getAttribute($field->value);
            if (is_string($value) && trim($value) !== '') {
                $rows[] = ['field' => $field, 'value' => $value];
            }
        }

        return $rows;
    }

    /**
     * Sets the given fact sheet fields, keyed by column; blank becomes null.
     * Keys that are no fact sheet field are ignored.
     *
     * @param  array<string, mixed>  $values
     */
    public function fillFactSheet(array $values): void
    {
        foreach (FactSheetField::cases() as $field) {
            if (array_key_exists($field->value, $values)) {
                $value = trim((string) $values[$field->value]);
                $this->setAttribute($field->value, $value === '' ? null : $value);
            }
        }
    }
}
