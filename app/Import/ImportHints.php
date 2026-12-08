<?php

namespace App\Import;

use App\Enums\Craft;
use App\Hints\HintChecker;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\PatternImage;
use Illuminate\Database\Eloquent\Collection;

/**
 * The hints of "Nacharbeiten" for the patterns of an import preview (SPEC: Hinweise markieren
 * Zeilen). Each pattern that will be taken over is checked as an unsaved draft by the same
 * rules that run after saving; nothing is written.
 */
final class ImportHints
{
    public function __construct(private readonly HintChecker $checker) {}

    /**
     * @param  array  $plan  a plan with corrections applied (ImportEdits::apply)
     * @return array<string, list<array{rule: string, related: ?Pattern}>> pattern node id => hints
     */
    public function forPlan(array $plan): array
    {
        $hints = [];
        $manufacturers = [];
        $walk = function (array $nodes) use (&$walk, &$hints, &$manufacturers) {
            foreach ($nodes as $node) {
                if ($node['kind'] === 'pattern' && $node['action'] === 'import') {
                    $name = $node['manufacturer'];
                    $manufacturers[$name] ??= $name === '' ? null : (Manufacturer::findByName($name) ?? new Manufacturer(['name' => $name]));
                    $hints[$node['id']] = $this->check($node, $manufacturers[$name]);
                }
                $walk($node['children'] ?? []);
            }
        };
        $walk($plan['roots']);

        return $hints;
    }

    /** @return list<array{rule: string, related: ?Pattern}> */
    private function check(array $node, ?Manufacturer $manufacturer): array
    {
        $draft = new Pattern(['craft' => Craft::from($node['craft']), 'title' => $node['title']]);
        $draft->manufacturer_id = $manufacturer?->id;
        $draft->setRelation('manufacturer', $manufacturer);
        $draft->setRelation('files', new Collection(array_values(array_map(
            fn (array $file) => new PatternFile(['checksum_sha256' => $file['checksum'], 'guessed' => $file['guessed']]),
            array_filter($node['files'], fn (array $file) => $file['action'] === 'import'),
        ))));
        // A pattern below a category folder gets that category (existing or new).
        $draft->setRelation('categories', new Collection($node['category_path'] !== '' ? [new Category] : []));
        $draft->setRelation('coverImage', $node['cover'] !== null ? new PatternImage : null);

        $found = array_values($this->checker->findings($draft));
        $related = Pattern::whereKey(array_filter(array_column($found, 1)))->get()->keyBy('id');

        return array_map(fn (array $hint) => ['rule' => $hint[0], 'related' => $hint[1] ? $related->get($hint[1]) : null], $found);
    }
}
