<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** At least one file whose properties were only guessed. */
final class GuessedFileProperties extends SimpleRule
{
    public function key(): string
    {
        return 'guessed_file_properties';
    }

    protected function applies(Pattern $pattern): bool
    {
        return $pattern->files->contains('guessed', true);
    }
}
