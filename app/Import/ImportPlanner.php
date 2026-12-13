<?php

namespace App\Import;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Files\FilePropertySuggester;
use App\Files\PatternImageStore;
use App\Files\PdfInspector;
use App\Models\Category;
use App\Models\PatternFile;
use App\Support\SearchText;
use Collator;

/**
 * Turns the files of a staging area into an import proposal (SPEC: Import-Entscheidung):
 *
 * - the top folder is the root and no category; a folder named after a library directly
 *   under it (Nähen, Stricken, Häkeln) puts its content into that library;
 * - a folder with subfolders is a category (an existing one with the same path is reused,
 *   also through synonyms from config/import.php);
 * - a folder without subfolders whose filenames contain a keyword, or with an image, is
 *   one pattern; otherwise it is a category of single PDFs, marked uncertain;
 * - a PDF directly in a category folder is a pattern with one file;
 * - files that exist already (SHA-256) are duplicates and skipped; unsupported files
 *   and images outside a pattern folder are listed as skipped;
 * - files that were dropped without a folder go to the inbox;
 * - plotting (release 3): SVG and PNG are taken over as motifs, a folder with a motif is
 *   one pattern (a bundle), and a PNG named like a mockup ("vorschau", "mockup" …) is an
 *   image. Such a PNG can be switched between image and motif ($kinds).
 * - release 4: a shop supplement (ShopSupplements, e.g. a GPSR sheet) is skipped with the
 *   reason "shop_supplement" and makes no folder a pattern; switched in the preview
 *   ($kinds: path => "file") it is taken over as instructions.
 * - release 4: in knitting and crochet a folder without subfolders is also one pattern
 *   when it holds exactly one PDF (shop supplements not counted) or is named like a shop
 *   download ("wollshop_12345", config `download_folder_pattern`). In every library a
 *   wrapper folder (exactly one subfolder, nothing else) is merged into its subfolder when
 *   it is named like a download or both names are the same apart from case, spaces and
 *   "_ - ."; the nicer name stays. A download name is never the title of a pattern
 *   folder that holds a PDF.
 * - release 4: between knitting and crochet each pattern gets the library its folder and
 *   file names point to (config/import.php, craft_keywords); "folder_craft" keeps the
 *   library of the folder tree and "craft_switch" marks patterns the preview can switch.
 *
 * A folder without subfolders can be forced to be a pattern or a category ($decisions, the
 * switch in the preview); such folders carry "toggle". Folders with subfolders always
 * stay categories.
 *
 * The plan is plain arrays (it lives in a Livewire component). Node kinds:
 * root, category, pattern, skipped; see the methods below for their keys. Every node,
 * file and image has an "id" derived from its path, stable across re-planning, so
 * corrections in the preview (ImportEdits) survive a switch.
 */
final class ImportPlanner
{
    /** Release 4: the libraries a pattern can be switched between in the preview. */
    public const YARN_CRAFTS = [Craft::Knitting, Craft::Crochet];

    /** @var array<string, string> checksum => relative path, for duplicates within the import */
    private array $seen = [];

    private string $stagingId = '';

    /** @var array<string, string> relative path => sha256 */
    private array $checksums = [];

    /** @var array<string, string> folder path => "pattern" | "category" */
    private array $decisions = [];

    /** @var array<string, string> file path => "image" | "file" (switchable PNGs), "file" | "skip" (shop supplements) */
    private array $kinds = [];

    /** @var array<string, list<string>> normalised category names per library (known categories) */
    private array $knownCategoryNames = [];

    public function __construct(
        private readonly ImportStaging $staging,
        private readonly FilePropertySuggester $suggester,
        private readonly PatternImageStore $images,
        private readonly PdfInspector $inspector,
        private readonly ImportTitle $titles,
    ) {}

