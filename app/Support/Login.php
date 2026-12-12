<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The optional login (release 2, SPEC: Login und Personen). Whether it is on is stored
 * in the app_settings table, not in .env, so it can be switched in the settings.
 */
final class Login
{
    private const SETTING = 'login_enabled';

    public static function enabled(): bool
    {
        return DB::table('app_settings')->where('key', self::SETTING)->value('value') === '1';
    }

    /** The person who manages the people; without a login the app runs as them. */
    public static function manager(): User
    {
        return User::query()->where('is_manager', true)->orderBy('id')->first()
            ?? User::query()->where('email', User::DEFAULT_EMAIL)->firstOrFail();
    }

    /** The managing person gets a name and password; from now on everyone signs in. */
    public static function enable(User $manager, string $name, string $password): void
    {
        DB::transaction(function () use ($manager, $name, $password) {
            $manager->forceFill([
                'name' => $name,
                'password' => $password,
                'is_manager' => true,
            ])->save();

            // Ticket 12: the managing person keeps this browser's settings.
            Preferences::adoptBrowser($manager);

            self::store(true);
        });
    }

    private static function store(bool $enabled): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => self::SETTING],
            ['value' => $enabled ? '1' : '0', 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
