<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The user everything belongs to while nobody is logged in (release 2). Created once
     * by a migration; resolve it through App\Support\CurrentUser, not directly.
     */
    public const DEFAULT_EMAIL = 'default@patternarium.invalid';

    public const DEFAULT_NAME = 'Patternarium';

    /** Placeholder domain for people: the app sends no mail, so nobody needs an address (ticket 09). */
    public const PLACEHOLDER_EMAIL_DOMAIN = 'people.patternarium.invalid';

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->email ??= Str::uuid()->toString().'@'.self::PLACEHOLDER_EMAIL_DOMAIN;
        });
    }

    /** First letter of the name, for tiles and the person menu. */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_manager' => 'boolean',
            'settings' => 'array',
        ];
    }
}
