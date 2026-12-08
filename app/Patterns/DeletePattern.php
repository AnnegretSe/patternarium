<?php

namespace App\Patterns;

use App\Files\InboxStore;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a pattern for good: its rows (files, images via cascade) and its whole
 * storage folder. No recycle bin; the original folders are the backup (SPEC: Löschen).
 *
 * Option: move the files into the inbox first; images, comments etc. go anyway.
 */
final class DeletePattern
{
    /**
     * @param  bool  $filesToInbox  move the pattern's files into the inbox instead of deleting them
     */
    public function __invoke(Pattern $pattern, bool $filesToInbox = false): void
    {
        if ($filesToInbox) {
            $inbox = app(InboxStore::class);
            foreach ($pattern->files()->get() as $file) {
                $inbox->takeFromPattern($file);
            }
        }

        DB::transaction(function () use ($pattern) {
            $pattern->update(['cover_image_id' => null]);
            $pattern->delete();
        });

        Storage::disk(PatternFile::DISK)->deleteDirectory((string) $pattern->id);
    }
}
