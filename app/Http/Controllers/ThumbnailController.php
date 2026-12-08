<?php

namespace App\Http\Controllers;

use App\Enums\ThumbnailStatus;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ThumbnailController
{
    public function __invoke(Pattern $pattern): StreamedResponse
    {
        $disk = Storage::disk(PatternFile::DISK);
        abort_unless(
            $pattern->thumbnail_status === ThumbnailStatus::Ready && $disk->exists($pattern->thumbnailPath()),
            404,
        );

        // The URL carries ?v=<timestamp>, so a new thumbnail gets a new URL.
        return $disk->response($pattern->thumbnailPath(), 'thumbnail.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ], 'inline');
    }
}
