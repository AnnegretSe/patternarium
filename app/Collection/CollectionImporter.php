<?php

namespace App\Collection;

use App\Enums\ThumbnailStatus;
use App\Models\Pattern;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use Throwable;
use ZipArchive;

/**
 * Brings a collection export (App\Collection\CollectionArchive) into an empty installation.
 * Used by the import job and `php artisan collection:import`.
 *
 * Nothing is touched before everything has been checked: the ZIP may only hold the
 * expected entries (no "..", no absolute paths, no links), the info file must be an
 * export of this app, not of a newer version, and the database must be intact. The
 * database is migrated as a copy; only then the files are unpacked and the database file
 * is swapped. If anything fails, the files and the database are put back as they were.
 */
final class CollectionImporter
{
    /** Temporary connection on the unpacked copy while it is checked and migrated. */
    private const CONNECTION = 'collection_import';

    private const MAX_MANIFEST_BYTES = 1024 * 1024;

    private const REQUIRED_TABLES = ['migrations', 'patterns', 'users'];

    /**
     * @param  (callable(int): void)|null  $progress  receives the progress in percent
     * @return array<string, mixed> the manifest of the imported export
     *
     * @throws CollectionImportFailed with the installation unchanged
     */
    public function import(string $zipPath, ?callable $progress = null): array
    {
        $progress ??= fn (int $percent) => null;
        $this->ensureEmpty();
        $target = $this->databasePath();

        $zip = new ZipArchive;
        if (! is_file($zipPath) || $zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new CollectionImportFailed('not_a_zip');
        }

        $work = Storage::disk('local')->path('collection/import-'.Str::uuid());
        File::ensureDirectoryExists($work);

        try {
            $entries = $this->readEntries($zip);
            $manifest = $this->readManifest($zip, $entries['manifest']);
            $this->ensureSpace($work, $target, $entries['bytes'], (int) $zip->statIndex($entries['database'])['size']);
            $progress(5);

            $database = "{$work}/".CollectionArchive::DATABASE;
            $this->extract($zip, $entries['database'], $database);
            $this->prepareDatabase($database);
            $progress(15);

            $this->ensureEmpty();
            $this->swapIn($zip, $entries['files'], $database, $target, $work, fn (int $percent) => $progress(15 + (int) floor($percent * 0.84)));
        } catch (CollectionImportFailed $failure) {
            throw $failure;
        } catch (Throwable $error) {
            report($error);

            throw new CollectionImportFailed('unexpected', previous: $error);
        } finally {
            $zip->close();
            File::deleteDirectory($work);
        }

        $this->afterImport();
        $progress(100);

        return $manifest;
    }

    private function ensureEmpty(): void
    {
        if (! CollectionState::isEmpty()) {
            throw new CollectionImportFailed('not_empty');
        }
    }

    /** The SQLite file the app runs on; an in-memory database cannot be replaced. */
    private function databasePath(): string
    {
        $connection = DB::connection();
        $path = (string) $connection->getConfig('database');
        if ($connection->getDriverName() !== 'sqlite' || $path === ':memory:' || ! is_file($path)) {
            throw new CollectionImportFailed('unsupported_database');
        }

        return $path;
    }

    /**
     * Checks every entry against the layout of an export.
     *
     * @return array{manifest: int, database: int, files: list<array{index: int, disk: string, path: string, size: int}>, bytes: int}
     */
    private function readEntries(ZipArchive $zip): array
    {
        $manifest = $database = null;
        $files = [];
        $bytes = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            if ($stat === false) {
                throw new CollectionImportFailed('broken_archive');
            }
            $name = (string) $stat['name'];
            $entry = CollectionArchive::classify($name);
            if ($entry === null || CollectionArchive::isSymlink($zip, $index) || ($stat['encryption_method'] ?? 0) !== ZipArchive::EM_NONE) {
                throw new CollectionImportFailed('unexpected_entry', ['name' => Str::limit($name, 120)]);
            }

            $bytes += (int) $stat['size'];
            match ($entry['type']) {
                'manifest' => $manifest = $index,
                'database' => $database = $index,
                'file' => $files[] = ['index' => $index, 'disk' => $entry['disk'], 'path' => $entry['path'], 'size' => (int) $stat['size']],
                'directory' => null,
            };
        }

