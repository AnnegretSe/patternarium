<?php

namespace App\Livewire;

use App\Categories\CategoryTree;
use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\FactSheetField;
use App\Enums\LibraryView;
use App\Enums\PaperFormat;
use App\Enums\ThumbnailStatus;
use App\Enums\TileSize;
use App\Hints\HintChecker;
use App\Livewire\Concerns\BulkSetsStatusAndDifficulty;
use App\Models\Category;
use App\Models\InboxFile;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use App\Support\MetadataFilter;
use App\Support\Preferences;
use App\Support\SearchText;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The grid with sidebar, search and filters. Every filter lives in the URL, so a filtered
 * view can be bookmarked; invalid values are ignored instead of showing nothing.
 *
 * Tile size and grid/list view are remembered per person or browser (Preferences). Patterns can be
 * selected (checkbox, Ctrl+click, Space) and then given a category, a tag or a
 * manufacturer in one go; there is deliberately no bulk delete.
 */
class Library extends Component
{
    // Release 2, ticket 08: status and difficulty in the multi-select.
    use BulkSetsStatusAndDifficulty;

    /** Release 3: the motif formats the plotting library filters by. */
    public const FILE_TYPES = ['svg', 'png'];

    /** Filter names in URL order; also the keys clearFilter() accepts. */
    public const FILTERS = ['category', 'tag', 'q', 'manufacturer', 'format', 'layers', 'filetype', 'hints', 'status', 'difficulty'];

    /** Category id, including its subcategories. */
    #[Url]
    public string $category = '';

    /** Tag id. */
    #[Url]
    public string $tag = '';

    /** Search words; every word must appear in title, manufacturer or a tag. */
    #[Url]
    public string $q = '';

    /** Manufacturer id. */
    #[Url]
    public string $manufacturer = '';

    /** Paper format a file must have (sewing only). */
    #[Url]
    public string $format = '';

    /** "1": only patterns with a layered file (sewing only). A string like the others, so
     *  that stray URL values such as "yes" are ignored instead of cast to true. */
    #[Url]
    public string $layers = '';

    /** Release 3: "svg" or "png", only patterns with a motif in that format (plotting only). */
    #[Url]
    public string $filetype = '';

    /** "1": only patterns with open hints ("Nacharbeiten"). */
    #[Url]
    public string $hints = '';

    /** Release 2, ticket 07: statuses of the current person, comma-separated, "none" = no status. */
    #[Url]
    public string $status = '';

    /** Release 2, ticket 07: difficulty levels, comma-separated, "none" = not set. */
    #[Url]
    public string $difficulty = '';

    /** Search bar and filter panel are collapsed by default (ticket 27). Not in the URL; the
     *  Alpine side changes them via $wire, so a re-render never collapses what is open. */
    public bool $searchOpen = false;

    public bool $filtersOpen = false;

    /** The filters were opened by the search, so closing the search closes them too. */
    public bool $filtersWithSearch = false;

    public string $view = '';

    public string $tileSize = '';

    /** @var list<int|string> ids of the selected patterns, all visible in the current view */
    public array $selected = [];

    public string $bulkCategory = '';

    public string $bulkTag = '';

    public string $bulkManufacturer = '';

    /** Result of the last bulk action, announced once. */
    public ?string $notice = null;

    public function mount(): void
    {
        $this->view = LibraryView::fromCookie(Preferences::get(LibraryView::COOKIE))->value;
        $this->tileSize = TileSize::fromCookie(Preferences::get(TileSize::COOKIE))->value;

        // "?search=1" comes from the magnifier in the header; an active search stays visible.
        $fromMagnifier = request()->query('search') === '1';
        $this->searchOpen = $fromMagnifier || SearchText::terms($this->q) !== [];
        $this->filtersOpen = $this->filtersWithSearch = $fromMagnifier;
    }

    public function updatedView(): void
    {
        $this->view = LibraryView::fromCookie($this->view)->value;
        Preferences::put(LibraryView::COOKIE, $this->view);
    }

    public function updatedTileSize(): void
    {
        $this->tileSize = TileSize::fromCookie($this->tileSize)->value;
        Preferences::put(TileSize::COOKIE, $this->tileSize);
    }

    public function clearSelection(): void
    {
        $this->reset('selected', 'bulkCategory', 'bulkTag', 'bulkManufacturer', ...$this->statusAndDifficultyBulkFields());
    }

