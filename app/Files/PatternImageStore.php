<?php

namespace App\Files;

use App\Enums\Craft;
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
     * @param  list<string>  $imageKeywords  config('import.keywords.image')
     * @param  list<string>  $motifExtensions  config('import.motif_extensions')
     */
    public function __construct(
        private readonly array $coverKeywords,
        private readonly array $extensions,
        private readonly array $imageKeywords = [],
        private readonly array $motifExtensions = [],
    ) {}

    /**
     * Whether a file is a picture of the pattern rather than a pattern file. In plotting
     * (release 3) a PNG is a motif unless its name has an image keyword ("mockup",
     * "vorschau" …); JPG and WebP are images everywhere.
     */
    public function isImage(string $filename, ?Craft $craft = null): bool
    {
        if (! in_array(self::extension($filename), $this->extensions, true)) {
            return false;
        }
        if ($this->isSwitchable($filename, $craft)) {
            return $this->hasWord($filename, $this->imageKeywords);
        }

        return true;
    }

    /** A file that may be an image or a motif (a PNG in plotting): the user can switch it. */
    public function isSwitchable(string $filename, ?Craft $craft): bool
    {
        $extension = self::extension($filename);

        return $craft?->hasMotifs() === true
            && in_array($extension, $this->extensions, true)
            && in_array($extension, $this->motifExtensions, true);
    }

    /** An image named like a mockup or preview ("stern_mockup.png"): keywords.image in config/import.php. */
    public function isMockup(string $filename): bool
    {
        return $this->hasWord($filename, $this->imageKeywords);
    }

    private static function extension(string $filename): string
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }

    /**
     * Whether the name contains one of the keywords as a word (several words one after the
     * other); umlauts and case folded like the filename rules.
     *
     * @param  list<string>  $keywords
     */
    private function hasWord(string $filename, array $keywords): bool
    {
        $words = ' '.implode(' ', self::words(pathinfo($filename, PATHINFO_FILENAME))).' ';
        foreach ($keywords as $keyword) {
            $phrase = implode(' ', self::words($keyword));
            if ($phrase !== '' && str_contains($words, " {$phrase} ")) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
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
