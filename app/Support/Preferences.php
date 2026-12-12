<?php

namespace App\Support;

use App\Enums\DesignStyle;
use App\Enums\LibraryView;
use App\Enums\Theme;
use App\Enums\TileSize;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * The one seam for UI preferences (release 2, ticket 12; SPEC: Login und Personen).
 * While the login is on and someone is signed in they belong to that person
 * (users.settings); otherwise they stay in browser cookies as before. Keys are the
 * cookie names, so both stores use the same vocabulary.
 */
final class Preferences
{
    /** Five years: a choice stays until changed. */
    public const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    public static function get(string $key): ?string
    {
        $person = self::person();
        if ($person !== null) {
            $value = $person->settings[$key] ?? null;

            return is_string($value) ? $value : null;
        }

        $value = request()->cookie($key);

        return is_string($value) ? $value : null;
    }

    public static function put(string $key, string $value): void
    {
        $person = self::person();
        if ($person === null) {
            Cookie::queue($key, $value, self::COOKIE_MINUTES);

            return;
        }

        $person->forceFill(['settings' => [...($person->settings ?? []), $key => $value]])->save();
    }

    /**
     * When the login is switched on, the managing person keeps what this browser had
     * chosen so far. Invalid cookie values are left behind.
     */
    public static function adoptBrowser(User $person): void
    {
        $adopted = [];
        foreach (self::validators() as $key => $valid) {
            $value = request()->cookie($key);
            if (is_string($value) && $valid($value)) {
                $adopted[$key] = $value;
            }
        }

        if ($adopted !== []) {
            $person->forceFill(['settings' => [...($person->settings ?? []), ...$adopted]])->save();
        }
    }

    /**
     * Every preference and what counts as a valid value.
     *
     * @return array<string, callable(string): bool>
     */
    private static function validators(): array
    {
        return [
            Language::COOKIE => fn (string $value) => in_array($value, Language::SUPPORTED, true),
            Theme::COOKIE => fn (string $value) => Theme::tryFrom($value) !== null,
            DesignStyle::COOKIE => fn (string $value) => DesignStyle::tryFrom($value) !== null,
            PaperTexture::COOKIE => fn (string $value) => in_array($value, ['on', 'off'], true),
            SelectedLibrary::COOKIE => fn (string $value) => in_array($value, SelectedLibrary::choices(), true),
            LibraryView::COOKIE => fn (string $value) => LibraryView::tryFrom($value) !== null,
            TileSize::COOKIE => fn (string $value) => TileSize::tryFrom($value) !== null,
        ];
    }

    /**
     * Whose settings apply: the signed-in person while the login is on (none on the
     * sign-in page). After the login was switched off the app runs as the managing
     * person, so theirs apply (ticket 13). If it was never on, cookies apply.
     */
    private static function person(): ?User
    {
        if (Login::enabled()) {
            $user = Auth::user();

            return $user instanceof User ? $user : null;
        }

        return Login::wasEnabledBefore() ? Login::manager() : null;
    }
}
