<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** No files at all. */
final class NoFiles extends SimpleRule
{
    public function key(): string
    {
        return 'no_files';
    }

    protected function applies(Pattern $pattern): bool
    {
        return $pattern->files->isEmpty();
    }
}
