<?php

namespace App\Collection;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use ZipArchive;

/**
 * Writes the whole collection into one ZIP (layout: App\Collection\CollectionArchive).
 * Used by the export job, `php artisan collection:export` and the automatic backup
 * (App\Collection\Backups). Not final, so tests can put a stand-in in its place.
 */
class CollectionExporter
{
    /**
     * Exports to $path (replaced if it exists) and returns the manifest written into it.
     * The ZIP appears there only when it is complete.
     *
     * @param  (callable(int): void)|null  $progress  receives the progress in percent
     * @return array<string, mixed>
     */
    public function exportTo(string $path, ?callable $progress = null): array
    {
        $progress ??= fn (int $percent) => null;
        File::ensureDirectoryExists(dirname($path));

        $token = Str::random(8);
        $database = "{$path}.{$token}.sqlite.part";
        $partial = "{$path}.{$token}.part";

        try {
            $this->copyDatabase($database);
            $progress(5);

            $zip = new ZipArchive;
            if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException("Cannot create {$partial}");
            }

            $zip->addFile($database, CollectionArchive::DATABASE);
            $files = 0;
            foreach (CollectionArchive::AREAS as $prefix => $diskName) {
                $disk = Storage::disk($diskName);
                foreach ($disk->allFiles() as $file) {
                    $name = $prefix.$file;
                    $zip->addFile($disk->path($file), $name);
                    // PDFs and images hardly shrink; storing them keeps large exports fast.
                    $zip->setCompressionName($name, ZipArchive::CM_STORE);
                    $files++;
                }
            }

            $manifest = $this->manifest($database, $files);
            $zip->addFromString(CollectionArchive::MANIFEST, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            $zip->registerProgressCallback(0.01, fn (float $done) => $progress(5 + (int) floor($done * 94)));
            if (! $zip->close()) {
                throw new RuntimeException("Cannot write {$partial}: ".$zip->getStatusString());
            }

            if (! rename($partial, $path)) {
                throw new RuntimeException("Cannot move the export to {$path}");
            }
            $progress(100);

            return $manifest;
        } finally {
            @unlink($database);
            @unlink($partial);
        }
    }

    /**
     * A consistent copy even while the app keeps writing (VACUUM INTO reads one snapshot),
     * without sessions, cache and queue.
     */
    private function copyDatabase(string $target): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('The collection export needs the SQLite database.');
        }
        $connection->statement('VACUUM INTO ?', [$target]);

        $copy = new PDO('sqlite:'.$target);
        $copy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $copy->exec('PRAGMA journal_mode = DELETE');
        foreach (CollectionArchive::TRANSIENT_TABLES as $table) {
            if (self::hasTable($copy, $table)) {
                $copy->exec("DELETE FROM \"{$table}\"");
            }
        }
        $copy->exec('VACUUM');
    }

    /** @return array<string, mixed> */
    private function manifest(string $database, int $files): array
    {
        $copy = new PDO('sqlite:'.$database);
        $copy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $migrations = $copy->query('SELECT migration FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

        return [
            'format' => CollectionArchive::FORMAT,
            'format_version' => CollectionArchive::FORMAT_VERSION,
            'app' => config('app.name'),
            'app_version' => config('app.version'),
            'exported_at' => now()->toIso8601String(),
            'migration' => end($migrations) ?: null,
            'migrations' => $migrations,
            'patterns' => (int) $copy->query('SELECT COUNT(*) FROM patterns')->fetchColumn(),
            'files' => $files,
        ];
    }

    public static function hasTable(PDO $pdo, string $table): bool
    {
        $statement = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
        $statement->execute([$table]);

        return $statement->fetchColumn() !== false;
    }
}
