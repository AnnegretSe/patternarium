<?php

namespace App\Enums;

use Carbon\CarbonInterval;

/**
 * How often the app backs up the collection by itself (release 3, ticket 05).
 */
enum BackupFrequency: string
{
    case Off = 'off';
    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return __('data.backup.frequencies.'.$this->value);
    }

    /** Time between two backups, null when switched off. */
    public function interval(): ?CarbonInterval
    {
        return match ($this) {
            self::Off => null,
            self::Daily => CarbonInterval::day(),
            self::Weekly => CarbonInterval::week(),
        };
    }
}
