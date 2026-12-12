<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The one seam for "whose data is this?" (release 2): the logged-in user if there is
 * one, otherwise the default user. The optional login plugs in here.
 */
final class CurrentUser
{
    public static function get(): User
    {
        $user = Auth::user();
        if ($user instanceof User) {
            return $user;
        }

        return User::query()->where('email', User::DEFAULT_EMAIL)->firstOrFail();
    }

    public static function id(): int
    {
        return self::get()->id;
    }
}