    /** Adds a category to every selected pattern; only when all are of its library. */
    public function assignCategory(HintChecker $hints): void
    {
        $patterns = $this->selectedPatterns();
        $crafts = $patterns->pluck('craft')->unique();
        $this->validate([
            'bulkCategory' => ['required', Rule::exists('categories', 'id')->where('craft', $crafts->count() === 1 ? $crafts->first()->value : '')],
        ], attributes: ['bulkCategory' => __('categories.field')]);

        DB::transaction(fn () => $patterns->each(fn (Pattern $pattern) => $pattern->categories()->syncWithoutDetaching([(int) $this->bulkCategory])));
        $this->finishBulk($patterns, $hints, 'library.bulk.done_category', Category::find((int) $this->bulkCategory)->name);
    }

    /** Adds a tag (existing or new) to every selected pattern. */
    public function addTag(HintChecker $hints): void
    {
        $this->validate(['bulkTag' => ['required', 'string', 'max:100']], attributes: ['bulkTag' => __('tags.field')]);
        $patterns = $this->selectedPatterns();
        if ($patterns->isEmpty()) {
            return;
        }

        $tag = Tag::findOrCreateByName($this->bulkTag);
        DB::transaction(fn () => $patterns->each(fn (Pattern $pattern) => $pattern->tags()->syncWithoutDetaching([$tag->id])));
        $this->finishBulk($patterns, $hints, 'library.bulk.done_tag', $tag->name);
    }

    /** Sets the manufacturer (existing or new) of every selected pattern; empty removes it. */
    public function setManufacturer(HintChecker $hints): void
    {
        $this->validate(['bulkManufacturer' => ['nullable', 'string', 'max:255']], attributes: ['bulkManufacturer' => __('manufacturers.field')]);
        $patterns = $this->selectedPatterns();
        if ($patterns->isEmpty()) {
            return;
        }

        $manufacturer = Manufacturer::findOrCreateByName($this->bulkManufacturer);
        Pattern::whereKey($patterns->modelKeys())->update(['manufacturer_id' => $manufacturer?->id]);
        $this->finishBulk(
            $patterns,
            $hints,
            $manufacturer ? 'library.bulk.done_manufacturer' : 'library.bulk.done_no_manufacturer',
            $manufacturer?->name,
        );
    }

    /** Release 2, ticket 07: switches one value of the status or difficulty filter. */
    public function toggleFilterValue(string $name, string $value): void
    {
        $filter = MetadataFilter::tryFrom($name);
        if ($filter) {
            $this->{$filter->value} = $filter->toggle($this->{$filter->value}, $value);
        }
    }

    public function clearFilter(string $name): void
    {
        if (in_array($name, self::FILTERS, true)) {
            $this->reset($name);
        }
    }

    public function clearFilters(): void
    {
        $this->reset(...self::FILTERS);
    }

    /** @return Collection<int, Pattern> */
    private function selectedPatterns(): Collection
    {
        return Pattern::whereKey(array_map('intval', $this->selected))->get();
    }

    private function finishBulk(Collection $patterns, HintChecker $hints, string $message, ?string $name): void
    {
        foreach ($patterns as $pattern) {
            $hints->refresh($pattern);
        }
        $this->notice = trans_choice($message, $patterns->count(), ['name' => $name]);
        $this->clearSelection();
    }

