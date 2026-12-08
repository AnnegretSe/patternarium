<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** In no category. */
final class NoCategory extends SimpleRule
{
    public function key(): string
    {
        return 'no_category';
    }

    protected function applies(Pattern $pattern): bool
    {
        return $pattern->categories->isEmpty();
    }
}
