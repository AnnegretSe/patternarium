<?php

namespace App\Hints\Rules;

use App\Hints\SimpleRule;
use App\Models\Pattern;

/** No manufacturer. */
final class MissingManufacturer extends SimpleRule
{
    public function key(): string
    {
        return 'missing_manufacturer';
    }

    protected function applies(Pattern $pattern): bool
    {
        // The relation, so a draft in the import preview can carry a manufacturer still to be created.
        return $pattern->manufacturer === null;
    }
}
