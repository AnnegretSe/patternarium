<?php

use App\Enums\Craft;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Release 3: the predefined categories of the plotting library (occasions, motifs) and the
 * material tags, shared across libraries. Created once, like the other predefined entries;
 * existing ones (same key) are left alone.
 */
return new class extends Migration
{
    private const MATERIAL_TAGS = [
        'htv' => ['Flex & Flock', 'HTV'],
        'vinyl' => ['Vinyl & Aufkleber', 'Vinyl & Stickers'],
        'paper' => ['Papier & Karten', 'Paper & Cards'],
        'wood' => ['Holz', 'Wood'],
    ];

    public function up(): void
    {
        (new CategorySeeder)->seed(Craft::Plotting);

        $now = now();
        foreach (self::MATERIAL_TAGS as $key => [$de, $en]) {
            if (DB::table('tags')->where('key', $key)->exists()) {
                continue;
            }
            // A custom tag of the same name becomes the predefined one instead of a twin.
            $custom = DB::table('tags')->whereNull('key')
                ->where(fn ($query) => $query
                    ->whereRaw('lower(name_de) in (?, ?)', [mb_strtolower($de), mb_strtolower($en)])
                    ->orWhereRaw('lower(name_en) in (?, ?)', [mb_strtolower($de), mb_strtolower($en)]))
                ->orderBy('id')
                ->first();
            if ($custom !== null) {
                DB::table('tags')->where('id', $custom->id)->update(['key' => $key, 'name_de' => $de, 'name_en' => $en, 'updated_at' => $now]);

                continue;
            }
            DB::table('tags')->insert(['key' => $key, 'name_de' => $de, 'name_en' => $en, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Categories and tags may hold patterns by now; nothing is removed.
    }
};
