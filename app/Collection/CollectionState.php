<?php

namespace App\Collection;

use App\Models\Category;
use App\Models\InboxFile;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;

/**
 * An import replaces the whole database, so it only goes into an empty installation:
 * no patterns, no files in the inbox, no own categories, tags or manufacturers. The
 * predefined categories and tags (with a fixed key) do not count.
 */
final class CollectionState
{
    public static function isEmpty(): bool
    {
        return ! Pattern::query()->exists()
            && ! InboxFile::query()->exists()
            && ! Manufacturer::query()->exists()
            && ! Category::query()->whereNull('key')->exists()
            && ! Tag::query()->whereNull('key')->exists();
    }
}
