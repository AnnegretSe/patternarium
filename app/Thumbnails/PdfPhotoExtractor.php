<?php

namespace App\Thumbnails;

use Imagick;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Page;
use Smalot\PdfParser\XObject\Form;
use Smalot\PdfParser\XObject\Image;
use Throwable;

/**
 * Finds the product photo in instructions: the largest embedded image on the first
 * pages. Reads no text, so it works for any language. Logos and symbols are too
 * small, banners too narrow to count.
 */
final class PdfPhotoExtractor
{
    public function __construct(
        private readonly int $pages = 2,
        private readonly int $minShortSide = 400,
        private readonly float $maxAspectRatio = 3.0,
    ) {}

    public function extract(Document $pdf): ?Imagick
    {
        $candidates = [];
        foreach (array_slice($pdf->getPages(), 0, $this->pages) as $page) {
            $this->collect($page, $candidates);
        }

        // Largest first; the same image object may be listed under several names.
        usort($candidates, fn (array $a, array $b) => $b['area'] <=> $a['area']);

        foreach ($candidates as $candidate) {
            $image = $this->decode($candidate['image'], $candidate['width'], $candidate['height']);
            if ($image !== null) {
                return $image;
            }
        }

        return null;
    }

    /**
     * @param  list<array{image: Image, width: int, height: int, area: int}>  $candidates
     */
    private function collect(Page $page, array &$candidates, int $depth = 0): void
    {
        foreach ($page->getXObjects() as $xobject) {
            if ($xobject instanceof Form && $depth < 2) {
                $this->collect($xobject, $candidates, $depth + 1);

                continue;
            }
            if (! $xobject instanceof Image) {
                continue;
            }

            $details = $xobject->getDetails();
            $width = (int) ($details['Width'] ?? 0);
            $height = (int) ($details['Height'] ?? 0);
            $short = min($width, $height);
            if ($short < $this->minShortSide || max($width, $height) / $short > $this->maxAspectRatio) {
                continue;
            }

            $candidates[] = ['image' => $xobject, 'width' => $width, 'height' => $height, 'area' => $width * $height];
        }
    }

    private function decode(Image $image, int $width, int $height): ?Imagick
    {
        $details = $image->getDetails();
        $filters = (array) ($details['Filter'] ?? []);
        $lastFilter = end($filters) ?: null;

        try {
            // pdfparser undoes FlateDecode; JPEG and JPEG 2000 data stay encoded.
            if ($lastFilter === 'DCTDecode' || $lastFilter === 'JPXDecode') {
                $result = new Imagick;
                $result->readImageBlob($image->getContent());

                return $result;
            }

            if ($lastFilter !== null && $lastFilter !== 'FlateDecode') {
                return null; // e.g. CCITT or JBIG2: scans and line art, not photos
            }
            if ((int) ($details['BitsPerComponent'] ?? 0) !== 8 || isset($details['DecodeParms'])) {
                return null;
            }

            $format = match ($this->components($details['ColorSpace'] ?? null)) {
                1 => 'gray',
                3 => 'rgb',
                4 => 'cmyk',
                default => null,
            };
            $data = $image->getContent();
            $channels = ['gray' => 1, 'rgb' => 3, 'cmyk' => 4][$format] ?? 0;
            if ($format === null || strlen($data) !== $width * $height * $channels) {
                return null;
            }

            $result = new Imagick;
            $result->setSize($width, $height);
            $result->setFormat($format);
            $result->setOption('depth', '8');
            $result->readImageBlob($data);

            return $result;
        } catch (Throwable) {
            return null;
        }
    }

    /** Number of colour components, or null if the colour space is not a plain one. */
    private function components(mixed $colorSpace): ?int
    {
        if (is_array($colorSpace)) {
            // [/ICCBased << /N 3 >>]
            if (($colorSpace[0] ?? null) === 'ICCBased') {
                return isset($colorSpace[1]['N']) ? (int) $colorSpace[1]['N'] : null;
            }

            return null;
        }

        return match ($colorSpace) {
            'DeviceGray' => 1,
            'DeviceRGB' => 3,
            'DeviceCMYK' => 4,
            default => null,
        };
    }
}
