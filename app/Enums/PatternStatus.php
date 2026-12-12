<?php

namespace App\Enums;

/**
 * Where the user stands with a pattern (SPEC: Release 2: Metadaten). No value means
 * the pattern is simply part of the collection.
 */
enum PatternStatus: string
{
    case WantToMake = 'want_to_make';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return __('status.'.$this->value);
    }
}
