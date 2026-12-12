<?php

namespace App\Enums;

/**
 * The library a pattern belongs to. Extensible: later embroidery (release 4).
 */
enum Craft: string
{
    case Sewing = 'sewing';
    case Knitting = 'knitting';
    case Crochet = 'crochet';
    case Plotting = 'plotting';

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

    /**
     * Plotter files (release 3): a pattern is a bundle of motifs (SVG, PNG) and, optionally,
     * instructions. Its files are motifs or instructions only.
     */
    public function hasMotifs(): bool
    {
        return $this === self::Plotting;
    }

    /** Knitting and crochet charts (Strick-/Häkelschrift). */
    public function hasCharts(): bool
    {
        return $this === self::Knitting || $this === self::Crochet;
    }

    /**
     * The fact sheet fields this library offers, in display order. The only place
     * that ties fields to libraries; embroidery adds its own later.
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
                FactSheetField::UsageLicense,
            ],
            self::Knitting, self::Crochet => [
                FactSheetField::Sizes,
                FactSheetField::Yarn,
                FactSheetField::YarnAmount,
                FactSheetField::NeedleSize,
                FactSheetField::Gauge,
                FactSheetField::Notions,
            ],
            // Release 3: "sizes" is labelled "Maße" here (FactSheetField::label()).
            self::Plotting => [
                FactSheetField::Sizes,
                FactSheetField::Notions,
                FactSheetField::UsageLicense,
            ],
        };
    }
}
