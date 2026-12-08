<?php

namespace App\Http\Controllers;

use App\Files\PatternImageStore;
use App\Models\PatternFile;
use App\Models\PatternImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatternImageController
{
    /** "tile" and "large" are resized previews; "original" downloads the uploaded file. */
    public function __invoke(PatternImage $image, string $size, PatternImageStore $images): StreamedResponse
    {
        $disk = Storage::disk(PatternFile::DISK);
        abort_unless($disk->exists($image->storage_path), 404);

        if ($size === 'original') {
            return $disk->download($image->storage_path, $image->original_name);
        }
        abort_unless(array_key_exists($size, PatternImage::SIZES), 404);

        return $disk->response($images->preview($image, $size), $image->original_name, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
