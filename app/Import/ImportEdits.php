<?php

namespace App\Import;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\LanguageSuggester;

/**
 * The corrections made in the import preview (SPEC: Vorschau), as plain arrays keyed by the
 * node ids of the plan (ImportPlanner):
 *
 * - every root, category, pattern, file and image: "action" (import | skip | inbox);
 * - patterns: "title" and "manufacturer"; release 4: "craft" (knitting | crochet) where the
 *   plan allows the switch ("craft_switch");
 * - files: "content_type", "paper_format", "has_layers" and (release 4) "language" ('' = unknown).
 *
 * Duplicates and skipped entries have no corrections; they stay out.
 */
final class ImportEdits
{
    public const ACTIONS = ['import', 'skip', 'inbox'];

    /**
     * The values the preview starts with.
     *
     * @return array<string, array<string, mixed>> node id => fields
     */
    public static function defaults(array $plan): array
    {
        $defaults = [];
        $walk = function (array $nodes) use (&$walk, &$defaults) {
            foreach ($nodes as $node) {
                if ($node['kind'] === 'root' || $node['kind'] === 'category') {
                    $defaults[$node['id']] = ['action' => 'import'];
                } elseif ($node['kind'] === 'pattern' && ! $node['duplicate']) {
                    $defaults[$node['id']] = ['action' => 'import', 'title' => $node['title'], 'manufacturer' => '']
                        + (($node['craft_switch'] ?? false) ? ['craft' => $node['craft']] : []);
                    foreach ($node['files'] as $file) {
                        if ($file['duplicate_of'] === null) {
                            $defaults[$file['id']] = [
                                'action' => 'import',
                                'content_type' => $file['content_type'],
                                'paper_format' => $file['paper_format'],
                                'has_layers' => (bool) $file['has_layers'],
                                'language' => (string) ($file['language'] ?? ''),
                            ];
                        }
                    }
                    foreach ($node['images'] as $image) {
                        $defaults[$image['id']] = ['action' => 'import'];
                    }
                }
                $walk($node['children'] ?? []);
            }
        };
        $walk($plan['roots']);

        return $defaults;
    }

    /**
     * Corrections for a new plan (after a switch): fields changed by hand keep their value,
     * everything else takes the new default. Entries the new plan has no node for go.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function rebase(array $edits, array $oldDefaults, array $newDefaults): array
    {
        $result = $newDefaults;
        foreach ($newDefaults as $id => $fields) {
            foreach ($fields as $field => $value) {
                if (! array_key_exists($field, $edits[$id] ?? []) || ! array_key_exists($field, $oldDefaults[$id] ?? [])) {
                    continue;
                }
                if ($edits[$id][$field] !== $oldDefaults[$id][$field]) {
                    $result[$id][$field] = $edits[$id][$field];
                }
            }
        }

        return $result;
    }

    /**
     * The plan as it will be taken over: corrections applied and an "action" on every node,
     * file and image. A row left out leaves out everything below it; a row put into the
     * inbox puts everything below it there that is not left out itself. Invalid values fall
     * back to the planned ones. A pattern with nothing left to take over is left out
     * ("empty").
     */
    public static function apply(array $plan, array $edits): array
    {
        $plan['roots'] = array_map(fn (array $node) => self::node($node, $edits, 'import'), $plan['roots']);

        return $plan;
    }

    private static function node(array $node, array $edits, string $inherited): array
    {
        $own = self::action($edits[$node['id']]['action'] ?? null);
        $action = self::combine($inherited, $own);

        if ($node['kind'] === 'skipped' || ($node['kind'] === 'pattern' && $node['duplicate'])) {
            $action = 'skip';
        }

        if ($node['kind'] === 'pattern' && ! $node['duplicate']) {
            $node = self::pattern($node, $edits, $action);
            $action = $node['action'];
        } else {
            $node['action'] = $action;
        }
        $node['own_action'] = $own;
        $node['inherited_action'] = $inherited;

        $node['children'] = array_map(fn (array $child) => self::node($child, $edits, $action), $node['children'] ?? []);

        return $node;
    }

