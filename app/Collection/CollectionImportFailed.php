<?php

namespace App\Collection;

use RuntimeException;
use Throwable;

/**
 * An import was refused or failed; the installation is unchanged. The reason is a key in
 * lang/{de,en}/data.php (import.errors.*), so it can be shown in the person's language.
 */
final class CollectionImportFailed extends RuntimeException
{
    /** @param  array<string, string|int>  $replace */
    public function __construct(public readonly string $reason, public readonly array $replace = [], ?Throwable $previous = null)
    {
        parent::__construct("Collection import failed: {$reason}", previous: $previous);
    }

    public function translated(): string
    {
        return __('data.import.errors.'.$this->reason, $this->replace);
    }
}
