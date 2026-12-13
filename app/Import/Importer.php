<?php

namespace App\Import;

use App\Categories\CategoryService;
use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\InboxStore;
use App\Files\PatternFileStore;
use App\Files\PatternImageStore;
use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * "Übernehmen" of a folder import: creates categories, patterns, files and images of a
 * plan (ImportPlanner) in one transaction, then queues the tile images, checks the hints,
 * puts loose files and the rows sent there into the inbox and deletes the staging area.
 * The corrections of the preview (ImportEdits) are applied first. Duplicates, skipped
 * entries and rows left out stay out; categories with nothing to import below them are
 * not created.
 */
final class Importer
{
    /** @var array{patterns: int, categories: int, files: int, images: int, duplicates: int, skipped: int, inbox: int} */
    private array $counts;

    /** @var list<Pattern> */
    private array $created = [];

    /** @var list<array{path: string, name: string}> files of rows put into the inbox */
    private array $toInbox = [];

    private string $stagingId = '';

    public function __construct(
        private readonly ImportStaging $staging,
        private readonly CategoryService $categories,
        private readonly PatternFileStore $files,
        private readonly PatternImageStore $images,
    ) {}

    /**
     * @param  array{roots: list<array<string, mixed>>, inbox: list<array{path: string, name: string}>}  $plan
     * @param  array<string, array<string, mixed>>  $edits  corrections of the preview (ImportEdits)
     * @return array{patterns: int, categories: int, files: int, images: int, duplicates: int, skipped: int, inbox: int}
     */
    public function run(string $stagingId, array $plan, array $edits = []): array
    {
        $plan = ImportEdits::apply($plan, $edits);
        $this->stagingId = $stagingId;
        $this->counts = ['patterns' => 0, 'categories' => 0, 'files' => 0, 'images' => 0, 'duplicates' => 0, 'skipped' => 0, 'inbox' => 0];
        $this->created = [];
        $this->toInbox = [];

        try {
            DB::transaction(function () use ($plan) {
                foreach ($plan['roots'] as $node) {
                    $this->node($node, null);
                }
            });
        } catch (Throwable $error) {
            // The database rolled back; the copied files have to go by hand.
            foreach ($this->created as $pattern) {
                Storage::disk(PatternFile::DISK)->deleteDirectory((string) $pattern->id);
            }
            throw $error;
        }

        $thumbnails = app(ThumbnailGenerator::class);
        $titles = app(TitleSuggestions::class);
        $hints = app(HintChecker::class);
        foreach ($this->created as $pattern) {
            $thumbnails->queue($pattern);
            $titles->queue($pattern);
            $hints->refresh($pattern);
        }

        $inbox = app(InboxStore::class);
        foreach ([...$plan['inbox'], ...$this->toInbox] as $file) {
            $inbox->store($this->upload($file['path'], $file['name']));
            $this->counts['inbox']++;
        }

        $this->staging->delete($stagingId);

        return $this->counts;
    }

    private function node(array $node, ?int $categoryId): void
    {
        match ($node['kind']) {
            'root' => $this->children($node, null),
            'category' => $this->category($node, $categoryId),
            'pattern' => $this->pattern($node, $categoryId),
            'skipped' => $this->counts[$node['reason'] === 'duplicate' ? 'duplicates' : 'skipped']++,
        };
    }

    private function children(array $node, ?int $categoryId): void
    {
        foreach ($node['children'] ?? [] as $child) {
            $this->node($child, $categoryId);
        }
    }

    private function category(array $node, ?int $parentId): void
    {
        $id = $node['existing_id'];
        if ($id === null && $node['action'] === 'import' && $this->hasPatterns($node)) {
            [$de, $en] = app()->getLocale() === 'en' ? [null, $node['name']] : [$node['name'], null];
            $id = $this->categories->create(Craft::from($node['craft']), $parentId, $de, $en)->id;
            $this->counts['categories']++;
        }
        $this->children($node, $id);
    }

    private function pattern(array $node, ?int $categoryId): void
    {
        if ($node['duplicate']) {
            $this->counts['duplicates'] += count($node['files']);

            return;
        }

        // Files and images go by their own action: one can go to the inbox while the pattern
        // is left out; none is taken over unless the pattern is.
        $pattern = null;
        if ($node['action'] === 'import') {
            $pattern = Pattern::create([
                'craft' => Craft::from($node['craft']),
                'title' => $node['title'],
                'manufacturer_id' => Manufacturer::findOrCreateByName($node['manufacturer'] ?? '')?->id,
            ]);
            $this->created[] = $pattern;
            // Release 4: a pattern switched to the other library leaves this tree's category out.
            if ($categoryId !== null && ! ($node['categories_dropped'] ?? false)) {
                $pattern->categories()->attach($categoryId);
            }
        }

        foreach ($node['files'] as $file) {
            if ($file['duplicate_of'] !== null) {
                $this->counts['duplicates']++;

                continue;
            }
            if ($this->setAside($file) || $pattern === null) {
                continue;
            }
            $this->files->store($pattern, $this->upload($file['path'], $file['name']), new FileProperties(
                ContentType::from($file['content_type']),
                PaperFormat::from($file['paper_format']),
                (bool) $file['has_layers'],
                (bool) $file['guessed'],
                ($file['language'] ?? '') !== '' ? $file['language'] : null,
            ));
            $this->counts['files']++;
        }

        foreach ($node['images'] as $index => $image) {
            if ($this->setAside($image) || $pattern === null) {
                continue;
            }
            $stored = $this->images->store($pattern, $this->upload($image['path'], $image['name']));
            if ($index === $node['cover']) {
                $pattern->update(['cover_image_id' => $stored->id]);
            }
            $this->counts['images']++;
        }

        if ($pattern !== null) {
            $this->counts['patterns']++;
        }
        $this->children($node, null);
    }

    /** Whether a file or image stays out of the pattern: left out, or kept for the inbox. */
    private function setAside(array $entry): bool
    {
        if ($entry['action'] === 'inbox') {
            $this->toInbox[] = ['path' => $entry['path'], 'name' => $entry['name']];
        } elseif ($entry['action'] === 'skip') {
            $this->counts['skipped']++;
        }

        return $entry['action'] !== 'import';
    }

    /** Whether anything below this node becomes a pattern. */
    private function hasPatterns(array $node): bool
    {
        foreach ($node['children'] ?? [] as $child) {
            if (($child['kind'] === 'pattern' && $child['action'] === 'import') || $this->hasPatterns($child)) {
                return true;
            }
        }

        return false;
    }

    private function upload(string $path, string $name): UploadedFile
    {
        return new UploadedFile($this->staging->path($this->stagingId, $path), $name, null, null, true);
    }
}