    private static function pattern(array $node, array $edits, string $action): array
    {
        $fields = $edits[$node['id']] ?? [];
        $node = self::craft($node, $fields['craft'] ?? null);
        $craft = Craft::from($node['craft']);
        $title = trim((string) ($fields['title'] ?? ''));
        $node['title'] = $title !== '' ? mb_substr($title, 0, 255) : $node['title'];
        $node['manufacturer'] = mb_substr(trim((string) ($fields['manufacturer'] ?? '')), 0, 255);

        foreach ($node['files'] as $index => $file) {
            if ($file['duplicate_of'] !== null) {
                $node['files'][$index]['action'] = 'skip';

                continue;
            }
            $fileEdits = $edits[$file['id']] ?? [];
            $node['files'][$index] = self::file($file, $fileEdits, $craft) + ['action' => self::combine($action, self::action($fileEdits['action'] ?? null))];
        }
        foreach ($node['images'] as $index => $image) {
            $node['images'][$index]['action'] = self::combine($action, self::action($edits[$image['id']]['action'] ?? null));
        }

        // The planned cover if it is taken over, else the first image that is.
        $taken = array_keys(array_filter($node['images'], fn (array $image) => $image['action'] === 'import'));
        $node['cover'] = in_array($node['cover'], $taken, true) ? $node['cover'] : ($taken[0] ?? null);

        $node['empty'] = $taken === [] && array_filter($node['files'], fn (array $file) => $file['action'] === 'import') === [];
        $node['action'] = $action === 'import' && $node['empty'] ? 'skip' : $action;

        return $node;
    }

    /**
     * Release 4: the library chosen in the preview (knitting or crochet only). A pattern in
     * another library than its folder tree gets none of that tree's categories.
     */
    private static function craft(array $node, mixed $chosen): array
    {
        $allowed = array_map(fn (Craft $craft) => $craft->value, ImportPlanner::YARN_CRAFTS);
        if (($node['craft_switch'] ?? false) && in_array($chosen, $allowed, true)) {
            $node['craft'] = $chosen;
        }
        $node['categories_dropped'] = $node['craft'] !== ($node['folder_craft'] ?? $node['craft']) && $node['category_path'] !== '';
        if ($node['categories_dropped']) {
            $node['category_path'] = '';
        }

        return $node;
    }

    private static function file(array $file, array $edits, Craft $craft): array
    {
        $types = array_map(fn (ContentType $type) => $type->value, ContentType::availableFor($craft));
        $contentType = in_array($edits['content_type'] ?? null, $types, true) ? $edits['content_type'] : $file['content_type'];
        $paperFormat = PaperFormat::tryFrom((string) ($edits['paper_format'] ?? ''))?->value ?? $file['paper_format'];

        return [
            'content_type' => $contentType,
            'paper_format' => $paperFormat,
            'has_layers' => (bool) ($edits['has_layers'] ?? $file['has_layers']),
            'language' => self::language($edits['language'] ?? null, $file['language'] ?? null),
            // A content type chosen by hand is no longer a guess.
            'guessed' => $file['guessed'] && $contentType === $file['content_type'],
        ] + $file;
    }

    /** A known language code or '' (unknown) from the preview; otherwise the suggestion. */
    private static function language(mixed $edited, ?string $suggested): string
    {
        if ($edited === '' || in_array($edited, app(LanguageSuggester::class)->codes(), true)) {
            return $edited;
        }

        return (string) $suggested;
    }

    private static function action(mixed $value): string
    {
        return in_array($value, self::ACTIONS, true) ? $value : 'import';
    }

    /** Left out wins; otherwise the inbox of a parent wins over importing. */
    private static function combine(string $parent, string $own): string
    {
        return match (true) {
            $parent === 'skip', $own === 'skip' => 'skip',
            $parent === 'inbox' => 'inbox',
            default => $own,
        };
    }
}
