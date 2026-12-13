<?php

namespace App\Thumbnails;

use Imagick;
use ImagickPixel;
use RuntimeException;

/**
 * Turns a plotter motif (SVG or PNG, release 3) into a raster image with its transparency.
 * The format comes from the file's bytes, never from its name alone: a ".png" must start
 * like a PNG, and an SVG is rendered only from a sanitised copy (SvgSanitizer), so the
 * renderer has nothing to fetch, read or run.
 */
final class MotifRenderer
{
    private const PNG_MAGIC = "\x89PNG\r\n\x1a\n";

    public function __construct(private readonly SvgSanitizer $sanitizer) {}

    /** Whether a file of this name can get a preview. */
    public static function supports(string $filename): bool
    {
        return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['svg', 'png'], true);
    }

    /**
     * @param  int  $longSide  longest side of the result in pixels; smaller PNGs stay as they are
     *
     * @throws RuntimeException if the content is not what the name says, or cannot be rendered
     */
    public function render(string $contents, string $filename, int $longSide): Imagick
    {
        $image = match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'png' => $this->png($contents),
            'svg' => $this->svg($contents, $longSide),
            default => throw new RuntimeException("No preview for {$filename}."),
        };

        $image->setIteratorIndex(0);
        if (max($image->getImageWidth(), $image->getImageHeight()) > $longSide) {
            $image->thumbnailImage($longSide, $longSide, true);
        }

        return $image;
    }

    private function png(string $contents): Imagick
    {
        if (! str_starts_with($contents, self::PNG_MAGIC)) {
            throw new RuntimeException('Not a PNG file.');
        }
        $image = new Imagick;
        $image->readImageBlob($contents);

        return $image;
    }

    private function svg(string $contents, int $longSide): Imagick
    {
        if (str_starts_with($contents, "\x1f\x8b")) {
            throw new RuntimeException('Compressed SVG is not supported.');
        }
        $safe = $this->sanitizer->sanitize($contents, $longSide);

        $image = new Imagick;
        $image->setBackgroundColor(new ImagickPixel('transparent'));
        $image->setFormat('svg');
        // The sanitised copy starts with "<svg", so ImageMagick reads it as SVG and nothing else.
        $image->readImageBlob($safe);

        return $image;
    }
}
