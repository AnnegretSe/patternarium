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
    /** Release 3: one cut design of a plotter bundle (GLOSSARY: Motif). Plotting only. */
    case Motif = 'motif';

    public function label(): string
    {
        return __('files.content_types.'.$this->value);
    }

    /**
     * The content types a library offers. Plotting has motifs and instructions only.
     *
     * @return list<self>
     */
    public static function availableFor(Craft $craft): array
    {
        if ($craft->hasMotifs()) {
            return [self::Motif, self::Instructions];
        }

        return array_values(array_filter(
            self::cases(),
            fn (self $type) => $type !== self::Motif && ($type !== self::Chart || $craft->hasCharts()),
        ));
    }
}
