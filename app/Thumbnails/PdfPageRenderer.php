<?php

namespace App\Thumbnails;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Imagick;
use RuntimeException;

/**
 * Renders the first page of a PDF with Ghostscript. The resolution is chosen from
 * the page size, so even a huge projector page stays small and fast.
 */
final class PdfPageRenderer
{
    public function __construct(private readonly int $longSide = 800) {}

    /**
     * @param  array{0: float, 1: float}|null  $pageSize  in points, if already known
     */
    public function render(string $pdfPath, ?array $pageSize = null): Imagick
    {
        [$width, $height] = $pageSize ?? [595.28, 841.89];
        $dpi = max(1, min(150, (int) floor($this->longSide * 72 / max($width, $height, 1))));
        $output = tempnam(sys_get_temp_dir(), 'page').'.png';

        try {
            $result = Process::timeout(120)->run([
                config('patterns.ghostscript', 'gs'),
                '-dSAFER', '-dBATCH', '-dNOPAUSE', '-dQUIET',
                '-sDEVICE=png16m', '-dTextAlphaBits=4', '-dGraphicsAlphaBits=4',
                '-dFirstPage=1', '-dLastPage=1',
                "-r{$dpi}",
                '-sOutputFile='.$output,
                $pdfPath,
            ]);

            if ($result->failed() || ! is_file($output) || filesize($output) === 0) {
                throw new RuntimeException('Ghostscript could not render the first page: '.trim($result->errorOutput()));
            }

            $image = new Imagick;
            $image->readImage($output);

            return $image;
        } finally {
            File::delete($output);
        }
    }
}
