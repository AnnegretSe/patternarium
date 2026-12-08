<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** No own image as cover; the generated thumbnail does not count. */
final class MissingCover extends SimpleRule
{
    public function key(): string
    {
        return 'missing_cover';
    }

    protected function applies(Pattern $pattern): bool
    {
        // The relation, so a draft in the import preview can carry its cover image unsaved.
        return $pattern->coverImage === null;
    }
}
