<?php

namespace App\Enums;

/**
 * How demanding a pattern is (SPEC: Release 2: Metadaten). Shown as one to three spools.
 */
enum Difficulty: string
{
    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';

    public function label(): string
    {
        return __('difficulty.levels.'.$this->value);
    }

    /** Number of filled spools: one per level. */
    public function spools(): int
    {
        return match ($this) {
            self::Beginner => 1,
            self::Intermediate => 2,
            self::Advanced => 3,
        };
    }

    /** Number of spools in the full scale. */
    public static function maxSpools(): int
    {
        return count(self::cases());
    }
}
