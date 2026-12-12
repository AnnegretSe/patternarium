<?php

namespace App\Models;

use App\Enums\PatternStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person's status of one pattern (release 2, ticket 04). No row means no status.
 */
#[Table('pattern_user_status')]
#[Fillable(['pattern_id', 'user_id', 'status'])]
class PatternUserStatus extends Model
{
    protected function casts(): array
    {
        return ['status' => PatternStatus::class];
    }

    /**
     * @return BelongsTo<Pattern, $this>
     */
    public function pattern(): BelongsTo
    {
        return $this->belongsTo(Pattern::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