    public function render(): View
    {
        $library = SelectedLibrary::current();
        $tree = CategoryTree::load($library);
        // A category of another library (or a stale id) is ignored rather than showing nothing.
        $activeCategory = ctype_digit($this->category) ? $tree->find((int) $this->category) : null;
        $activeTag = ctype_digit($this->tag) ? Tag::find((int) $this->tag) : null;
        $activeManufacturer = ctype_digit($this->manufacturer) ? Manufacturer::find((int) $this->manufacturer) : null;
        $sewing = $library === Craft::Sewing;
        $activeFormat = $sewing ? PaperFormat::tryFrom($this->format) : null;
        $activeLayers = $sewing && $this->layers === '1';
        $plotting = $library === Craft::Plotting;
        $activeFileType = $plotting && in_array($this->filetype, self::FILE_TYPES, true) ? $this->filetype : null;
        $terms = SearchText::terms($this->q);
        $activeHints = $this->hints === '1';
        // Release 2, ticket 07: status and difficulty, also under "All".
        $activeMetadata = [];
        foreach (MetadataFilter::cases() as $filter) {
            $activeMetadata[$filter->value] = $filter->parse($this->{$filter->value});
            $this->{$filter->value} = implode(',', $activeMetadata[$filter->value]);
        }

        $inLibrary = fn (): Builder => Pattern::query()->when($library, fn ($query) => $query->where('craft', $library));
        // Library and category: the tag chips offer every tag of this view.
        $inView = fn (): Builder => $inLibrary()->when($activeCategory, fn ($query) => $query->whereHas(
            'categories',
            fn ($categories) => $categories->whereIn('categories.id', $tree->subtreeIds($activeCategory->id)),
        ));

        $patterns = $inView()
            ->with(['coverImage', 'images', 'manufacturer', 'currentStatus'])
            ->withExists(['hints as has_open_hints' => fn ($hints) => $hints->open()])
            ->when($activeHints, fn ($query) => $query->whereHas('hints', fn ($hints) => $hints->open()))
            ->when($activeTag, fn ($query) => $query->whereHas('tags', fn ($tags) => $tags->whereKey($activeTag->id)))
            ->when($activeManufacturer, fn ($query) => $query->where('manufacturer_id', $activeManufacturer->id))
            ->when($activeFormat, fn ($query) => $query->whereHas('files', fn ($files) => $files->where('paper_format', $activeFormat)))
            ->when($activeLayers, fn ($query) => $query->whereHas('files', fn ($files) => $files->where('has_layers', true)))
            ->when($activeFileType, fn ($query) => $query->whereHas('files', fn ($files) => $files
                ->whereRaw('lower(original_name) LIKE ?', ['%.'.$activeFileType])))
            ->tap(fn (Builder $query) => $this->search($query, $terms))
            ->tap(fn (Builder $query) => MetadataFilter::Status->apply($query, $activeMetadata['status']))
            ->tap(fn (Builder $query) => MetadataFilter::Difficulty->apply($query, $activeMetadata['difficulty']))
            ->latest()
            ->latest('id')
            ->get();

        // Only what can be seen stays selected, so a bulk action never reaches hidden patterns.
        $this->selected = array_values(array_intersect(array_map('intval', $this->selected), $patterns->modelKeys()));
        $selection = $patterns->whereIn('id', $this->selected);
        $selectedCrafts = $selection->pluck('craft')->unique()->values();
        $bulkCraft = $selectedCrafts->count() === 1 ? $selectedCrafts->first() : null;

        return view('livewire.library', [
            'patterns' => $patterns,
            'libraryView' => LibraryView::fromCookie($this->view),
            'tileSizeCase' => TileSize::fromCookie($this->tileSize),
            'views' => LibraryView::cases(),
            'tileSizes' => TileSize::cases(),
            'bulkCraft' => $bulkCraft,
            'bulkCategories' => $bulkCraft ? CategoryTree::load($bulkCraft)->flatten($bulkCraft) : [],
            'allManufacturers' => $this->selected !== [] ? Manufacturer::orderBy('name')->pluck('name') : collect(),
            'allTags' => $this->selected !== [] ? Tag::all()->map->name->sort(SORT_NATURAL | SORT_FLAG_CASE)->values() : collect(),
            'showCraft' => $library === null,
            'hasPendingThumbnails' => $inLibrary()->where('thumbnail_status', ThumbnailStatus::Pending)->exists(),
            'tree' => $tree,
            'sidebarCrafts' => $library ? [$library] : Craft::cases(),
            'activeCategory' => $activeCategory,
            'activePath' => $activeCategory ? $tree->path($activeCategory->id) : [],
            'activeTag' => $activeTag,
            'filterTags' => Tag::usedBy($inView()),
            'manufacturers' => Manufacturer::query()
                ->whereIn('id', $inLibrary()->whereNotNull('manufacturer_id')->select('manufacturer_id'))
                ->get()
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'showFileFilters' => $sewing,
            'showFileTypeFilter' => $plotting,
            'fileTypes' => self::FILE_TYPES,
            'inboxCount' => InboxFile::count(),
            'hintsCount' => $inLibrary()->whereHas('hints', fn ($hints) => $hints->open())->count(),
            'paperFormats' => PaperFormat::cases(),
            'chips' => [
                ...$this->chips($activeCategory ? $tree->path($activeCategory->id) : [], $activeTag, $activeManufacturer, $activeFormat, $activeLayers, $activeHints, $activeFileType),
                ...$this->metadataChips($activeMetadata),
            ],
            'metadataFilters' => MetadataFilter::cases(),
            'activeMetadata' => $activeMetadata,
            'focusSearch' => request()->query('search') === '1',
            'filtered' => $activeCategory || $activeTag || $activeManufacturer || $activeFormat || $activeLayers || $activeFileType || $activeHints || $terms !== []
                || array_filter($activeMetadata) !== [],
        ])->title(__('library.title'));
    }

