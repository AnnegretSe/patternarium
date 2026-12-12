<?php

namespace Tests\Support;

use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Imagick;
use ImagickPixel;

/**
 * Generates small but valid PDFs for tests, so no real pattern ever enters the repo.
 * Every page shows the title and its page number; images can be embedded like the
 * product photo on the first page of real instructions.
 */
final class DummyPdf
{
    /** A4 portrait in PDF points. */
    public const A4 = [595.28, 841.89];

    /** US Letter portrait in PDF points. */
    public const LETTER = [612, 792];

    /** A piece of a plotter roll: 84.1 cm wide. */
    public const A0_ROLL = [2384, 8873];

    /** One huge page for a projector. */
    public const PROJECTOR = [12582, 5925];

    /**
     * @param  array{0: float, 1: float}  $pageSize  width and height in points
     * @param  list<array{width: int, height: int, page?: int, encoding?: 'jpeg'|'flate', color?: string}>  $images
     *                                                                                                               drawn at full page width; "jpeg" = DCTDecode, "flate" = raw RGB pixels
     * @param  list<string>  $layers  names of optional content groups (PDF layers)
     * @param  ?array{0: float, 1: float}  $cropTo  a CropBox smaller than the page, like trimmed real files
     * @param  list<array{text: string, size: float, page?: int, rotated?: bool}>  $texts
     *                                                                                     text pieces in their font size; when given they replace the title line
     * @param  ?string  $infoTitle  the title in the document metadata; null = $title, '' = none
     */
    public static function make(string $title = 'Dummy pattern', int $pages = 1, array $pageSize = self::A4, array $images = [], array $layers = [], ?array $cropTo = null, array $texts = [], ?string $infoTitle = null): string
    {
        [$width, $height] = $pageSize;
        $objects = [
            1 => null, // catalog, filled in below
            2 => null, // page tree, filled in below
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $next = 4;

        $layerRefs = [];
        foreach ($layers as $layer) {
            $layerId = $next++;
            $objects[$layerId] = '<< /Type /OCG /Name ('.self::escape($layer).') >>';
            $layerRefs[] = "{$layerId} 0 R";
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R'.($layerRefs
            ? ' /OCProperties << /OCGs ['.implode(' ', $layerRefs).'] /D << /Order ['.implode(' ', $layerRefs).'] >> >>'
            : '').' >>';
        $cropBox = $cropTo ? " /CropBox [0 0 {$cropTo[0]} {$cropTo[1]}]" : '';

        $pageIds = [];
        for ($page = 1; $page <= $pages; $page++) {
            $xobjects = [];
            $drawing = '';
            foreach ($images as $i => $image) {
                if (($image['page'] ?? 1) !== $page) {
                    continue;
                }
                $imageId = $next++;
                $objects[$imageId] = self::imageObject($image);
                $xobjects[] = "/Im{$i} {$imageId} 0 R";
                $drawnHeight = round($width * $image['height'] / $image['width'], 2);
                $drawing .= "q {$width} 0 0 {$drawnHeight} 0 0 cm /Im{$i} Do Q\n";
            }

            if ($texts === []) {
                $text = self::escape($title).' - '.$page.'/'.$pages;
                $stream = $drawing.'BT /F1 24 Tf 50 '.round($height - 80, 2)." Td ({$text}) Tj ET";
            } else {
                $stream = $drawing;
                $y = $height - 60;
                foreach ($texts as $piece) {
                    if (($piece['page'] ?? 1) !== $page) {
                        continue;
                    }
                    $size = $piece['size'];
                    // The size sits in the text matrix with a 1 pt font, as many real files do it.
                    $matrix = ($piece['rotated'] ?? false) ? "0 {$size} -{$size} 0 300 {$y}" : "{$size} 0 0 {$size} 50 {$y}";
                    $stream .= "BT /F1 1 Tf {$matrix} Tm (".self::escape($piece['text']).") Tj ET\n";
                    $y -= $size * 1.6;
                }
            }
            $contentId = $next++;
            $objects[$contentId] = '<< /Length '.strlen($stream).">>\nstream\n{$stream}\nendstream";

            $resources = '/Font << /F1 3 0 R >>'.($xobjects ? ' /XObject << '.implode(' ', $xobjects).' >>' : '');
            $pageId = $next++;
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$width} {$height}]{$cropBox} /Resources << {$resources} >> /Contents {$contentId} 0 R >>";
            $pageIds[] = "{$pageId} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageIds).'] /Count '.$pages.' >>';
        $infoId = $next++;
        $info = $infoTitle ?? $title;
        $objects[$infoId] = '<< '.($info !== '' ? '/Title ('.self::escape($info).') ' : '').'/Producer (Patternarium test suite) >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $size = $infoId + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R /Info {$infoId} 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param  array{0: float, 1: float}  $pageSize
     * @param  list<array{width: int, height: int, page?: int, encoding?: 'jpeg'|'flate', color?: string}>  $images
     */
    public static function upload(string $filename, string $title = 'Dummy pattern', int $pages = 1, array $pageSize = self::A4, array $images = [], array $layers = [], ?array $cropTo = null, array $texts = [], ?string $infoTitle = null): File
    {
        return UploadedFile::fake()->createWithContent($filename, self::make($title, $pages, $pageSize, $images, $layers, $cropTo, $texts, $infoTitle));
    }

    /**
     * @param  array{width: int, height: int, encoding?: 'jpeg'|'flate', color?: string}  $image
     */
    private static function imageObject(array $image): string
    {
        $pixels = new Imagick;
        $pixels->newImage($image['width'], $image['height'], new ImagickPixel($image['color'] ?? '#3f6b60'));

        if (($image['encoding'] ?? 'jpeg') === 'jpeg') {
            $pixels->setImageFormat('jpeg');
            $data = $pixels->getImageBlob();
            $filter = '/DCTDecode';
        } else {
            $pixels->setImageFormat('rgb');
            $pixels->setImageDepth(8);
            $data = gzcompress($pixels->getImageBlob());
            $filter = '/FlateDecode';
        }

        return "<< /Type /XObject /Subtype /Image /Width {$image['width']} /Height {$image['height']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter {$filter} /Length ".strlen($data).">>\nstream\n{$data}\nendstream";
    }

    private static function escape(string $text): string
    {
        return strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }
}