    /**
     * @param  array<string, string>  $decisions  folder path => "pattern" | "category"
     * @param  array<string, string>  $kinds  file path => "image" | "file" (switchable PNGs)
     * @return array{roots: list<array<string, mixed>>, inbox: list<array{path: string, name: string}>}
     */
    public function plan(string $stagingId, Craft $craft, array $decisions = [], array $kinds = []): array
    {
        $this->stagingId = $stagingId;
        $this->seen = [];
        $this->decisions = $decisions;
        $this->kinds = $kinds;
        $this->knownCategoryNames = [];
        $paths = $this->staging->files($stagingId);
        $this->checksums = $this->staging->checksums($stagingId, array_values(array_filter(
            $paths,
            fn (string $path) => array_filter(Craft::cases(), fn (Craft $any) => $this->isSupported($path, $any)) !== [],
        )));
        $tree = $this->tree($paths);

        $roots = [];
        foreach ($tree['dirs'] as $dir) {
            $roots[] = $this->root($dir, $this->craftNamed($dir['name']) ?? $craft, allowCraftFolders: true);
        }

        return [
            'roots' => $roots,
            'inbox' => array_map(fn (string $name) => ['id' => self::id('f', $name), 'path' => $name, 'name' => $name], $tree['files']),
        ];
    }

    /**
     * A root (the top folder or a library folder under it): no category of its own. A root
     * that is a pattern folder by the rules becomes that pattern.
     *
     * @param  array{name: string, path: string, dirs: array<string, mixed>, files: list<string>}  $dir
     */
    private function root(array $dir, Craft $craft, bool $allowCraftFolders): array
    {
        $decision = $this->decide($dir, $craft);
        if ($decision === 'pattern' && $allowCraftFolders) {
            return $this->pattern($dir, $craft, []);
        }

        return [
            'kind' => 'root',
            'id' => self::id('n', $dir['path']),
            'name' => $dir['name'],
            'path' => $dir['path'],
            'craft' => $craft->value,
            'uncertain' => $decision === 'uncertain',
            // A library folder stays a root; it is no pattern folder of its own.
            'toggle' => $allowCraftFolders && $dir['dirs'] === [],
            'children' => $this->contents($dir, $craft, null, false, [], $allowCraftFolders),
        ];
    }

    /**
     * @param  list<string>  $categoryNames  category path of $dir, for display
     * @return list<array<string, mixed>>
     */
    private function contents(array $dir, Craft $craft, ?int $parentId, bool $parentIsNew, array $categoryNames, bool $allowCraftFolders = false): array
    {
        $children = [];
        foreach ($dir['dirs'] as $sub) {
            $subCraft = $allowCraftFolders ? $this->craftNamed($sub['name']) : null;
            $children[] = $subCraft
                ? $this->root($sub, $subCraft, allowCraftFolders: false)
                : $this->folder($sub, $craft, $parentId, $parentIsNew, $categoryNames);
        }
        foreach ($dir['files'] as $name) {
            $children[] = $this->looseFile($this->join($dir['path'], $name), $name, $craft, $categoryNames);
        }

        return $children;
    }

    private function folder(array $dir, Craft $craft, ?int $parentId, bool $parentIsNew, array $categoryNames): array
    {
        $decision = $this->decide($dir, $craft);
        if ($decision === 'pattern') {
            return $this->pattern($dir, $craft, $categoryNames);
        }

        $existing = $parentIsNew ? null : $this->existingCategory($craft, $parentId, $dir['name']);
        $names = [...$categoryNames, $existing?->name ?? $dir['name']];

        return [
            'kind' => 'category',
            'id' => self::id('n', $dir['path']),
            'name' => $dir['name'],
            'path' => $dir['path'],
            'craft' => $craft->value,
            'existing_id' => $existing?->id,
            'category_path' => implode(' › ', $names),
            'uncertain' => $decision === 'uncertain',
            'toggle' => $dir['dirs'] === [],
            'children' => $this->contents($dir, $craft, $existing?->id, $existing === null, $names),
        ];
    }

