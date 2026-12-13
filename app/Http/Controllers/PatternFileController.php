<?php

namespace App\Http\Controllers;

use App\Files\PdfCheck;
use App\Models\PatternFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The only way pattern files leave the storage: they never sit in the public folder.
 */
class PatternFileController
{
    /** Headers for every file download: nothing in a downloaded file may run in the app's origin. */
    public const SAFE_DOWNLOAD_HEADERS = [
        'Content-Security-Policy' => 'sandbox',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * Always as an attachment. SVG may contain scripts (release 3): the sandbox and nosniff
     * headers keep anything from running even if a browser opened it anyway.
     */
    public function download(PatternFile $patternFile): StreamedResponse
    {
        $disk = $this->diskWith($patternFile);

        return $disk->download($patternFile->storage_path, $patternFile->original_name, self::SAFE_DOWNLOAD_HEADERS);
    }

    /**
     * Serves a PDF for the in-browser viewer. Only real PDFs: a file that is merely
     * named .pdf must not be rendered by the browser as something else.
     */
    public function inline(PatternFile $patternFile): StreamedResponse
    {
        $disk = $this->diskWith($patternFile);
        abort_unless(self::isPdf($disk, $patternFile), 404);

        return $disk->response($patternFile->storage_path, $patternFile->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Release 3: the rendered preview of a motif ("grid" or "large"), a PNG made by the
     * thumbnail job. The SVG itself is never served inline.
     */
    public function motifPreview(PatternFile $patternFile, string $size): StreamedResponse
    {
        abort_unless(array_key_exists($size, PatternFile::MOTIF_PREVIEW_SIZES), 404);
        $disk = Storage::disk(PatternFile::DISK);
        $path = $patternFile->motifPreviewPath($size);
        abort_unless($disk->exists($path), 404);

        // The URL carries ?v=<timestamp> of the tile image, so a new preview gets a new URL.
        return $disk->response($path, pathinfo($patternFile->original_name, PATHINFO_FILENAME).'.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            ...self::SAFE_DOWNLOAD_HEADERS,
        ], 'inline');
    }

    public static function isPdf(Filesystem $disk, PatternFile $patternFile): bool
    {
        return PdfCheck::isPdf($disk, $patternFile->storage_path, $patternFile->original_name);
    }

    private function diskWith(PatternFile $patternFile): Filesystem
    {
        $disk = Storage::disk(PatternFile::DISK);
        abort_unless($disk->exists($patternFile->storage_path), 404);

        return $disk;
    }
}
