<?php

namespace App\Enums;

/**
 * The output a file is laid out for. Extensible.
 */
enum PaperFormat: string
{
    case A4 = 'a4';
    case A0 = 'a0';
    case UsLetter = 'us_letter';
    case Projector = 'projector';

    public function label(): string
    {
        return __('files.paper_formats.'.$this->value);
    }

    /** Large formats are practically never used for instructions. */
    public function isLargeFormat(): bool
    {
        return $this === self::A0 || $this === self::Projector;
    }
}