    /**
     * "category" (has subfolders, or forced), "pattern" (forced, an image, or a keyword in
     * the name of a file that is taken over; "plotter.svg" alone makes no pattern) or
     * "uncertain".
     */
    private function decide(array $dir, Craft $craft): string
    {
        if ($dir['dirs'] !== []) {
            return 'category';
        }
        $forced = $this->decisions[$dir['path']] ?? null;
        if ($forced === 'pattern' || $forced === 'category') {
            return $forced;
        }
        foreach ($dir['files'] as $name) {
            $path = $this->join($dir['path'], $name);
            if ($this->isImage($path, $name, $craft) || ($this->isSupported($name, $craft) && ! $this->isSkippedSupplement($path, $name) && $this->suggester->hasKeyword($name, $craft))) {
                return 'pattern';
            }
        }
        if (self::isDownloadName($dir['name']) && in_array($craft, [Craft::Knitting, Craft::Crochet], true)) {
            return 'pattern';
        }
        if ($this->isSinglePdfPattern($dir, $craft)) {
            return 'pattern';
        }

        return 'uncertain';
    }

    /** A pattern folder: its files with suggested properties, its images and the cover. */
    private function pattern(array $dir, Craft $craft, array $categoryNames): array
    {
        $files = [];
        $images = [];
        $skipped = [];
        foreach ($dir['files'] as $name) {
            $path = $this->join($dir['path'], $name);
            $switchable = $this->images->isSwitchable($name, $craft);
            if ($this->isImage($path, $name, $craft)) {
                $images[] = ['id' => self::id('i', $path), 'path' => $path, 'name' => $name, 'size' => filesize($this->staging->path($this->stagingId, $path)), 'switchable' => $switchable];
            } elseif ($this->isSkippedSupplement($path, $name)) {
                $skipped[] = $this->skipped($path, $name, 'shop_supplement') + ['switchable' => true];
            } elseif ($this->isSupported($name, $craft)) {
                $files[] = $this->file($path, $name) + ['switchable' => $switchable, 'supplement' => ShopSupplements::is($name)];
            } else {
                $skipped[] = $this->skipped($path, $name, 'unsupported');
            }
        }

        $own = $this->suggestCraft($craft, [$dir['name'], ...$dir['files']]);
        $properties = $this->suggester->suggest(array_column($files, 'name'), $own, inspect: $this->inspector(array_column($files, 'path')));
        foreach ($files as $index => $file) {
            $files[$index] += [
                'content_type' => $file['supplement'] ? ContentType::Instructions->value : $properties[$index]->contentType->value,
                'paper_format' => $properties[$index]->paperFormat->value,
                'has_layers' => $properties[$index]->hasLayers,
                'guessed' => $properties[$index]->guessed,
                'language' => $properties[$index]->language,
            ];
        }

        return [
            'kind' => 'pattern',
            'id' => self::id('n', $dir['path']),
            'title' => $this->titles->clean($original = $this->folderTitle($dir, $craft)),
            'original' => $original,
            'path' => $dir['path'],
            'toggle' => true,
            ...$this->craftFields($craft, $own),
            'category_path' => implode(' › ', $categoryNames),
            'files' => $files,
            'images' => $images,
            'cover' => $this->images->coverIndex(array_column($images, 'name')),
            // Every file exists already: the pattern is most likely there.
            'duplicate' => $files !== [] && array_filter($files, fn (array $file) => $file['duplicate_of'] === null) === [],
            'children' => $skipped,
        ];
    }

    /**
     * The title of a pattern folder: its name, unless that is a download name
     * ("wollshop_12345") or the folder is a pattern only because it holds a single PDF
     * (knitting, crochet): then the name of the (first) PDF is better ("Root/", "Neu/").
     */
    private function folderTitle(array $dir, Craft $craft): string
    {
        if (self::isDownloadName($dir['name']) || $this->isSinglePdfPattern($dir, $craft)) {
            foreach ($dir['files'] as $name) {
                if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf' && ! ShopSupplements::is($name)) {
                    return pathinfo($name, PATHINFO_FILENAME);
                }
            }
        }

