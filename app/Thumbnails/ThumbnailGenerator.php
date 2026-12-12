<?php

namespace App\Thumbnails;

use App\Enums\ContentType;
use App\Enums\ThumbnailStatus;
use App\Http\Controllers\PatternFileController;
use App\Jobs\GenerateThumbnail;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickPixel;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * The automatically generated tile image (SPEC: Kachelbild): the product photo from
 * the relevant PDF if there is one, otherwise its rendered first page.
 */
final class ThumbnailGenerator
{
    /** Longest side of the stored image in pixels; tiles are much smaller. */
    private const LONG_SIDE = 800;

    /** Relevant PDF: instructions first, then combined, then any other PDF; oldest first within each. */
    private const SOURCE_ORDER = [ContentType::Instructions, ContentType::Combined];

    public function __construct(
        private readonly PdfPhotoExtractor $photos,
        private readonly PdfPageRenderer $pages,
    ) {}

    /** Marks the thumbnail as pending and queues it, or removes it when there is no PDF. */
    public function queue(Pattern $pattern): void
    {
        if ($this->sourceFor($pattern) === null) {
            $this->clear($pattern);

            return;
        }

        $pattern->update(['thumbnail_status' => ThumbnailStatus::Pending]);
        GenerateThumbnail::dispatch($pattern)->afterCommit();
    }

    /**
     * Queues a new thumbnail only when the PDF it is made from has changed, or when there
     * is no usable thumbnail yet. Editing title or metadata keeps the existing one.
     */
    public function queueIfSourceChanged(Pattern $pattern, ?int $previousSourceId): void
    {
        $unchanged = $this->sourceFor($pattern)?->id === $previousSourceId;
        $usable = in_array($pattern->thumbnail_status, [ThumbnailStatus::Ready, ThumbnailStatus::Pending], true);

        if ($unchanged && ($usable || $previousSourceId === null)) {
            return;
        }

        $this->queue($pattern);
    }

    public function generate(Pattern $pattern): void
    {
        $source = $this->sourceFor($pattern);
        if ($source === null) {
            $this->clear($pattern);

            return;
        }

        try {
            $image = $this->imageFrom($this->disk()->path($source->storage_path));
            $this->disk()->put($pattern->thumbnailPath(), $this->toJpeg($image));
            $pattern->update(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);
        } catch (Throwable $e) {
            report($e);
            $this->disk()->delete($pattern->thumbnailPath());
            $pattern->update(['thumbnail_status' => ThumbnailStatus::Failed, 'thumbnail_updated_at' => null]);
        }
    }

    public function sourceFor(Pattern $pattern): ?PatternFile
    {
        $pdfs = $pattern->files()->orderBy('id')->get()
            ->filter(fn (PatternFile $file) => $file->isPdf()
                && $this->disk()->exists($file->storage_path)
                && PatternFileController::isPdf($this->disk(), $file));

        foreach (self::SOURCE_ORDER as $type) {
            $match = $pdfs->first(fn (PatternFile $file) => $file->content_type === $type);
            if ($match !== null) {
                return $match;
            }
        }

        return $pdfs->first();
    }

    private function imageFrom(string $pdfPath): Imagick
    {
        $pageSize = null;
        try {
            $pdf = (new Parser)->parseFile($pdfPath);
            $photo = $this->photos->extract($pdf);
            if ($photo !== null) {
                return $photo;
            }
            $mediaBox = $pdf->getPages()[0]->getDetails()['MediaBox'] ?? null;
            if (is_array($mediaBox) && count($mediaBox) === 4) {
                $pageSize = [abs($mediaBox[2] - $mediaBox[0]), abs($mediaBox[3] - $mediaBox[1])];
            }
        } catch (Throwable) {
            // The parser does not understand every PDF; Ghostscript may still render it.
        }

        return $this->pages->render($pdfPath, $pageSize);
    }

    private function toJpeg(Imagick $image): string
    {
        $image->setIteratorIndex(0);
        if ($image->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
            $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        }
        // Transparent areas become paper white instead of black.
        $image->setImageBackgroundColor(new ImagickPixel('white'));
        $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);

        if (max($image->getImageWidth(), $image->getImageHeight()) > self::LONG_SIDE) {
            $image->thumbnailImage(self::LONG_SIDE, self::LONG_SIDE, true);
        }
        $image->stripImage();
        // Both: the wand format (raw pixels are read as "rgb") would otherwise win when writing.
        $image->setFormat('jpeg');
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(82);

        return $image->getImageBlob();
    }

    private function clear(Pattern $pattern): void
    {
        $this->disk()->delete($pattern->thumbnailPath());
        $pattern->update(['thumbnail_status' => null, 'thumbnail_updated_at' => null]);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(PatternFile::DISK);
    }
}