        if ($manifest === null || $database === null) {
            throw new CollectionImportFailed('not_an_export');
        }

        return ['manifest' => $manifest, 'database' => $database, 'files' => $files, 'bytes' => $bytes];
    }

    /** @return array<string, mixed> */
    private function readManifest(ZipArchive $zip, int $index): array
    {
        if ((int) $zip->statIndex($index)['size'] > self::MAX_MANIFEST_BYTES) {
            throw new CollectionImportFailed('not_an_export');
        }
        $manifest = json_decode((string) $zip->getFromIndex($index), true);
        if (! is_array($manifest) || ($manifest['format'] ?? null) !== CollectionArchive::FORMAT
            || ! is_int($manifest['format_version'] ?? null) || ! is_array($manifest['migrations'] ?? null)) {
            throw new CollectionImportFailed('not_an_export');
        }
        if ($manifest['format_version'] > CollectionArchive::FORMAT_VERSION) {
            throw new CollectionImportFailed('newer_version', ['version' => (string) ($manifest['app_version'] ?? '?')]);
        }
        $this->ensureKnownMigrations($manifest['migrations'], (string) ($manifest['app_version'] ?? '?'));

        return $manifest;
    }

    /**
     * An export of a newer version knows migrations this app does not; its database cannot
     * be used here. Older exports are fine: the missing migrations run after the import.
     *
     * @param  array<mixed>  $migrations
     */
    private function ensureKnownMigrations(array $migrations, string $version): void
    {
        $known = array_keys(app('migrator')->getMigrationFiles(database_path('migrations')));
        foreach ($migrations as $migration) {
            if (! is_string($migration)) {
                throw new CollectionImportFailed('not_an_export');
            }
            if (! in_array($migration, $known, true)) {
                throw new CollectionImportFailed('newer_version', ['version' => $version]);
            }
        }
    }

    /** Room for the unpacked files and database, and for one more copy of the database next to the live one. */
    private function ensureSpace(string $work, string $database, int $bytes, int $databaseBytes): void
    {
        $free = @disk_free_space($work);
        $freeNextToDatabase = @disk_free_space(dirname($database));
        if (($free !== false && $free < $bytes) || ($freeNextToDatabase !== false && $freeNextToDatabase < $databaseBytes)) {
            throw new CollectionImportFailed('no_space');
        }
    }

    /**
     * Opens the unpacked database, checks it and migrates it to this version, all on the
     * copy. Sessions, cache, queue and "remember me" tokens of the old installation go.
     */
    private function prepareDatabase(string $path): void
    {
        try {
            $copy = new PDO('sqlite:'.$path);
            $copy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                throw new CollectionImportFailed('broken_database');
            }
            foreach (self::REQUIRED_TABLES as $table) {
                if (! CollectionExporter::hasTable($copy, $table)) {
                    throw new CollectionImportFailed('broken_database');
                }
            }
            $this->ensureKnownMigrations($copy->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN), '?');
            $copy->exec('PRAGMA journal_mode = DELETE');
        } catch (PDOException $error) {
            throw new CollectionImportFailed('broken_database', previous: $error);
        } finally {
            $copy = null;
        }

        config(['database.connections.'.self::CONNECTION => [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        try {
            if (Artisan::call('migrate', ['--database' => self::CONNECTION, '--force' => true]) !== 0) {
                throw new CollectionImportFailed('migration_failed');
            }

            $connection = DB::connection(self::CONNECTION);
            foreach (CollectionArchive::TRANSIENT_TABLES as $table) {
                if ($connection->getSchemaBuilder()->hasTable($table)) {
                    $connection->table($table)->delete();
                }
            }
            $connection->table('users')->update(['remember_token' => null]);
        } catch (CollectionImportFailed $failure) {
            throw $failure;
        } catch (Throwable $error) {
            throw new CollectionImportFailed('migration_failed', previous: $error);
        } finally {
            DB::purge(self::CONNECTION);
        }
    }

    /**
     * Unpacks the files and swaps the database file. Whatever lay in the file folders
     * before (leftovers without a pattern) is set aside and removed only on success.
     *
     * @param  list<array{index: int, disk: string, path: string, size: int}>  $files
     * @param  callable(int): void  $progress
     */
    private function swapIn(ZipArchive $zip, array $files, string $database, string $target, string $work, callable $progress): void
    {
        $aside = [];
        $previous = null;

        try {
            foreach (array_unique(CollectionArchive::AREAS) as $disk) {
                $aside[$disk] = "{$work}/previous/{$disk}";
                $this->moveContents(Storage::disk($disk)->path(''), $aside[$disk]);
            }

            $total = max(1, array_sum(array_column($files, 'size')));
            $done = 0;
            foreach ($files as $file) {
                $this->extract($zip, $file['index'], Storage::disk($file['disk'])->path($file['path']));
                $done += $file['size'];
                $progress((int) floor($done / $total * 95));
            }

            $previous = $this->replaceDatabase($database, $target);
            $progress(100);
        } catch (Throwable $error) {
            if ($previous !== null) {
                $this->restoreDatabase($previous, $target);
            }
            foreach ($aside as $disk => $directory) {
                $root = Storage::disk($disk)->path('');
                File::cleanDirectory($root);
                $this->moveContents($directory, $root);
            }

            throw $error;
        }

        foreach ([$previous, "{$previous}-wal", "{$previous}-shm"] as $file) {
            @unlink($file);
        }
    }

    /**
     * Puts the prepared database in place of the live one. The copy lands next to it
     * first, so the swap itself is a rename on the same file system.
     *
     * @return string where the previous database file now is
     */
    private function replaceDatabase(string $database, string $target): string
    {
        $incoming = "{$target}.importing";
        if (! @copy($database, $incoming)) {
            @unlink($incoming);
            throw new CollectionImportFailed('no_space');
        }

        $connection = DB::connection();
        if (strtolower((string) $connection->selectOne('PRAGMA journal_mode')->journal_mode) === 'wal') {
            $connection->statement('PRAGMA wal_checkpoint(TRUNCATE)');
        }
        DB::purge();

        $previous = "{$target}.before-import";
        foreach (['', '-wal', '-shm'] as $suffix) {
            if (file_exists($target.$suffix)) {
                rename($target.$suffix, $previous.$suffix);
            }
        }
        if (! rename($incoming, $target)) {
            $this->restoreDatabase($previous, $target);
            throw new CollectionImportFailed('unexpected');
        }

        return $previous;
    }

    private function restoreDatabase(string $previous, string $target): void
    {
        DB::purge();
        foreach (['', '-wal', '-shm'] as $suffix) {
            @unlink($target.$suffix);
            if (file_exists($previous.$suffix)) {
                rename($previous.$suffix, $target.$suffix);
            }
        }
        @unlink("{$target}.importing");
    }

    /** Writes one entry to $target, which must not exist yet, and checks its size. */
    private function extract(ZipArchive $zip, int $index, string $target): void
    {
        $size = (int) $zip->statIndex($index)['size'];
        File::ensureDirectoryExists(dirname($target));

        $in = $zip->getStreamIndex($index);
        $out = @fopen($target, 'xb');
        if ($in === false || $out === false) {
            throw new CollectionImportFailed('broken_archive');
        }
        try {
            $written = stream_copy_to_stream($in, $out, $size + 1);
        } finally {
            fclose($in);
            fclose($out);
        }
        if ($written !== $size) {
            throw new CollectionImportFailed('broken_archive');
        }
    }

    /** Moves everything inside $from (hidden entries too) into $to: renamed where possible, else copied. */
    private function moveContents(string $from, string $to): void
    {
        File::ensureDirectoryExists($to);
        foreach (array_diff(scandir($from) ?: [], ['.', '..']) as $name) {
            $source = "{$from}/{$name}";
            $destination = "{$to}/{$name}";
            if (@rename($source, $destination)) {
                continue;
            }
            $copied = is_dir($source)
                ? File::copyDirectory($source, $destination) && File::deleteDirectory($source)
                : copy($source, $destination) && unlink($source);
            if (! $copied) {
                throw new CollectionImportFailed('unexpected');
            }
        }
    }

    /**
     * The imported database is live. Tile images still waiting in the old installation's
     * queue are queued again here.
     */
    private function afterImport(): void
    {
        try {
            $thumbnails = app(ThumbnailGenerator::class);
            Pattern::query()->where('thumbnail_status', ThumbnailStatus::Pending)->lazyById()
                ->each(fn (Pattern $pattern) => $thumbnails->queue($pattern));
        } catch (Throwable $error) {
            report($error);
        }
    }
}
