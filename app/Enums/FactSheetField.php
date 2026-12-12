<?php

namespace App\Enums;

/**
 * A free-text field of the fact sheet (Steckbrief). The value is the column on patterns.
 * Which fields a library offers is decided by Craft::factSheetFields().
 */
enum FactSheetField: string
{
    case Sizes = 'sizes';
    case FabricRecommendation = 'fabric_recommendation';
    case FabricRequirement = 'fabric_requirement';
    case Yarn = 'yarn';
    case YarnAmount = 'yarn_amount';
    case NeedleSize = 'needle_size';
    case Gauge = 'gauge';
    case Notions = 'notions';
    /** Release 3: what the purchase allows (private, commercial …); plotting and sewing. */
    case UsageLicense = 'usage_license';

    public const MAX_LENGTH = 2000;

    /** Crochet uses a hook, so the needle size is called "Häkelnadel" there. */
    public function label(Craft $craft): string
    {
        if ($this === self::NeedleSize && $craft === Craft::Crochet) {
            return __('fact_sheet.fields.hook_size');
        }
        // Plotter motifs have measurements, not garment sizes (release 3).
        if ($this === self::Sizes && $craft === Craft::Plotting) {
            return __('fact_sheet.fields.dimensions');
        }

        return __('fact_sheet.fields.'.$this->value);
    }

    /** Measurements are set in the mono font, like the print on a tape measure (SPEC: Gestaltung). */
    public function isMeasurement(): bool
    {
        return in_array($this, [self::Sizes, self::FabricRequirement, self::YarnAmount, self::NeedleSize, self::Gauge], true);
    }

    /** Longer lists get a text area in the form. */
    public function isMultiline(): bool
    {
        return in_array($this, [self::Notions, self::FabricRecommendation, self::UsageLicense], true);
    }

    /**
     * The fields the full-text search looks into. Sizes are left out: numbers like
     * "44" would match by chance.
     *
     * @return list<self>
     */
    public static function searchable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $field) => $field !== self::Sizes));
    }
}
