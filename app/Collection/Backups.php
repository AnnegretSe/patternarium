<?php

namespace App\Collection;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The automatic backup (release 3, ticket 05; SPEC: Daten exportieren, importieren und
 * sichern). A backup is an ordinary collection export (App\Collection\CollectionExporter)
 * in storage/app/backups/, named after the time it was started, so the names sort by age.
 *
 * Only complete backups count: the exporter puts the ZIP in place only when it is done,
 * and anything not named like a backup is ignored. The oldest ones beyond the number to
 * keep are removed only after a new backup has succeeded.
 */
final class Backups
{
    public const DISK = 'backups';

    private const PREFIX = 'patternarium-backup-';

    private const NAME_PATTERN = '/^patternarium-backup-(\d{4}-\d{2}-\d{2}-\d{6})\.zip$/';

    /**
     * The scheduler checks every hour. A backup counts as due a little before its full
     * interval, so a daily backup keeps its hour instead of slipping by one every day.
     */
    private const DUE_MARGIN_MINUTES = 60;

    public function __construct(private readonly CollectionExporter $exporter) {}

    /**
     * Complete backups, newest first.
     *
     * @return list<array{name: string, size: int, created_at: CarbonImmutable}>
     */
    public function all(): array
    {
        $backups = [];
        foreach ($this->disk()->files() as $file) {
            $createdAt = self::createdAt($file);
            if ($createdAt !== null) {
                $backups[] = ['name' => $file, 'size' => $this->disk()->size($file), 'created_at' => $createdAt];
            }
        }
        usort($backups, fn (array $a, array $b) => strcmp($b['name'], $a['name']));

        return $backups;
    }

    /** Absolute path of a complete backup, or null for anything else. */
    public function path(string $name): ?string
    {
        if (self::createdAt($name) === null || ! $this->disk()->exists($name)) {
            return null;
        }

        return $this->disk()->path($name);
    }

    /** Whether the scheduler should take a backup now, according to the settings. */
    public function isDue(): bool
    {
        $interval = BackupSettings::frequency()->interval();
        if ($interval === null) {
            return false;
        }

        $latest = $this->all()[0]['created_at'] ?? null;

        return $latest === null
            || $latest->add($interval)->subMinutes(self::DUE_MARGIN_MINUTES)->lessThanOrEqualTo(now());
    }

    /**
     * Takes a backup now and then removes the oldest ones beyond the number to keep.
     * Returns the file name, or null if an export, import or backup is running already.
     * A failed backup leaves the existing ones untouched and is reported in the status.
     */
    public function run(): ?string
    {
        if (TransferStatus::busy() !== null) {
            return null;
        }

        $status = TransferStatus::backup();
        $status->running(0);

        try {
            $this->removeLeftovers();
            $name = self::PREFIX.now()->format('Y-m-d-His').'.zip';
            $this->exporter->exportTo($this->disk()->path($name), fn (int $percent) => $status->running($percent));
        } catch (Throwable $error) {
            $status->failed('failed');

            throw $error;
        }

        $this->prune(BackupSettings::keep());
        $status->done(['file' => $name]);

        return $name;
    }

    /** Keeps the newest $keep backups and removes the older ones. */
    public function prune(int $keep): void
    {
        foreach (array_slice($this->all(), max(1, $keep)) as $backup) {
            $this->disk()->delete($backup['name']);
        }
    }

    /** Pieces of a backup whose process was killed (the exporter cleans up otherwise). */
    private function removeLeftovers(): void
    {
        foreach ($this->disk()->files() as $file) {
            if (str_starts_with($file, self::PREFIX) && str_ends_with($file, '.part')) {
                $this->disk()->delete($file);
            }
        }
    }

    private static function createdAt(string $name): ?CarbonImmutable
    {
        if (! preg_match(self::NAME_PATTERN, $name, $match)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d-His', $match[1]) ?: null;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
