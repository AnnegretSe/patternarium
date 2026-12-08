<?php

namespace App\Files;

use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\PatternImage;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Imagick;

/**
 * Pattern images under storage/app/patterns/{pattern_id}/images/, their resized
 * previews, and the choice of cover.
 */
final class PatternImageStore
{
    /**
     * @param  list<string>  $coverKeywords  config('import.keywords.cover')
     * @param  list<string>  $extensions  config('import.image_extensions')
     */
    public function __construct(
        private readonly array $coverKeywords,
        private readonly array $extensions,
    ) {}

    public function isImage(string $filename): bool
    {
        return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), $this->extensions, true);
    }

    /**
     * Validation rules for an uploaded image: by name and by content.
     *
     * @return list<mixed>
     */
    public function rules(): array
    {
        return [
            'file',
            'mimes:'.implode(',', $this->extensions),
            'max:'.config('patterns.max_file_kb'),
            function (string $attribute, mixed $value, Closure $fail) {
                $type = $value instanceof UploadedFile ? (@getimagesize($value->getRealPath())[2] ?? null) : null;
                if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                    $fail('validation.mimes')->translate(['values' => implode(', ', $this->extensions)]);
                }
            },
        ];
    }

    public function store(Pattern $pattern, UploadedFile $upload): PatternImage
    {
        $directory = "{$pattern->id}/images";
        $filename = SafeFilenames::unique($this->disk(), $directory, $upload->getClientOriginalName());
        $this->disk()->putFileAs($directory, $upload, $filename);

        return $pattern->images()->create([
            'storage_path' => "{$directory}/{$filename}",
            'original_name' => $upload->getClientOriginalName(),
        ]);
    }

    /** Sets a cover if the pattern has none: an image named cover/titel/title, else the first. */
    public function assignCoverIfMissing(Pattern $pattern): void
    {
        if ($pattern->cover_image_id !== null) {
            return;
        }

        $images = $pattern->images()->orderBy('id')->get();
        $index = $this->coverIndex($images->pluck('original_name')->all());
        if ($index !== null) {
            $pattern->update(['cover_image_id' => $images[$index]->id]);
        }
    }

    /**
     * @param  list<string>  $filenames
     */
    public function coverIndex(array $filenames): ?int
    {
        if ($filenames === []) {
            return null;
        }

        foreach ($filenames as $index => $name) {
            $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(pathinfo($name, PATHINFO_FILENAME)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if (array_intersect($words, $this->coverKeywords) !== []) {
                return $index;
            }
        }

        return 0;
    }

    /** Deleting the cover leaves the pattern without one: the tile falls back to the thumbnail. */
    public function delete(PatternImage $image): void
    {
        $this->disk()->delete([
            $image->storage_path,
            ...array_map($image->previewPath(...), array_keys(PatternImage::SIZES)),
        ]);
        $image->delete(); // cover_image_id is nulled by the foreign key
    }

    /** Path of a resized, upright JPEG preview; created on first use. */
    public function preview(PatternImage $image, string $size): string
    {
        $path = $image->previewPath($size);
        if ($this->disk()->exists($path)) {
            return $path;
        }

        $pixels = new Imagick;
        $pixels->readImageBlob($this->disk()->get($image->storage_path));
        $pixels->setIteratorIndex(0);
        $pixels->autoOrient(); // phone photos are often stored sideways with an EXIF hint
        $longSide = PatternImage::SIZES[$size];
        if (max($pixels->getImageWidth(), $pixels->getImageHeight()) > $longSide) {
            $pixels->thumbnailImage($longSide, $longSide, true);
        }
        $pixels->stripImage();
        $pixels->setFormat('jpeg');
        $pixels->setImageFormat('jpeg');
        $pixels->setImageCompressionQuality(82);

        $this->disk()->put($path, $pixels->getImageBlob());

        return $path;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(PatternFile::DISK);
    }
}
