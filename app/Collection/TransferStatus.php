<?php

namespace App\Collection;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * State of the latest export or import running in the background. It lives in a small
 * JSON file (storage/app/private/collection/{export,import,backup}.json), not in the database:
 * an import swaps the database, and the page must still learn how it ended.
 */
final class TransferStatus
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    /** A job that has not reported for this long died with its worker. */
    private const STALE_AFTER_HOURS = 6;

    private function __construct(private readonly string $kind) {}

    public static function export(): self
    {
        return new self('export');
    }

    public static function import(): self
    {
        return new self('import');
    }

    /** Ticket 05: the automatic backup, run by the scheduler. */
    public static function backup(): self
    {
        return new self('backup');
    }

    /**
     * Export, import and backup never run at the same time: an import replaces what the
     * other two read. Returns the kind that is busy ('export', 'import', 'backup'), if any.
     */
    public static function busy(string ...$except): ?string
    {
        foreach (['export', 'import', 'backup'] as $kind) {
            if (! in_array($kind, $except, true) && (new self($kind))->isBusy()) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * @return array{state: string, percent: int, updated_at: int, file?: string, reason?: string, replace?: array<string, string|int>, patterns?: int}|null
     */
    public function get(): ?array
    {
        if (! $this->disk()->exists($this->path())) {
            return null;
        }
        $status = json_decode((string) $this->disk()->get($this->path()), true);
        if (! is_array($status) || ! isset($status['state'], $status['updated_at'])) {
            return null;
        }

        $busy = in_array($status['state'], [self::QUEUED, self::RUNNING], true);
        if ($busy && $status['updated_at'] < now()->subHours(self::STALE_AFTER_HOURS)->getTimestamp()) {
            return ['state' => self::FAILED, 'percent' => 0, 'updated_at' => $status['updated_at'], 'reason' => 'stale'];
        }

        return $status + ['percent' => 0];
    }

    public function state(): ?string
    {
        return $this->get()['state'] ?? null;
    }

    public function isBusy(): bool
    {
        return in_array($this->state(), [self::QUEUED, self::RUNNING], true);
    }

    public function queued(): void
    {
        $this->put(['state' => self::QUEUED, 'percent' => 0]);
    }

    public function running(int $percent): void
    {
        $this->put(['state' => self::RUNNING, 'percent' => max(0, min(100, $percent))]);
    }

    /** @param  array<string, mixed>  $details */
    public function done(array $details = []): void
    {
        $this->put(['state' => self::DONE, 'percent' => 100] + $details);
    }

    /** @param  array<string, string|int>  $replace */
    public function failed(string $reason, array $replace = []): void
    {
        $this->put(['state' => self::FAILED, 'percent' => 0, 'reason' => $reason, 'replace' => $replace]);
    }

    public function clear(): void
    {
        $this->disk()->delete($this->path());
    }

    /** @param  array<string, mixed>  $status */
    private function put(array $status): void
    {
        $this->disk()->put($this->path(), json_encode($status + ['updated_at' => now()->getTimestamp()], JSON_THROW_ON_ERROR));
    }

    private function path(): string
    {
        return "collection/{$this->kind}.json";
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
