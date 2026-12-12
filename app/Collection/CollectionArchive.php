<?php

namespace App\Collection;

use App\Models\InboxFile;
use App\Models\PatternFile;
use ZipArchive;

/**
 * Layout of a collection export (SPEC: Daten exportieren, importieren und sichern):
 *
 *   manifest.json            info file (format, app version, migrations, date, counts)
 *   database.sqlite          consistent copy of the database
 *   files/patterns/…         storage/app/patterns (files, images, tile images)
 *   files/inbox/…            storage/app/inbox (loose files in the inbox)
 *
 * An import accepts nothing else: every entry is checked against this layout first.
 */
final class CollectionArchive
{
    public const FORMAT = 'patternarium-collection';

    public const FORMAT_VERSION = 1;

    public const MANIFEST = 'manifest.json';

    public const DATABASE = 'database.sqlite';

    /** Folder in the ZIP => storage disk it comes from and goes to. */
    public const AREAS = [
        'files/patterns/' => PatternFile::DISK,
        'files/inbox/' => InboxFile::DISK,
    ];

    /**
     * Tables that belong to the running installation, not to the collection: sessions,
     * cache, queue and password reset tokens. They are emptied in every export and again
     * on import, so no session, cached value or pending job moves to another installation.
     */
    public const TRANSIENT_TABLES = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /**
     * What an entry name stands for, or null if it does not belong into an export.
     *
     * @return array{type: 'manifest'|'database'|'directory'}|array{type: 'file', disk: string, path: string}|null
     */
    public static function classify(string $name): ?array
    {
        if ($name === self::MANIFEST) {
            return ['type' => 'manifest'];
        }
        if ($name === self::DATABASE) {
            return ['type' => 'database'];
        }
        if ($name === 'files/' || array_key_exists($name, self::AREAS)) {
            return ['type' => 'directory'];
        }

        foreach (self::AREAS as $prefix => $disk) {
            if (! str_starts_with($name, $prefix)) {
                continue;
            }
            $relative = substr($name, strlen($prefix));
            $directory = str_ends_with($relative, '/');
            if (! self::isSafeRelativePath($directory ? substr($relative, 0, -1) : $relative)) {
                return null;
            }

            return $directory ? ['type' => 'directory'] : ['type' => 'file', 'disk' => $disk, 'path' => $relative];
        }

        return null;
    }

    /**
     * A relative path that stays inside its folder: no absolute paths, no "..", no empty
     * or "." segments, no backslashes, drive letters or control characters.
     */
    public static function isSafeRelativePath(string $path): bool
    {
        if ($path === '' || strlen($path) > 4096 || preg_match('/[\x00-\x1F\x7F\\\\:]/', $path)) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    /** Symbolic links in a ZIP could point anywhere; an export never contains any. */
    public static function isSymlink(ZipArchive $zip, int $index): bool
    {
        $system = 0;
        $attributes = 0;
        if (! $zip->getExternalAttributesIndex($index, $system, $attributes)) {
            return false;
        }

        return $system === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000;
    }
}
