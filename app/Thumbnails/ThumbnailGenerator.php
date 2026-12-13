<?php

namespace App\Thumbnails;

use App\Enums\ContentType;
use App\Enums\ThumbnailStatus;
use App\Files\Motifs;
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
 * the relevant PDF if there is one, otherwise its rendered first page. In plotting
 * (release 3) the tile comes from the first motif instead, and the same job renders
 * the previews of every motif for the grid on the detail page.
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
        private readonly MotifRenderer $motifs,
    ) {}

    /**
     * Marks the thumbnail as pending and queues it, or removes it when there is no source.
     *
     * @param  bool  $fresh  also render motif previews that exist already (patterns:thumbnails)
     */
    public function queue(Pattern $pattern, bool $fresh = false): void
    {
        if ($this->sourceFor($pattern) === null) {
            $this->clear($pattern);

            return;
        }

        $pattern->update(['thumbnail_status' => ThumbnailStatus::Pending]);
        GenerateThumbnail::dispatch($pattern, $fresh)->afterCommit();
    }

    /**
     * Queues a new thumbnail only when the PDF it is made from has changed, or when there
     * is no usable thumbnail yet. Editing title or metadata keeps the existing one.
     */
    public function queueIfSourceChanged(Pattern $pattern, ?int $previousSourceId): void
    {
        $unchanged = $this->sourceFor($pattern)?->id === $previousSourceId;
        $usable = in_array($pattern->thumbnail_status, [ThumbnailStatus::Ready, ThumbnailStatus::Pending], true);

        if ($unchanged && ($usable || $previousSourceId === null) && ! $this->motifPreviewMissing($pattern)) {
            return;
        }

        $this->queue($pattern);
    }

    public function generate(Pattern $pattern, bool $fresh = false): void
    {
        $source = $this->sourceFor($pattern);
        if ($source === null) {
            $this->clear($pattern);

            return;
        }

        $this->renderMotifPreviews($pattern, $fresh);

        try {
            $image = $source->content_type === ContentType::Motif && MotifRenderer::supports($source->original_name)
                ? $this->motifs->render($this->disk()->get($source->storage_path), $source->original_name, self::LONG_SIDE)
                : $this->imageFrom($this->disk()->path($source->storage_path));
            $this->disk()->put($pattern->thumbnailPath(), $this->toJpeg($image));
            $pattern->update(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);
        } catch (Throwable $e) {
            report($e);
            $this->disk()->delete($pattern->thumbnailPath());
            $pattern->update(['thumbnail_status' => ThumbnailStatus::Failed, 'thumbnail_updated_at' => null]);
        }
    }

    /**
     * The file the tile image is made from: in plotting the first motif that has a
     * previewable format; otherwise (and in plotting without one) the relevant PDF.
     */
    public function sourceFor(Pattern $pattern): ?PatternFile
    {
        foreach (Motifs::of($pattern) as $motif) {
            if ($motif['preview'] !== null && $this->disk()->exists($motif['preview']->storage_path)) {
                return $motif['preview'];
            }
        }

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

    /**
     * Renders the grid and large preview of every motif; a motif that cannot be rendered
     * keeps no preview (the grid shows a placeholder) and does not stop the others.
     * Previews of files that are no longer motifs of the pattern are removed.
     */
    private function renderMotifPreviews(Pattern $pattern, bool $fresh): void
    {
        $keep = [];
        foreach (Motifs::of($pattern) as $motif) {
            $file = $motif['preview'];
            if ($file === null || ! $this->disk()->exists($file->storage_path)) {
                continue;
            }
            $paths = array_map($file->motifPreviewPath(...), array_keys(PatternFile::MOTIF_PREVIEW_SIZES));
            if (! $fresh && collect($paths)->every(fn (string $path) => $this->disk()->exists($path))) {
                array_push($keep, ...$paths);

                continue;
            }

            try {
                $large = $this->motifs->render($this->disk()->get($file->storage_path), $file->original_name, PatternFile::MOTIF_PREVIEW_SIZES['large']);
                foreach (PatternFile::MOTIF_PREVIEW_SIZES as $size => $longSide) {
                    $copy = clone $large;
                    if (max($copy->getImageWidth(), $copy->getImageHeight()) > $longSide) {
                        $copy->thumbnailImage($longSide, $longSide, true);
                    }
                    $this->disk()->put($file->motifPreviewPath($size), $this->toPng($copy));
                    $keep[] = $file->motifPreviewPath($size);
                }
            } catch (Throwable $e) {
                report($e);
                $this->disk()->delete($paths);
            }
        }

        $stale = array_diff($this->disk()->files(PatternFile::motifPreviewDirectory($pattern->id)), $keep);
        $this->disk()->delete(array_values($stale));
    }

    /** Whether a motif that could have a preview has none yet. */
    private function motifPreviewMissing(Pattern $pattern): bool
    {
        foreach (Motifs::of($pattern) as $motif) {
            if ($motif['preview'] !== null && ! $this->disk()->exists($motif['preview']->motifPreviewPath('grid'))) {
                return true;
            }
        }

        return false;
    }

    private function toPng(Imagick $image): string
    {
        if ($image->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
            $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        }
        $image->stripImage();
        $image->setFormat('png');
        $image->setImageFormat('png');

        return $image->getImageBlob();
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
        $this->disk()->deleteDirectory(PatternFile::motifPreviewDirectory($pattern->id));
        $pattern->update(['thumbnail_status' => null, 'thumbnail_updated_at' => null]);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(PatternFile::DISK);
    }
}
