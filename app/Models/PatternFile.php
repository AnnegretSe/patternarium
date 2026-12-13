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
    'has_layers', 'size_bytes', 'checksum_sha256', 'guessed', 'language',
])]
class PatternFile extends Model
{
    /** @use HasFactory<PatternFileFactory> */
    use HasFactory;

    public const DISK = 'patterns';

    /** Release 3: motif preview sizes (longest side in pixels), PNG with transparency. */
    public const MOTIF_PREVIEW_SIZES = ['grid' => 400, 'large' => 1600];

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

    /** Rendered preview of a motif file: storage/app/patterns/{pattern_id}/motifs/{file_id}-{size}.png */
    public function motifPreviewPath(string $size): string
    {
        return self::motifPreviewDirectory($this->pattern_id)."/{$this->id}-{$size}.png";
    }

    public static function motifPreviewDirectory(int $patternId): string
    {
        return "{$patternId}/motifs";
    }

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }
}
