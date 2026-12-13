<?php

namespace App\Import;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\LanguageSuggester;

/**
 * Rows and totals of an import plan for the preview table. Takes a plan with corrections
 * applied (ImportEdits::apply), so every node, file and image has its "action".
 */
final class ImportPreview
{
    /**
     * One row per tree entry. "id" is the node id the corrections are keyed by, null for
     * rows that cannot be changed (duplicates, skipped entries, loose files). A pattern of
     * a single file shows that file's properties in its own row ("file").
     *
     * @param  array<string, list<array>>  $hints  pattern id => hints (ImportHints)
     * @return list<array<string, mixed>>
     */
    public static function rows(array $plan, array $hints = []): array
    {
        $rows = [];
        $walk = function (array $nodes, int $depth) use (&$walk, &$rows, $hints) {
            foreach ($nodes as $node) {
                $rows[] = self::row($node, $depth, $hints);
                if ($node['kind'] === 'pattern' && ! self::singleFile($node)) {
                    foreach ($node['files'] as $file) {
                        $rows[] = self::fileRow($file, $depth + 1, $node);
                    }
                    foreach ($node['images'] as $index => $image) {
                        $rows[] = self::blank($depth + 1, 'image', $image['name'], [
                            'id' => $node['duplicate'] ? null : $image['id'],
                            'action' => $image['action'] ?? 'skip',
                            'parent_action' => $node['action'],
                            'note' => $index === $node['cover'] && $image['action'] === 'import' ? __('import.preview.cover') : null,
                            'switch' => ! $node['duplicate'] && ($image['switchable'] ?? false) ? ['id' => $image['id'], 'to' => 'motif'] : null,
                        ]);
                    }
                }
                $walk($node['children'] ?? [], $depth + 1);
            }
        };
        $walk($plan['roots'], 0);
        foreach ($plan['inbox'] as $file) {
            $rows[] = self::blank(0, 'inbox', $file['name'], ['action' => 'inbox', 'note' => __('import.preview.to_inbox')]);
        }

        return $rows;
    }

    /**
     * What "Übernehmen" will do.
     *
     * @return array{patterns: int, categories: int, files: int, duplicates: int, skipped: int, inbox: int, uncertain: int}
     */
    public static function totals(array $plan): array
    {
        $totals = ['patterns' => 0, 'categories' => 0, 'files' => 0, 'duplicates' => 0, 'skipped' => 0, 'inbox' => count($plan['inbox']), 'uncertain' => 0];
        $count = function (string $action) use (&$totals) {
            $totals[match ($action) {
                'import' => 'files',
                'inbox' => 'inbox',
                default => 'skipped',
            }]++;
        };
        $walk = function (array $nodes) use (&$walk, &$totals, $count) {
            foreach ($nodes as $node) {
                switch ($node['kind']) {
                    case 'category':
                        $totals['categories'] += $node['existing_id'] === null && $node['action'] === 'import' && self::hasPatterns($node) ? 1 : 0;
                        $totals['uncertain'] += $node['uncertain'] ? 1 : 0;
                        break;
                    case 'root':
                        $totals['uncertain'] += $node['uncertain'] ? 1 : 0;
                        break;
                    case 'pattern':
                        $totals['patterns'] += $node['action'] === 'import' ? 1 : 0;
                        foreach ($node['files'] as $file) {
                            $file['duplicate_of'] ? $totals['duplicates']++ : $count($file['action']);
                        }
                        foreach ($node['images'] as $image) {
                            if ($image['action'] === 'inbox') {
                                $totals['inbox']++;
                            }
                        }
                        break;
                    case 'skipped':
                        $totals[$node['reason'] === 'duplicate' ? 'duplicates' : 'skipped']++;
                        break;
                }
                $walk($node['children'] ?? []);
            }
        };
        $walk($plan['roots']);

        return $totals;
    }

    private static function hasPatterns(array $node): bool
    {
        foreach ($node['children'] ?? [] as $child) {
            if (($child['kind'] === 'pattern' && $child['action'] === 'import') || self::hasPatterns($child)) {
                return true;
            }
        }

        return false;
    }

    private static function singleFile(array $node): bool
    {
        return count($node['files']) === 1 && $node['images'] === [] && $node['children'] === [];
    }