    /**
     * The library URL with the current filters, changed by $changes (null removes one).
     *
     * @param  array<string, string|int|null>  $changes
     */
    public function urlWith(array $changes): string
    {
        $params = [];
        foreach (self::FILTERS as $name) {
            $value = array_key_exists($name, $changes) ? $changes[$name] : $this->{$name};
            if ($value === null || $value === '') {
                continue;
            }
            $params[$name] = $value;
        }

        return route('library', $params);
    }

    /**
     * Every word must match the title, the manufacturer, a tag name (either language) or
     * the fact sheet text except the sizes; in plotting also a motif filename.
     *
     * @param  list<string>  $terms
     */
    private function search(Builder $query, array $terms): void
    {
        $fold = SearchText::SQL_FUNCTION;

        foreach ($terms as $term) {
            $like = SearchText::containsPattern($term);
            $query->where(fn (Builder $any) => $any
                ->whereRaw("{$fold}(patterns.title) LIKE ? ESCAPE '\\'", [$like])
                ->orWhereHas('manufacturer', fn ($m) => $m->whereRaw("{$fold}(manufacturers.name) LIKE ? ESCAPE '\\'", [$like]))
                ->orWhereHas('tags', fn ($t) => $t
                    ->whereRaw("{$fold}(tags.name_de) LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("{$fold}(tags.name_en) LIKE ? ESCAPE '\\'", [$like]))
                // Fact sheet text (release 2), except the sizes.
                ->orWhere(function (Builder $factSheet) use ($fold, $like) {
                    foreach (FactSheetField::searchable() as $field) {
                        $factSheet->orWhereRaw("{$fold}(patterns.{$field->value}) LIKE ? ESCAPE '\\'", [$like]);
                    }
                })
                // Release 3: in plotting also the filenames of the motifs ("stern.svg").
                ->orWhere(fn (Builder $plotting) => $plotting
                    ->where('patterns.craft', Craft::Plotting)
                    ->whereHas('files', fn ($files) => $files
                        ->where('content_type', ContentType::Motif)
                        ->whereRaw("{$fold}(pattern_files.original_name) LIKE ? ESCAPE '\\'", [$like]))));
        }
    }

    /**
     * Active filters as removable chips.
     *
     * @param  list<Category>  $categoryPath
     * @return list<array{name: string, label: string}>
     */
    private function chips(array $categoryPath, ?Tag $tag, ?Manufacturer $manufacturer, ?PaperFormat $format, bool $layers, bool $hints, ?string $fileType = null): array
    {
        $chips = [];
        if ($categoryPath !== []) {
            $chips[] = ['name' => 'category', 'label' => implode(' → ', array_map(fn ($c) => $c->name, $categoryPath))];
        }
        if ($tag) {
            $chips[] = ['name' => 'tag', 'label' => $tag->name];
        }
        if (SearchText::terms($this->q) !== []) {
            $chips[] = ['name' => 'q', 'label' => __('library.filters.search_chip', ['term' => trim($this->q)])];
        }
        if ($manufacturer) {
            $chips[] = ['name' => 'manufacturer', 'label' => $manufacturer->name];
        }
        if ($format) {
            $chips[] = ['name' => 'format', 'label' => __('library.filters.format_chip', ['format' => $format->label()])];
        }
        if ($layers) {
            $chips[] = ['name' => 'layers', 'label' => __('library.filters.layers')];
        }
        if ($fileType) {
            $chips[] = ['name' => 'filetype', 'label' => __('library.filters.file_type_chip', ['type' => strtoupper($fileType)])];
        }
        if ($hints) {
            $chips[] = ['name' => 'hints', 'label' => __('library.filters.hints')];
        }

        return $chips;
    }

    /**
     * Release 2, ticket 07: one chip per active status or difficulty filter, e.g.
     * "Status: will ich machen, in Arbeit".
     *
     * @param  array<string, list<string>>  $active
     * @return list<array{name: string, label: string}>
     */
    private function metadataChips(array $active): array
    {
        $chips = [];
        foreach (MetadataFilter::cases() as $filter) {
            $values = $active[$filter->value] ?? [];
            if ($values !== []) {
                $chips[] = ['name' => $filter->value, 'label' => __('library.filters.'.$filter->value.'_chip', [
                    'values' => implode(', ', array_map(fn (string $value) => $filter->label($value), $values)),
                ])];
            }
        }

        return $chips;
    }
}
