<?php

namespace App\Livewire;

use App\Categories\CategoryTree;
use App\Enums\ContentType;
use App\Enums\PatternStatus;
use App\Files\Motifs;
use App\Files\PatternImageStore;
use App\Hints\HintChecker;
use App\Models\Category;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\Tag;
use App\Patterns\DeletePattern;
use App\Support\CurrentUser;
use App\Support\Login;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class ShowPattern extends Component
{
    use WithFileUploads;

    public Pattern $pattern;

    /** Upload target of the gallery's file input and drop zone. */
    public array $newImages = [];

    public function updatedNewImages(PatternImageStore $images): void
    {
        $this->validate(
            ['newImages.*' => $images->rules()],
            attributes: ['newImages.*' => __('images.image')],
        );

        foreach ($this->newImages as $upload) {
            $images->store($this->pattern, $upload);
        }
        $this->newImages = [];

        $images->assignCoverIfMissing($this->pattern);
        $this->refreshHints();
    }

    public function setCover(int $imageId): void
    {
        $image = $this->pattern->images()->findOrFail($imageId);
        $this->pattern->update(['cover_image_id' => $image->id]);
        $this->refreshHints();
    }

    public function deleteImage(int $imageId, PatternImageStore $images): void
    {
        $images->delete($this->pattern->images()->findOrFail($imageId));
        $this->pattern->refresh();
        $this->refreshHints();
    }

    /**
     * Release 2, ticket 04: switches the status in place; choosing the current one
     * again removes it. Unknown values are ignored.
     */
    public function setStatus(string $value): void
    {
        $status = PatternStatus::tryFrom($value);
        if ($status === null) {
            return;
        }

        $this->pattern->setStatus($this->pattern->status === $status ? null : $status);
    }

    public function dismissHint(int $hintId): void
    {
        $this->pattern->hints()->findOrFail($hintId)->dismiss();
    }

    private function refreshHints(): void
    {
        app(HintChecker::class)->refresh($this->pattern);
    }

    /** "Nacharbeiten" box on the detail page: collapsed by default (ticket 28). */
    public bool $hintsOpen = false;

    public string $commentBody = '';

    /** Typed tag; Enter adds it at once (SPEC wish, ticket 25). */
    public string $tagInput = '';

    /** @var list<string> */
    public array $tagSuggestions = [];

    public function updatedTagInput(): void
    {
        $this->tagSuggestions = Tag::suggestionsFor($this->tagInput, $this->pattern->tags->map->name->all());
    }

    /** Adds the typed tag and saves; a known one (either language, any case) is reused. */
    public function addTag(): void
    {
        $this->validate(['tagInput' => ['required', 'string', 'max:100']], attributes: ['tagInput' => __('tags.field')]);

        $tag = Tag::findOrCreateByName($this->tagInput);
        if ($tag !== null) {
            $this->pattern->tags()->syncWithoutDetaching([$tag->id]);
            $this->pattern->unsetRelation('tags');
        }
        $this->reset('tagInput', 'tagSuggestions');
    }

    /** Takes the tag off this pattern; the tag itself stays for the others. */
    public function removeTag(int $tagId): void
    {
        $this->pattern->tags()->detach($tagId);
        $this->pattern->unsetRelation('tags');
    }

    public function addComment(): void
    {
        $this->commentBody = trim($this->commentBody);
        $this->validate(
            ['commentBody' => ['required', 'string', 'max:5000']],
            [],
            ['commentBody' => __('comments.field')],
        );

        $this->pattern->comments()->create(['body' => $this->commentBody, 'user_id' => CurrentUser::id()]);
        $this->reset('commentBody');
    }

    public function deleteComment(int $commentId): void
    {
        $this->pattern->comments()->findOrFail($commentId)->delete();
    }

    public function deletePattern(bool $filesToInbox = false): void
    {
        $title = $this->pattern->title;
        app(DeletePattern::class)($this->pattern, $filesToInbox);

        session()->flash('status', __($filesToInbox ? 'patterns.delete.deleted_to_inbox' : 'patterns.delete.deleted', ['title' => $title]));
        $this->redirectRoute('library', navigate: true);
    }

    /**
     * Every category of the pattern as its path from the root, sorted by that path.
     *
     * @return list<list<Category>>
     */
    private function categoryPaths(): array
    {
        $tree = CategoryTree::load($this->pattern->craft);

        return $this->pattern->categories()->pluck('categories.id')
            ->map(fn (int $id) => $tree->path($id))
            ->filter()
            ->sortBy(fn (array $path) => implode(' / ', array_map(fn (Category $c) => $c->name, $path)), SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Release 3: the motif grid (ticket 04). Each motif with its preview URLs, or none
     * while the preview is missing (being made, or the format has none).
     *
     * @return list<array{name: string, files: list<PatternFile>, grid: ?string, large: ?string}>
     */
    private function motifGrid(): array
    {
        $disk = Storage::disk(PatternFile::DISK);
        $version = $this->pattern->thumbnail_updated_at?->timestamp;

        return array_map(function (array $motif) use ($disk, $version) {
            $preview = $motif['preview'];
            $ready = $preview !== null && $disk->exists($preview->motifPreviewPath('grid'));

            return [
                'name' => $motif['name'],
                'files' => $motif['files'],
                'grid' => $ready ? route('pattern-files.motif', [$preview, 'grid', 'v' => $version]) : null,
                'large' => $ready ? route('pattern-files.motif', [$preview, 'large', 'v' => $version]) : null,
            ];
        }, Motifs::of($this->pattern));
    }

    public function render(): View
    {
        $files = $this->pattern->files()->get();

        // Fixed group order; within a group files in the UI language first (release 4), then
        // by name so that parts (outer fabric / lining, trousers / top) line up. Natural
        // order: "Teil 9" before "Teil 10".
        $locale = app()->getLocale();
        $groups = collect(ContentType::cases())
            ->map(fn (ContentType $type) => [
                'type' => $type,
                'files' => $files
                    ->filter(fn ($file) => $file->content_type === $type)
                    ->sortBy('original_name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->sortBy(fn ($file) => $file->language === $locale ? 0 : 1)
                    ->values(),
            ])
            ->filter(fn (array $group) => $group['files']->isNotEmpty())
            ->map(fn (array $group) => $group + [
                'motifs' => $group['type'] === ContentType::Motif ? Motifs::group($group['files']) : null,
            ])
            ->values();

        return view('livewire.show-pattern', [
            'groups' => $groups,
            'images' => $this->pattern->images()->orderBy('id')->get(),
            'motifGrid' => $this->motifGrid(),
            'categoryPaths' => $this->categoryPaths(),
            'hints' => $this->pattern->hints()->open()->with('relatedPattern')->orderBy('id')->get(),
            'comments' => $this->pattern->comments()->with('author')->get(),
            'showCommentAuthors' => Login::enabled(),
            'tags' => $this->pattern->tags()->get()->sortBy(fn ($tag) => $tag->name, SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ])->title($this->pattern->title);
    }
}
