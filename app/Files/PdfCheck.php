<?php

namespace App\Files;

use Illuminate\Contracts\Filesystem\Filesystem;

/** Whether a stored file is really a PDF: by its name and by its first bytes. */
final class PdfCheck
{
    public static function isPdf(Filesystem $disk, string $path, string $originalName): bool
    {
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf' || ! $disk->exists($path)) {
            return false;
        }

        $stream = $disk->readStream($path);
        $head = (string) fread($stream, 1024);
        fclose($stream);

        // The PDF header may follow a few bytes of junk, but must be within the first 1024 bytes.
        return str_contains($head, '%PDF-');
    }
}
