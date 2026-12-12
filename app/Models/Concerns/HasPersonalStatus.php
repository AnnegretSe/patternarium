<?php

namespace App\Models\Concerns;

use App\Enums\PatternStatus;
use App\Models\PatternUserStatus;
use App\Models\User;
use App\Support\CurrentUser;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Release 2, ticket 04: the status is per person. "status" reads the current user's
 * (App\Support\CurrentUser); eager-load "currentStatus" for lists.
 */
trait HasPersonalStatus
{
    /**
     * Everyone's status of this pattern.
     *
     * @return HasMany<PatternUserStatus, $this>
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(PatternUserStatus::class);
    }

    /**
     * The current user's status row, if any.
     *
     * @return HasOne<PatternUserStatus, $this>
     */
    public function currentStatus(): HasOne
    {
        return $this->hasOne(PatternUserStatus::class)->where('user_id', CurrentUser::id());
    }

    /**
     * @return Attribute<?PatternStatus, never>
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): ?PatternStatus => $this->currentStatus?->status);
    }

    public function statusFor(User $user): ?PatternStatus
    {
        return $this->statuses()->where('user_id', $user->id)->first()?->status;
    }

    /** Sets or (with null) removes a user's status; by default the current user's. */
    public function setStatus(?PatternStatus $status, ?User $user = null): void
    {
        $userId = ($user ?? CurrentUser::get())->id;

        if ($status === null) {
            $this->statuses()->where('user_id', $userId)->delete();
        } else {
            $this->statuses()->updateOrCreate(['user_id' => $userId], ['status' => $status]);
        }

        $this->unsetRelation('currentStatus');
    }
}
