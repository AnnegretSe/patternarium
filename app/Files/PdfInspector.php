<?php

namespace App\Files;

use App\Enums\PaperFormat;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Looks into a PDF for what its name does not tell (ticket 24):
 *
 * - paper format from the size of the first page (the CropBox if there is one): a side of
 *   about 84.1 cm is a plotter roll or A0 sheet; a page wider than that on both sides is
 *   for a projector; small pages are A4 or US Letter by their aspect ratio, which also
 *   works for trimmed pages (A4 539 × 785 pt, Letter 555 × 735 pt);
 * - "has layers" when several layers (optional content groups) are named like sizes
 *   (34, 36 … or XS–XL); names like "Layer1", "Ebene 1" or "019" do not count.
 *
 * Anything it cannot read gives null, and the filename rules apply as before.
 */
final class PdfInspector
{
    /** 84.1 cm in points (1 pt = 1/72 inch). */
    private const A0_WIDTH = 2384;

    /** ± 1.5 cm. */
    private const A0_TOLERANCE = 43;

    /** Pages up to this size (long side, about 35 cm) are printed at home. */
    private const HOME_PRINT_MAX = 1000;

    /**
     * @param  array{max_mb: int|float, min_size_layers: int, letter_sizes: list<string>, size_prefixes: list<string>}  $config
     */
    public function __construct(private readonly array $config) {}

    public function inspect(string $path): ?PdfFacts
    {
        if (! is_file($path) || filesize($path) > $this->config['max_mb'] * 1024 * 1024 || ! $this->looksLikePdf($path)) {
            return null;
        }

        try {
            $config = new Config;
            $config->setRetainImageContent(false);
            $document = (new Parser([], $config))->parseFile($path);

            $page = $document->getPages()[0] ?? null;
            $format = null;
            if ($page !== null) {
                $details = $page->getDetails();
                $box = self::box($details['CropBox'] ?? null) ?? self::box($details['MediaBox'] ?? null);
                $format = $box ? self::formatFor($box[0], $box[1]) : null;
            }

            $names = [];
            foreach ($document->getObjectsByType('OCG') as $group) {
                $names[] = (string) $group->get('Name')?->getContent();
            }
        } catch (Throwable) {
            return null;
        }

        return new PdfFacts($format, $this->sizeLayerCount($names) >= $this->config['min_size_layers']);
    }

    /** The paper format for a page of this size in points, or null when it fits none. */
    public static function formatFor(float $width, float $height): ?PaperFormat
    {
        [$short, $long] = $width < $height ? [$width, $height] : [$height, $width];
        if ($short <= 0) {
            return null;
        }
        $isA0Width = fn (float $side) => abs($side - self::A0_WIDTH) <= self::A0_TOLERANCE;

        if ($isA0Width($short) || ($isA0Width($long) && $short > self::HOME_PRINT_MAX)) {
            return PaperFormat::A0;
        }
        if ($short > self::A0_WIDTH + self::A0_TOLERANCE) {
            return PaperFormat::Projector;
        }
        if ($long <= self::HOME_PRINT_MAX) {
            $ratio = $long / $short;
            // A4 is 1.414, US Letter 1.294; trimmed pages stay close to that.
            if ($ratio >= 1.37 && $ratio <= 1.5) {
                return PaperFormat::A4;
            }
            if ($ratio >= 1.24 && $ratio < 1.37) {
                return PaperFormat::UsLetter;
            }
        }

        return null;
    }

    /** @param  list<string>  $names */
    public function sizeLayerCount(array $names): int
    {
        $prefixes = implode('|', array_map(fn (string $p) => preg_quote($p, '/'), $this->config['size_prefixes']));
        $sizes = [];
        foreach ($names as $name) {
            $name = mb_strtolower(trim($name));
            $name = trim(preg_replace('/^(?:'.$prefixes.')\.?\s+/u', '', $name) ?? $name);
            $isNumber = preg_match('/^[1-9]\d{1,2}(?:\s*[\/-]\s*[1-9]\d{1,2})?$/', $name) === 1;
            if ($isNumber || in_array($name, $this->config['letter_sizes'], true)) {
                $sizes[$name] = true;
            }
        }

        return count($sizes);
    }

    /** @return ?array{0: float, 1: float} width and height of a [x1 y1 x2 y2] box */
    private static function box(mixed $box): ?array
    {
        if (! is_array($box) || count($box) < 4) {
            return null;
        }
        [$x1, $y1, $x2, $y2] = array_map('floatval', array_values($box));

        return [abs($x2 - $x1), abs($y2 - $y1)];
    }

    private function looksLikePdf(string $path): bool
    {
        $head = (string) file_get_contents($path, false, null, 0, 1024);

        return str_contains($head, '%PDF-');
    }
}
