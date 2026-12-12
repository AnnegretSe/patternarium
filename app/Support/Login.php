<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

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

    /**
     * Ticket 13: the app opens without signing in again and runs as the managing person.
     * Everyone else stays with password, status and settings.
     */
    public static function disable(): void
    {
        DB::transaction(function () {
            self::store(false);

            // Sign everyone out on every device, so no session keeps running as another
            // person: the app runs as the managing person from now on.
            User::query()->each(fn (User $user) => $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly());
            $sessions = config('session.table', 'sessions');
            if (Schema::hasTable($sessions)) {
                DB::table($sessions)->whereNotNull('user_id')->delete();
            }
        });
    }

    /** Ticket 13: the login was on before, so the managing person already has a password. */
    public static function wasEnabledBefore(): bool
    {
        return ! self::enabled() && DB::table('app_settings')->where('key', self::SETTING)->exists();
    }

    /** Ticket 13: switches the login on again; every password stays valid. */
    public static function reenable(): void
    {
        self::store(true);
    }

    private static function store(bool $enabled): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => self::SETTING],
            ['value' => $enabled ? '1' : '0', 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
