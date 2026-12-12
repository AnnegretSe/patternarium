<?php

namespace App\Enums;

/**
 * The library a pattern belongs to. Extensible: later plotting and embroidery.
 */
enum Craft: string
{
    case Sewing = 'sewing';
    case Knitting = 'knitting';
    case Crochet = 'crochet';

    public function label(): string
    {
        return __('crafts.'.$this->value);
    }

    /**
     * Sewing files come in paper formats and with layers. Knitting and crochet
     * files count as A4 without layers; the form hides both.
     */
    public function hasPaperFormats(): bool
    {
        return $this === self::Sewing;
    }

    /** Knitting and crochet charts (Strick-/Häkelschrift). */
    public function hasCharts(): bool
    {
        return $this === self::Knitting || $this === self::Crochet;
    }

    /**
     * The fact sheet fields this library offers, in display order. The only place
     * that ties fields to libraries; plotting and embroidery add their own later.
     *
     * @return list<FactSheetField>
     */
    public function factSheetFields(): array
    {
        return match ($this) {
            self::Sewing => [
                FactSheetField::Sizes,
                FactSheetField::FabricRecommendation,
                FactSheetField::FabricRequirement,
                FactSheetField::Notions,
            ],
            self::Knitting, self::Crochet => [
                FactSheetField::Sizes,
                FactSheetField::Yarn,
                FactSheetField::YarnAmount,
                FactSheetField::NeedleSize,
                FactSheetField::Gauge,
                FactSheetField::Notions,
            ],
        };
    }
}
