<?php

namespace App\Collection;

use App\Enums\BackupFrequency;
use Illuminate\Support\Facades\DB;

/**
 * Settings of the automatic backup (release 3, ticket 05). They belong to the
 * installation, not to a person, so they live in the app_settings table like the login
 * switch. Only the managing person changes them.
 */
final class BackupSettings
{
    public const DEFAULT_KEEP = 2;

    public const MAX_KEEP = 99;

    private const FREQUENCY = 'backup_frequency';

    private const KEEP = 'backup_keep';

    public static function frequency(): BackupFrequency
    {
        return BackupFrequency::tryFrom((string) self::read(self::FREQUENCY)) ?? BackupFrequency::Off;
    }

    /** How many backups are kept (the newest ones). */
    public static function keep(): int
    {
        $keep = (int) self::read(self::KEEP);

        return $keep >= 1 ? min($keep, self::MAX_KEEP) : self::DEFAULT_KEEP;
    }

    public static function store(BackupFrequency $frequency, int $keep): void
    {
        self::write(self::FREQUENCY, $frequency->value);
        self::write(self::KEEP, (string) max(1, min($keep, self::MAX_KEEP)));
    }

    private static function read(string $key): ?string
    {
        return DB::table('app_settings')->where('key', $key)->value('value');
    }

    private static function write(string $key, string $value): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
