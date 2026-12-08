<?php

namespace App\Enums;

/**
 * What a pattern file contains. Deliberately not "pattern" (see GLOSSARY.md).
 */
enum ContentType: string
{
    case Instructions = 'instructions';
    case PatternSheet = 'pattern_sheet';
    case Combined = 'combined';
    case Chart = 'chart';

    public function label(): string
    {
        return __('files.content_types.'.$this->value);
    }

    /**
     * @return list<self>
     */
    public static function availableFor(Craft $craft): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type) => $type !== self::Chart || $craft->hasCharts(),
        ));
    }
}
