<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The one seam for "whose data is this?" (release 2): the signed-in person if there is
 * one, otherwise the managing person (the default person as long as the login is off).
 */
final class CurrentUser
{
    public static function get(): User
    {
        $user = Auth::user();
        if ($user instanceof User) {
            return $user;
        }

        return Login::manager();
    }

    public static function id(): int
    {
        return self::get()->id;
    }
}
