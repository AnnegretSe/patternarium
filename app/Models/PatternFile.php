<?php

namespace App\Models;

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use Database\Factories\PatternFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'storage_path', 'original_name', 'content_type', 'paper_format',
    'has_layers', 'size_bytes', 'checksum_sha256', 'guessed',
])]
class PatternFile extends Model
{
    /** @use HasFactory<PatternFileFactory> */
    use HasFactory;

    public const DISK = 'patterns';

    protected function casts(): array
    {
        return [
            'content_type' => ContentType::class,
            'paper_format' => PaperFormat::class,
            'has_layers' => 'boolean',
            'size_bytes' => 'integer',
            'guessed' => 'boolean',
            'title_suggestions' => 'array',
        ];
    }

    /** Decides by name only; the inline route also checks the file's content. */
    public function isPdf(): bool
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION)) === 'pdf';
    }

    /** Release 3: the file format from the extension ("SVG", "PNG", "PDF"); no field of its own. */
    public function formatLabel(): string
    {
        return strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }
}
