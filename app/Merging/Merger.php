<?php

namespace App\Merging;

use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

/**
 * Merges duplicates that slipped in while typing ("Nadelwerk" and "nadelwerk Schnittmuster"):
 * every pattern moves from the source to the target, then the source is deleted.
 */
final class Merger
{
    /** Patterns that would move from $source (for the confirmation). */
    public function affectedByManufacturer(Manufacturer $source): int
    {
        return Pattern::where('manufacturer_id', $source->id)->count();
    }

    public function affectedByTag(Tag $source): int
    {
        return $source->patterns()->count();
    }

    /** @return int number of patterns moved */
    public function manufacturers(Manufacturer $source, Manufacturer $target): int
    {
        return DB::transaction(function () use ($source, $target) {
            $moved = Pattern::where('manufacturer_id', $source->id)->update(['manufacturer_id' => $target->id]);
            $source->delete();

            return $moved;
        });
    }

    /**
     * Patterns that already carry both tags keep the target once. The target takes over
     * what it lacks: a name in the other language and the key of a predefined tag.
     *
     * @return int number of patterns that carried the source
     */
    public function tags(Tag $source, Tag $target): int
    {
        return DB::transaction(function () use ($source, $target) {
            $patternIds = $source->patterns()->pluck('patterns.id')->all();
            $target->patterns()->syncWithoutDetaching($patternIds);

            $key = $source->key;
            $target->name_de ??= $source->name_de;
            $target->name_en ??= $source->name_en;
            $source->delete(); // also frees the unique key
            if ($target->key === null && $key !== null) {
                $target->key = $key;
            }
            $target->save();

            return count($patternIds);
        });
    }
}