    private static function row(array $node, int $depth, array $hints): array
    {
        $common = [
            'action' => $node['action'],
            'parent_action' => $node['inherited_action'] ?? 'import',
            'toggle' => $node['toggle'] ?? false,
        ];

        return match ($node['kind']) {
            'root' => self::blank($depth, 'root', $node['name'], $common + [
                'id' => $node['id'],
                'category' => __('import.preview.no_category', ['library' => __('crafts.'.$node['craft'])]),
                'uncertain' => $node['uncertain'],
                'note' => $node['uncertain'] ? __('import.preview.uncertain') : null,
            ]),
            'category' => self::blank($depth, 'category', $node['name'], $common + [
                'id' => $node['id'],
                'category' => $node['category_path'],
                'existing' => $node['existing_id'] !== null,
                'uncertain' => $node['uncertain'],
                'note' => $node['uncertain'] ? __('import.preview.uncertain') : null,
            ]),
            'pattern' => self::blank($depth, 'pattern', basename($node['path']), $common + [
                'id' => $node['duplicate'] ? null : $node['id'],
                'title' => $node['title'],
                'original' => ImportTitle::original($node),
                'manufacturer' => $node['manufacturer'] ?? null,
                'craft' => $node['craft'],
                'category' => $node['category_path'] !== '' ? $node['category_path'] : null,
                'note' => match (true) {
                    $node['duplicate'] => __('import.preview.pattern_duplicate'),
                    $node['empty'] ?? false => __('import.preview.empty'),
                    $node['categories_dropped'] ?? false => __('import.preview.craft_switched', ['library' => __('crafts.'.$node['craft'])]),
                    default => null,
                },
                // Release 4: the knitting/crochet choice of this pattern.
                'craft_switch' => ! $node['duplicate'] && ($node['craft_switch'] ?? false),
                'duplicate_of' => $node['duplicate'] ? $node['files'][0]['duplicate_of'] : null,
                'hints' => $hints[$node['id']] ?? [],
            ] + (self::singleFile($node) ? self::properties($node['files'][0], $node) : [])),
            'skipped' => self::blank($depth, 'skipped', $node['name'], $common + [
                'note' => __('import.preview.'.$node['reason']),
                'duplicate_of' => $node['duplicate_of'],
                // Release 4: a skipped shop supplement can be taken over.
                'supplement' => $node['reason'] === 'shop_supplement' ? ['id' => $node['id'], 'to' => 'take'] : null,
            ]),
        };
    }

    private static function fileRow(array $file, int $depth, array $pattern): array
    {
        return self::blank($depth, 'file', $file['name'], [
            'id' => $file['duplicate_of'] || $pattern['duplicate'] ? null : $file['id'],
            'action' => $file['action'] ?? 'skip',
            'parent_action' => $pattern['action'],
            'note' => $file['duplicate_of'] ? __('import.preview.duplicate') : null,
            'duplicate_of' => $file['duplicate_of'],
        ] + self::properties($file, $pattern));
    }

    /** Text for read-only rows; "file" (id, craft) for the editable cells. */
    private static function properties(array $file, array $pattern): array
    {
        $craft = Craft::from($pattern['craft']);
        $parts = [ContentType::from($file['content_type'])->label()];
        if ($craft->hasPaperFormats()) {
            $parts[] = PaperFormat::from($file['paper_format'])->label();
            if ($file['has_layers']) {
                $parts[] = __('import.preview.layers');
            }
        } elseif ($craft->hasMotifs()) {
            // Release 3: the file format from the extension (SVG, PNG, PDF).
            $parts[] = strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION));
        }
        if (($file['language'] ?? '') !== '') {
            $parts[] = LanguageSuggester::label($file['language']);
        }
        $editable = $file['duplicate_of'] === null && ! $pattern['duplicate'];

        return [
            'properties' => implode(' · ', $parts),
            'guessed' => (bool) $file['guessed'],
            'file' => $editable ? ['id' => $file['id'], 'craft' => $pattern['craft']] : null,
            'switch' => $editable && ($file['switchable'] ?? false) ? ['id' => $file['id'], 'to' => 'image'] : null,
            'supplement' => $editable && ($file['supplement'] ?? false) ? ['id' => $file['id'], 'to' => 'skip'] : null,
        ];
    }

    /** A row with every key, overridden by $fields. */
    private static function blank(int $depth, string $kind, string $name, array $fields = []): array
    {
        return array_replace(['depth' => $depth, 'kind' => $kind, 'name' => $name, 'id' => null, 'title' => null, 'original' => null, 'manufacturer' => null,
            'craft' => null, 'category' => null, 'properties' => null, 'file' => null, 'guessed' => false, 'note' => null,
            'duplicate_of' => null, 'uncertain' => false, 'existing' => false, 'action' => 'skip', 'parent_action' => 'import',
            'toggle' => false, 'hints' => [], 'switch' => null, 'supplement' => null, 'craft_switch' => false], $fields);
    }
}