        return $dir['name'];
    }

    /**
     * Knitting and crochet: a folder without subfolders that is a pattern only because it
     * holds exactly one PDF (shop supplements not counted): no forced decision, no image or
     * keyword, no download name, and not named like a known category ("Socken/" stays a
     * category, its PDF a pattern with one file).
     */
    private function isSinglePdfPattern(array $dir, Craft $craft): bool
    {
        if (! in_array($craft, [Craft::Knitting, Craft::Crochet], true) || $dir['dirs'] !== []
            || isset($this->decisions[$dir['path']]) || self::isDownloadName($dir['name'])
            || ShopSupplements::countPdfs($dir['files']) !== 1 || $this->isKnownCategoryName($craft, $dir['name'])) {
            return false;
        }
        foreach ($dir['files'] as $name) {
            $path = $this->join($dir['path'], $name);
            if ($this->isImage($path, $name, $craft) || ($this->isSupported($name, $craft) && ! $this->isSkippedSupplement($path, $name) && $this->suggester->hasKeyword($name, $craft))) {
                return false;
            }
        }

        return true;
    }

    /** A folder name that is a category of this library (any level, either language) or a category synonym. */
    private function isKnownCategoryName(Craft $craft, string $name): bool
    {
        $wanted = self::normalise($name);
        foreach (config('import.category_synonyms') as $from => $to) {
            if (self::normalise($from) === $wanted || self::normalise($to) === $wanted) {
                return true;
            }
        }

        $this->knownCategoryNames[$craft->value] ??= Category::query()->where('craft', $craft)->get(['name_de', 'name_en'])
            ->flatMap(fn (Category $category) => [self::normalise((string) $category->name_de), self::normalise((string) $category->name_en)])
            ->filter()->unique()->values()->all();

        return in_array($wanted, $this->knownCategoryNames[$craft->value], true);
    }

    /** A folder named like a shop download: a word, "_" and an order number. */
    private static function isDownloadName(string $name): bool
    {
        return preg_match(config('import.download_folder_pattern'), $name) === 1;
    }

    /** A file directly in a category or root folder. */
    private function looseFile(string $path, string $name, Craft $craft, array $categoryNames): array
    {
        if ($this->isImage($path, $name, $craft)) {
            return $this->skipped($path, $name, 'image_outside_pattern');
        }
        if (! $this->isSupported($name, $craft)) {
            return $this->skipped($path, $name, 'unsupported');
        }
        if ($this->isSkippedSupplement($path, $name)) {
            return $this->skipped($path, $name, 'shop_supplement') + ['switchable' => true];
        }
        $supplement = ShopSupplements::is($name);

        $file = $this->file($path, $name);
        if ($file['duplicate_of'] !== null) {
            return $this->skipped($path, $name, 'duplicate', $file['duplicate_of']);
        }
        $own = $this->suggestCraft($craft, [$name]);
        $properties = $this->suggester->suggest([$name], $own, inspect: $this->inspector([$path]))[0];

        return [
            'kind' => 'pattern',
            'id' => self::id('n', $path),
            'title' => $this->titles->clean(pathinfo($name, PATHINFO_FILENAME)),
            'path' => $path,
            'toggle' => false,
            ...$this->craftFields($craft, $own),
            'category_path' => implode(' › ', $categoryNames),
            'files' => [$file + [
                'supplement' => $supplement,
                'content_type' => $supplement ? ContentType::Instructions->value : $properties->contentType->value,
                'paper_format' => $properties->paperFormat->value,
                'has_layers' => $properties->hasLayers,
                'guessed' => $properties->guessed,
                'language' => $properties->language,
            ]],
            'images' => [],
            'cover' => null,
            'duplicate' => false,
            'children' => [],
        ];
    }

    /**
     * Release 4: knitting or crochet, whichever the names point to (parts of words, umlauts
     * folded); the library of the folder tree without a match, with matches for both, and
     * for every other library.
     *
     * @param  list<string>  $names  folder and file names of the pattern
     */
    private function suggestCraft(Craft $craft, array $names): Craft
    {
        if (! in_array($craft, self::YARN_CRAFTS, true)) {
            return $craft;
        }
        $text = self::normalise(implode(' ', $names));
        $found = array_values(array_filter(self::YARN_CRAFTS, function (Craft $candidate) use ($text) {
            foreach (config('import.craft_keywords.'.$candidate->value, []) as $word) {
                if (str_contains($text, self::normalise($word))) {
                    return true;
                }
            }

            return false;
        }));

        return count($found) === 1 ? $found[0] : $craft;
    }

    /** The library of a pattern node, the one of its folder tree and whether the preview may switch it. */
    private function craftFields(Craft $folder, Craft $own): array
    {
        return [
            'craft' => $own->value,
            'folder_craft' => $folder->value,
            'craft_switch' => in_array($folder, self::YARN_CRAFTS, true),
        ];
    }

    /**
     * A pattern file with its checksum and, if it exists already, where.
     *
     * @return array{id: string, path: string, name: string, size: int, checksum: string, duplicate_of: ?array{id: ?int, title: ?string, path: ?string}}
     */
    private function file(string $path, string $name): array
    {
        $absolute = $this->staging->path($this->stagingId, $path);
        $checksum = $this->checksums[$path] ?? hash_file('sha256', $absolute);

        $duplicateOf = null;
        $existing = PatternFile::with('pattern')->where('checksum_sha256', $checksum)->first();
        if ($existing) {
            $duplicateOf = ['id' => $existing->pattern_id, 'title' => $existing->pattern->title, 'path' => null];
        } elseif (isset($this->seen[$checksum])) {
            $duplicateOf = ['id' => null, 'title' => null, 'path' => $this->seen[$checksum]];
        } else {
            $this->seen[$checksum] = $path;
        }

        return ['id' => self::id('f', $path), 'path' => $path, 'name' => $name, 'size' => filesize($absolute), 'checksum' => $checksum, 'duplicate_of' => $duplicateOf];
    }

    /**
     * The PDF facts of these files by index, read (and remembered in the staging area)
     * only when the suggester asks.
     *
     * @param  list<string>  $paths
     */
    private function inspector(array $paths): \Closure
    {
        return fn (int $index) => $this->staging->pdfFacts($this->stagingId, $paths[$index], $this->inspector);
    }

    private function skipped(string $path, string $name, string $reason, ?array $duplicateOf = null): array
    {
        return ['kind' => 'skipped', 'id' => self::id('s', $path), 'path' => $path, 'name' => $name, 'reason' => $reason, 'duplicate_of' => $duplicateOf];
    }

    /** A shop supplement that is not switched to be taken over in the preview. */
    private function isSkippedSupplement(string $path, string $name): bool
    {
        return ShopSupplements::is($name) && ($this->kinds[$path] ?? 'skip') !== 'file';
    }

    private function isSupported(string $name, Craft $craft): bool
    {
        $extensions = config('import.supported_extensions.'.$craft->value) ?? ['pdf'];

        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $extensions, true);
    }

    /** An image of the pattern by the rules, or as switched in the preview (PNG in plotting). */
    private function isImage(string $path, string $name, Craft $craft): bool
    {
        if ($this->images->isSwitchable($name, $craft) && isset($this->kinds[$path])) {
            return $this->kinds[$path] === 'image';
        }

        return $this->images->isImage($name, $craft);
    }

    /** The category of this library with this name under $parentId, in either language or via a synonym. */
    private function existingCategory(Craft $craft, ?int $parentId, string $name): ?Category
    {
        $wanted = [self::normalise($name)];
        foreach (config('import.category_synonyms') as $from => $to) {
            if (self::normalise($from) === $wanted[0]) {
                $wanted[] = self::normalise($to);
            }
        }

        return Category::query()
            ->where('craft', $craft)
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->get()
            ->first(fn (Category $category) => array_intersect($wanted, [
                self::normalise((string) $category->name_de),
                self::normalise((string) $category->name_en),
            ]) !== []);
    }

    /** The library a folder is named after (Nähen, Stricken, Häkeln or the English names). */
    private function craftNamed(string $name): ?Craft
    {
        $name = self::normalise($name);
        foreach (Craft::cases() as $craft) {
            foreach (['de', 'en'] as $locale) {
                if (self::normalise(__('crafts.'.$craft->value, locale: $locale)) === $name) {
                    return $craft;
                }
            }
        }

        return null;
    }

    private static function normalise(string $text): string
    {
        // Apostrophes are dropped, so "Women's" (also with ’) compares like "womens".
        return trim(strtr(SearchText::fold($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', "'" => '', '’' => '']));
    }

    /** A short key for a path that Livewire can use in property paths (no dots or slashes). */
    public static function id(string $prefix, string $path): string
    {
        return $prefix.substr(hash('xxh128', $path), 0, 16);
    }

    private function join(string $dir, string $name): string
    {
        return $dir === '' ? $name : "{$dir}/{$name}";
    }

    /**
     * Nested folders from relative paths, subfolders and files sorted naturally.
     * System files (.DS_Store …), hidden files and __MACOSX folders are left out.
     *
     * @param  list<string>  $paths
     */
    private function tree(array $paths): array
    {
        $root = ['name' => '', 'path' => '', 'dirs' => [], 'files' => []];
        foreach ($paths as $path) {
            $segments = explode('/', $path);
            $name = array_pop($segments);
            if ($this->ignored($name) || in_array('__MACOSX', $segments, true)) {
                continue;
            }
            $node = &$root;
            foreach ($segments as $segment) {
                $node['dirs'][$segment] ??= ['name' => $segment, 'path' => $this->join($node['path'], $segment), 'dirs' => [], 'files' => []];
                $node = &$node['dirs'][$segment];
            }
            $node['files'][] = $name;
            unset($node);
        }

        $root = $this->sorted($root);
        // The root itself (no name) is never merged; its folders may be.
        $root['dirs'] = array_map(fn (array $sub) => $this->unwrapped($sub), $root['dirs']);

        return $root;
    }

    /**
     * Merges wrapper folders (exactly one subfolder, nothing else) into their subfolder when
     * the wrapper is named like a download or both names are the same apart from case,
     * spaces and "_ - .". The subfolder keeps its path (the files live there); the name is
     * the nicer one: never a download name, otherwise preferably one with spaces.
     */
    private function unwrapped(array $dir): array
    {
        $dir['dirs'] = array_map(fn (array $sub) => $this->unwrapped($sub), $dir['dirs']);
        if ($dir['files'] !== [] || count($dir['dirs']) !== 1) {
            return $dir;
        }
        $child = $dir['dirs'][0];
        $squash = fn (string $name) => preg_replace('/[\s_.\-]+/u', '', mb_strtolower($name));
        if (self::isDownloadName($dir['name'])) {
            return $child;
        }
        if ($squash($dir['name']) !== $squash($child['name'])) {
            return $dir;
        }
        if (! str_contains($child['name'], ' ') && str_contains($dir['name'], ' ')) {
            $child['name'] = $dir['name'];
        }

        return $child;
    }

    private function sorted(array $dir): array
    {
        // Like a file manager: umlauts in place ("Häkeln" before "Hosen"), numbers by value.
        $collator = new Collator('de');
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
        uksort($dir['dirs'], fn ($a, $b) => $collator->compare((string) $a, (string) $b));
        $dir['dirs'] = array_values(array_map(fn (array $sub) => $this->sorted($sub), $dir['dirs']));
        usort($dir['files'], fn ($a, $b) => $collator->compare($a, $b));

        return $dir;
    }

    private function ignored(string $name): bool
    {
        return str_starts_with($name, '.') || in_array(mb_strtolower($name), config('import.ignored_files'), true);
    }
}
