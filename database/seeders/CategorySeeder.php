<?php

namespace Database\Seeders;

use App\Enums\Craft;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * The predefined category tree (SPEC: Vordefinierte Kategorien), the same for every
 * library. Run once by the migration seed_predefined_categories. Idempotent: existing
 * categories are found by key and left as they are (renamed or moved ones stay so).
 */
class CategorySeeder extends Seeder
{
    private const CLOTHING = [
        'tops' => ['Oberteile', 'Tops'],
        'trousers' => ['Hosen', 'Trousers'],
        'skirts' => ['Röcke', 'Skirts'],
        'dresses' => ['Kleider', 'Dresses'],
        'jackets_coats' => ['Jacken & Mäntel', 'Jackets & Coats'],
        'underwear' => ['Unterwäsche', 'Underwear'],
        'swimwear' => ['Bademode', 'Swimwear'],
        'activewear' => ['Sportbekleidung', 'Activewear'],
        'sleepwear' => ['Nachtwäsche', 'Sleepwear'],
        'accessories' => ['Accessoires', 'Accessories'],
    ];

    /**
     * @return array<string, array{names: array{string, string}, children: array<string, array{string, string}>}>
     */
    public static function tree(): array
    {
        $clothing = self::CLOTHING;

        return [
            'women' => ['names' => ['Frauen', 'Women'], 'children' => $clothing],
            'men' => [
                'names' => ['Männer', 'Men'],
                'children' => array_diff_key($clothing, array_flip(['skirts', 'dresses'])),
            ],
            'kids' => [
                'names' => ['Kinder', 'Kids'],
                'children' => ['baby' => ['Baby', 'Baby'], ...array_diff_key($clothing, array_flip(['activewear']))],
            ],
            'bags_home' => [
                'names' => ['Taschen & Wohnen', 'Bags & Home'],
                'children' => [
                    'bags' => ['Taschen', 'Bags'],
                    'decor' => ['Deko', 'Decor'],
                    'home_textiles' => ['Wohntextilien', 'Home textiles'],
                    'toys' => ['Spielzeug & Amigurumi', 'Toys & Amigurumi'],
                ],
            ],
        ];
    }

    public function run(): void
    {
        foreach (Craft::cases() as $craft) {
            $rootOrder = 0;
            foreach (self::tree() as $rootKey => $root) {
                $parent = $this->ensure($craft, $rootKey, null, $root['names'], $rootOrder++);

                $childOrder = 0;
                foreach ($root['children'] as $childKey => $names) {
                    $this->ensure($craft, "{$rootKey}.{$childKey}", $parent->id, $names, $childOrder++);
                }
            }
        }
    }

    /**
     * @param  array{string, string}  $names
     */
    private function ensure(Craft $craft, string $key, ?int $parentId, array $names, int $order): Category
    {
        return Category::firstOrCreate(
            ['craft' => $craft, 'key' => $key],
            ['parent_id' => $parentId, 'name_de' => $names[0], 'name_en' => $names[1], 'sort_order' => $order],
        );
    }
}
