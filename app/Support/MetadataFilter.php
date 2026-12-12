<?php

namespace App\Support;

use App\Enums\Difficulty;
use App\Enums\PatternStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Release 2, ticket 07: the library filters by status (of the current person) and by
 * difficulty. Each lives in the URL as a comma-separated list such as
 * "want_to_make,in_progress,none"; several values are OR, "none" stands for no value.
 * Unknown values are dropped instead of showing nothing, like the other filters.
 */
enum MetadataFilter: string
{
    case Status = 'status';
    case Difficulty = 'difficulty';

    public const NONE = 'none';

    /**
     * Every value the filter accepts, in display order.
     *
     * @return list<string>
     */
    public function options(): array
    {
        $values = match ($this) {
            self::Status => array_map(fn (PatternStatus $s) => $s->value, PatternStatus::cases()),
            self::Difficulty => array_map(fn (Difficulty $d) => $d->value, Difficulty::cases()),
        };

        return [...$values, self::NONE];
    }

    /**
     * The valid values of a URL value, in display order and without duplicates.
     *
     * @return list<string>
     */
    public function parse(string $raw): array
    {
        $given = array_map('trim', explode(',', $raw));

        return array_values(array_filter($this->options(), fn (string $option) => in_array($option, $given, true)));
    }

    /** The URL value with $value switched on or off; unknown values change nothing. */
    public function toggle(string $raw, string $value): string
    {
        $values = $this->parse($raw);
        if (! in_array($value, $this->options(), true)) {
            return implode(',', $values);
        }

        $values = in_array($value, $values, true)
            ? array_diff($values, [$value])
            : [...$values, $value];

        return implode(',', $this->parse(implode(',', $values)));
    }

    /** Label of one value, e.g. "in Arbeit" or "ohne Angabe". */
    public function label(string $value): string
    {
        if ($value === self::NONE) {
            return __('library.filters.'.$this->value.'_none');
        }

        return match ($this) {
            self::Status => PatternStatus::from($value)->label(),
            self::Difficulty => Difficulty::from($value)->label(),
        };
    }

    /**
     * Narrows the query to patterns matching any of the values; no values = no filter.
     *
     * @param  list<string>  $values
     */
    public function apply(Builder $query, array $values): void
    {
        if ($values === []) {
            return;
        }

        $chosen = array_values(array_diff($values, [self::NONE]));
        $none = in_array(self::NONE, $values, true);

        match ($this) {
            self::Status => $query->where(function (Builder $any) use ($chosen, $none) {
                $mine = fn ($statuses) => $statuses->where('user_id', CurrentUser::id());
                if ($chosen !== []) {
                    $any->orWhereHas('statuses', fn ($statuses) => $mine($statuses)->whereIn('status', $chosen));
                }
                if ($none) {
                    $any->orWhereDoesntHave('statuses', $mine);
                }
            }),
            self::Difficulty => $query->where(function (Builder $any) use ($chosen, $none) {
                if ($chosen !== []) {
                    $any->orWhereIn('patterns.difficulty', $chosen);
                }
                if ($none) {
                    $any->orWhereNull('patterns.difficulty');
                }
            }),
        };
    }
}
