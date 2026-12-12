<?php

namespace App\Http\Controllers;

use App\Models\InboxFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves inbox files; they never live in the public folder. */
class InboxFileController extends Controller
{
    public function download(InboxFile $inboxFile): StreamedResponse
    {
        $disk = Storage::disk(InboxFile::DISK);
        abort_unless($disk->exists($inboxFile->storage_path), 404);

        // SVG may contain scripts (release 3): see PatternFileController::download().
        return $disk->download($inboxFile->storage_path, $inboxFile->original_name, PatternFileController::SAFE_DOWNLOAD_HEADERS);
    }

    public function inline(InboxFile $inboxFile): StreamedResponse
    {
        abort_unless($inboxFile->isPdf(), 404);

        return Storage::disk(InboxFile::DISK)->response($inboxFile->storage_path, $inboxFile->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
