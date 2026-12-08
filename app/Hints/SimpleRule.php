<?php

namespace App\Hints;

use App\Models\Pattern;

/** A rule that either applies to a pattern or not, without a related pattern. */
abstract class SimpleRule implements HintRule
{
    abstract protected function applies(Pattern $pattern): bool;

    public function check(Pattern $pattern): array
    {
        return $this->applies($pattern) ? [null] : [];
    }
}
