<?php

namespace App\Support;

/** The one place for password rules of the optional login (SPEC: at least 8 characters). */
final class Passwords
{
    public const MIN_LENGTH = 8;

    /**
     * Rules for a new password; expects a matching "{field}_confirmation".
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['required', 'string', 'min:'.self::MIN_LENGTH, 'max:255', 'confirmed'];
    }
}
