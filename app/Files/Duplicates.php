<?php

namespace App\Files;

use App\Models\InboxFile;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Collection;

/**
 * Where else a file with the same content (SHA-256) already lives: in patterns or in the
 * inbox. Warns, never blocks (SPEC: Dubletten außerhalb des Ordner-Imports).
 */
final class Duplicates
{
    /**
     * @return Collection<int, Pattern> patterns holding a file with this checksum
     */
    public function patternsWith(string $checksum, ?int $exceptPatternId = null): Collection
    {
        return Pattern::query()
            ->whereIn('id', PatternFile::where('checksum_sha256', $checksum)->select('pattern_id'))
            ->when($exceptPatternId, fn ($query) => $query->whereKeyNot($exceptPatternId))
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, InboxFile> inbox files with this checksum
     */
    public function inboxFilesWith(string $checksum, ?int $exceptInboxFileId = null): Collection
    {
        return InboxFile::query()
            ->where('checksum_sha256', $checksum)
            ->when($exceptInboxFileId, fn ($query) => $query->whereKeyNot($exceptInboxFileId))
            ->orderBy('id')
            ->get();
    }
}
