<?php

namespace App\Collection;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Export ZIPs made in the browser wait in storage/app/private/exports/ (never public,
 * downloaded only through App\Http\Controllers\CollectionExportController). Only the
 * newest one is kept, and it is removed after a day: an export can be as large as the
 * whole collection.
 */
final class ExportFiles
{
    public const DIRECTORY = 'exports';

    public const KEEP_HOURS = 24;

    private const NAME_PATTERN = '/^patternarium-export-\d{4}-\d{2}-\d{2}-\d{6}\.zip$/';

    /** Absolute path for a new export, named after the current time. */
    public function newPath(): string
    {
        $this->disk()->makeDirectory(self::DIRECTORY);

        return $this->disk()->path(self::DIRECTORY.'/'.self::fileName());
    }

    /** File name of an export taken now, e.g. for the artisan command. */
    public static function fileName(): string
    {
        return 'patternarium-export-'.now()->format('Y-m-d-His').'.zip';
    }

    /** Absolute path of a finished export, or null for anything else. */
    public function path(string $name): ?string
    {
        if (! preg_match(self::NAME_PATTERN, $name) || ! $this->disk()->exists(self::DIRECTORY.'/'.$name)) {
            return null;
        }

        return $this->disk()->path(self::DIRECTORY.'/'.$name);
    }

    /** Removes every export except $keep, e.g. after a new one is finished. */
    public function keepOnly(string $keep): void
    {
        foreach ($this->disk()->files(self::DIRECTORY) as $file) {
            if (basename($file) !== $keep) {
                $this->disk()->delete($file);
            }
        }
    }

    /** Removes exports (and pieces of failed ones) older than a day. */
    public function cleanup(): void
    {
        $limit = now()->subHours(self::KEEP_HOURS)->getTimestamp();

        foreach ($this->disk()->files(self::DIRECTORY) as $file) {
            if ($this->disk()->lastModified($file) < $limit) {
                $this->disk()->delete($file);
            }
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
