<?php

namespace App\Livewire;

use App\Categories\CategoryTree;
use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Enums\FactSheetField;
use App\Enums\PaperFormat;
use App\Enums\PatternStatus;
use App\Files\Duplicates;
use App\Files\FileProperties;
use App\Files\FilePropertySuggester;
use App\Files\InboxStore;
use App\Files\LanguageSuggester;
use App\Files\PatternFileStore;
use App\Files\PatternImageStore;
use App\Files\PdfFacts;
use App\Files\PdfInspector;
use App\Files\TitleSuggester;
use App\Files\TitleSuggestions;
use App\Livewire\Concerns\EditsStatus;
use App\Models\Category;
use App\Models\InboxFile;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use App\Uploads\LivewireTemporaryFiles;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The shared mask of "Anlegen" and "Bearbeiten": library, title, new files with
 * suggested properties, new images with cover choice. Subclasses add what differs.
 */
abstract class PatternForm extends Component
{
    use EditsStatus;
    use WithFileUploads;

    public string $craft = '';

    public string $title = '';

    /** Typed manufacturer name; empty means none. Matched case-insensitively on save. */
    public string $manufacturer = '';

    /** @var list<string> Existing manufacturers matching what was typed. */
    public array $manufacturerSuggestions = [];

    /** @var list<string> Chosen tags by display name; new ones are created on save. */
    public array $tags = [];

    public string $tagInput = '';

    /** @var list<string> Existing tags matching. */
    public array $tagSuggestions = [];

    /** @var list<int|string> Chosen categories, all of the selected library. */
    public array $categoryIds = [];

    /**
     * The choice per library while switching back and forth in the form, so going
     * back restores it. Nothing is lost in the database before saving.
     *
     * @var array<string, list<int|string>>
     */
    public array $categoryIdsByCraft = [];

    /** Upload target of the file input and the drop zone; moved into $uploads at once. */
    public array $newFiles = [];

    /** @var list<TemporaryUploadedFile> */
    public array $uploads = [];

    /**
     * One row per new upload, same index: the editable file properties.
     *
     * @var list<array{name: string, size: int, content_type: string, paper_format: string, has_layers: bool, guessed: bool, manual: bool}>
     */
    public array $rows = [];

    /** @var list<TemporaryUploadedFile> Images, separated from the pattern files by extension. */
    public array $imageUploads = [];

    /** @var list<array{name: string, size: int}> */
    public array $imageRows = [];

    /**
     * Uploads that came from the inbox: temporary filename => inbox file id. Those inbox
     * files leave the inbox once the form is saved with them (SPEC: Eingang).
     *
     * @var array<string, int>
     */
    #[Locked]
    public array $fromInbox = [];

    /** Index in $imageRows of the image that becomes the cover; null keeps the current one. */
    public ?int $coverIndex = null;

    /**
     * Fact sheet text per field (column => text). Holds the fields of every library, so
     * values of a hidden library survive a switch and are saved unchanged.
     *
     * @var array<string, string|null>
     */
    public array $factSheet = [];

    /** Difficulty value of App\Enums\Difficulty; empty means not set (ticket 05). */
    public string $difficulty = '';

    abstract protected function heading(): string;

    abstract protected function cancelUrl(): string;

    /**
     * Content of the files the pattern already has; they shape the suggestions.
     *
     * @return list<ContentType>
     */
    protected function existingContentTypes(): array
    {
        return [];
    }

    /**
     * Title suggestions already read from the pattern's stored instructions (ticket 01).
     *
     * @return list<string>
     */
    protected function storedTitleSuggestions(): array
    {
        return [];
    }

    /**
     * Title suggestions for this form: the stored ones, else read right away from a newly
     * uploaded instructions (or combined) PDF, which belongs to no pattern yet. The result
     * is kept in the row, so the PDF is read once.
     *
     * @return list<string>
     */
    protected function titleSuggestions(): array
    {
        $stored = $this->storedTitleSuggestions();
        if ($stored !== []) {
            return $stored;
        }

        foreach ([ContentType::Instructions, ContentType::Combined] as $type) {
            foreach ($this->rows as $index => $row) {
                if ($row['content_type'] !== $type->value || strtolower(pathinfo($row['name'], PATHINFO_EXTENSION)) !== 'pdf') {
                    continue;
                }
                if (! array_key_exists('titles', $row)) {
                    $path = isset($this->uploads[$index]) ? $this->uploads[$index]->getRealPath() : false;
                    $this->rows[$index]['titles'] = $path ? app(TitleSuggester::class)->suggest($path, $row['name']) : [];
                }

                return $this->rows[$index]['titles'];
            }
        }

        return [];
    }

    /** Takes a suggestion into the title field; saved only with the form (ticket 01). */
    public function useTitleSuggestion(string $suggestion): void
    {
        if (in_array($suggestion, $this->titleSuggestions(), true)) {
            $this->title = TitleSuggestions::apply($this->title, $suggestion);
        }
    }

    /** Whether an image should become the cover automatically (the pattern has none yet). */
    protected function needsCover(): bool
    {
        return true;
    }

    public function updatedNewFiles(PatternImageStore $images): void
    {
        $this->validate(['newFiles.*' => $this->fileRules()]);

        foreach ($this->newFiles as $upload) {
            // Release 3: in plotting a PNG is a motif unless its name says mockup, vorschau …
            if ($images->isImage($upload->getClientOriginalName(), $this->selectedCraft())) {
                $this->addImage($upload);

                continue;
            }
            $this->addFile($upload);
        }
        $this->newFiles = [];

        if ($this->needsCover()) {
            $this->coverIndex ??= $images->coverIndex(array_column($this->imageRows, 'name'));
        }
        $this->suggest();
    }

    private function addImage(TemporaryUploadedFile $upload): void
    {
        $this->imageUploads[] = $upload;
        $this->imageRows[] = ['name' => $upload->getClientOriginalName(), 'size' => $upload->getSize()];
    }

    private function addFile(TemporaryUploadedFile $upload): void
    {
        $this->uploads[] = $upload;
        $this->rows[] = [
            'name' => $upload->getClientOriginalName(),
            'size' => $upload->getSize(),
            'content_type' => '',
            'paper_format' => '',
            'has_layers' => false,
            'guessed' => false,
            'manual' => false,
            // Release 4: suggested with the other properties, kept once picked by hand.
            'language' => '',
            'language_manual' => false,
            // Patterns that already hold this file (SPEC: Dubletten außerhalb des Ordner-Imports).
            'duplicates' => app(Duplicates::class)
                ->patternsWith(hash_file('sha256', $upload->getRealPath()), $this->currentPatternId())
                ->map(fn (Pattern $pattern) => ['id' => $pattern->id, 'title' => $pattern->title])
                ->all(),
        ];
    }

    /** Release 3: a new PNG in plotting goes from the files (motif) to the images. */
    public function fileToImage(int $index, PatternImageStore $images): void
    {
        $upload = $this->uploads[$index] ?? null;
        if ($upload === null || ! $images->isSwitchable($upload->getClientOriginalName(), $this->selectedCraft())) {
            return;
        }
        unset($this->uploads[$index], $this->rows[$index]);
        $this->uploads = array_values($this->uploads);
        $this->rows = array_values($this->rows);
        $this->addImage($upload);

        if ($this->needsCover()) {
            $this->coverIndex ??= $images->coverIndex(array_column($this->imageRows, 'name'));
        }
        $this->suggest();
    }

    /** Release 3: a new PNG in plotting goes from the images to the files, as a motif. */
    public function imageToFile(int $index, PatternImageStore $images): void
    {
        $upload = $this->imageUploads[$index] ?? null;
        if ($upload === null || ! $images->isSwitchable($upload->getClientOriginalName(), $this->selectedCraft())) {
            return;
        }
        $this->dropImageRow($index);
        $this->addFile($upload);
        $this->suggest();
    }

    /**
     * Whether each new file and image can be switched between motif and image.
     *
     * @return array{files: list<bool>, images: list<bool>}
     */
    private function switchable(Craft $craft): array
    {
        $images = app(PatternImageStore::class);

        return [
            'files' => array_map(fn (array $row) => $images->isSwitchable($row['name'], $craft), $this->rows),
            'images' => array_map(fn (array $row) => $images->isSwitchable($row['name'], $craft), $this->imageRows),
        ];
    }

    public function removeImage(int $index): void
    {
        if (isset($this->imageUploads[$index])) {
            $this->imageUploads[$index]->delete();
        }
        $this->dropImageRow($index);
    }

    /** Takes an image out of the form (the upload stays) and keeps the cover choice right. */
    private function dropImageRow(int $index): void
    {
        unset($this->imageUploads[$index], $this->imageRows[$index]);
        $this->imageUploads = array_values($this->imageUploads);
        $this->imageRows = array_values($this->imageRows);

        // Keep the chosen cover; if it was removed, apply the cover rule again.
        if ($this->coverIndex === $index) {
            $this->coverIndex = $this->needsCover()
                ? app(PatternImageStore::class)->coverIndex(array_column($this->imageRows, 'name'))
                : null;
        } elseif ($this->coverIndex !== null && $this->coverIndex > $index) {
            $this->coverIndex--;
        }
    }

    public function updatedManufacturer(): void
    {
        $this->manufacturerSuggestions = Manufacturer::suggestionsFor($this->manufacturer);
    }

    /** The manufacturer for the typed name, created if new; null without a name. */
    protected function resolveManufacturer(): ?Manufacturer
    {
        return Manufacturer::findOrCreateByName($this->manufacturer);
    }

    public function updatedTagInput(): void
    {
        $this->tagSuggestions = Tag::suggestionsFor($this->tagInput, $this->tags);
    }

    /** Adds the typed tag; a known one (either language, any case) under its own name. */
    public function addTag(): void
    {
        $name = Tag::cleanName($this->tagInput);
        $this->reset('tagInput', 'tagSuggestions');
        if ($name === null) {
            return;
        }
        $name = Tag::findByName($name)->name ?? $name;

        $chosen = array_map(Tag::normalizeName(...), $this->tags);
        if (! in_array(Tag::normalizeName($name), $chosen, true)) {
            $this->tags[] = $name;
        }
    }

    public function removeTag(int $index): void
    {
        unset($this->tags[$index]);
        $this->tags = array_values($this->tags);
    }

    /** Gives the pattern exactly the chosen tags, creating new ones. */
    protected function saveTags(Pattern $pattern): void
    {
        $ids = collect($this->tags)
            ->map(fn (string $name) => Tag::findOrCreateByName($name)?->id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $pattern->tags()->sync($ids);
    }

    /** Categories belong to one library: park the current choice and fetch the new library's. */
    public function updatingCraft(mixed $value): void
    {
        if ($this->craft !== '') {
            $this->categoryIdsByCraft[$this->craft] = $this->categoryIds;
        }
        $this->categoryIds = $this->categoryIdsByCraft[(string) $value] ?? [];
    }

    /** Puts the pattern in exactly the chosen categories. */
    protected function saveCategories(Pattern $pattern): void
    {
        $pattern->categories()->sync(array_map('intval', $this->categoryIds));
    }

    public function updatedCraft(): void
    {
        $this->sortPngs();
        $this->suggest();
    }

    /**
     * Release 3: a PNG is an image outside plotting and, in plotting, a motif unless its
     * name says mockup, vorschau …: after a library switch new PNGs move to where they belong.
     */
    private function sortPngs(): void
    {
        $images = app(PatternImageStore::class);
        $craft = $this->selectedCraft();

        foreach (array_reverse(array_keys($this->imageUploads)) as $index) {
            $upload = $this->imageUploads[$index];
            if (! $images->isImage($upload->getClientOriginalName(), $craft)) {
                $this->dropImageRow($index);
                $this->addFile($upload);
            }
        }
        foreach (array_reverse(array_keys($this->uploads)) as $index) {
            $upload = $this->uploads[$index];
            if ($images->isImage($upload->getClientOriginalName(), $craft)) {
                unset($this->uploads[$index], $this->rows[$index]);
                $this->addImage($upload);
            }
        }
        $this->uploads = array_values($this->uploads);
        $this->rows = array_values($this->rows);

        if ($this->needsCover()) {
            $this->coverIndex ??= $images->coverIndex(array_column($this->imageRows, 'name'));
        }
    }

    /** A property changed by hand is the user's choice: keep it and stop calling it guessed. */
    public function updatedRows(mixed $value, string $key): void
    {
        [$index] = explode('.', $key);
        // The language says nothing about content or format: it does not end "guessed".
        if (str_ends_with($key, '.language')) {
            if (isset($this->rows[$index])) {
                $this->rows[$index]['language_manual'] = true;
            }

            return;
        }
        if (isset($this->rows[$index])) {
            $this->rows[$index]['manual'] = true;
            $this->rows[$index]['guessed'] = false;
        }
    }

    /** "Behalten": the warning goes; after saving both patterns get the possible_duplicate hint. */
    public function keepDuplicate(int $index): void
    {
        if (isset($this->rows[$index])) {
            $this->rows[$index]['duplicates'] = [];
        }
    }

    /** The pattern being edited; its own files are no duplicates. */
    protected function currentPatternId(): ?int
    {
        return null;
    }

    public function removeFile(int $index): void
    {
        if (isset($this->uploads[$index])) {
            $this->uploads[$index]->delete();
        }
        unset($this->uploads[$index], $this->rows[$index]);
        $this->uploads = array_values($this->uploads);
        $this->rows = array_values($this->rows);

        $this->suggest();
    }

    /**
     * Puts the inbox files named in ?inbox=1,2,3 into the form as if they had been
     * uploaded. Unknown ids are skipped.
     */
    protected function takeFromInbox(): void
    {
        $ids = array_filter(array_map('trim', explode(',', (string) request()->query('inbox'))), 'ctype_digit');
        if ($ids === []) {
            return;
        }

        $disk = Storage::disk(InboxFile::DISK);
        foreach (InboxFile::whereIn('id', $ids)->orderBy('id')->get() as $file) {
            $name = LivewireTemporaryFiles::adopt($disk->path($file->storage_path), $file->original_name, move: false);
            $this->newFiles[] = LivewireTemporaryFiles::file($name);
            $this->fromInbox[$name] = $file->id;
        }
        if ($this->newFiles !== []) {
            $this->updatedNewFiles(app(PatternImageStore::class));
        }
    }

    /** After saving: the inbox files that went into the pattern leave the inbox. */
    protected function consumeInbox(): void
    {
        $used = array_map(
            fn (TemporaryUploadedFile $upload) => $upload->getFilename(),
            [...$this->uploads, ...$this->imageUploads],
        );
        $inbox = app(InboxStore::class);
        foreach ($this->fromInbox as $name => $id) {
            if (in_array($name, $used, true) && ($file = InboxFile::find($id))) {
                $inbox->delete($file);
            }
        }
        $this->fromInbox = [];
    }

    /** Fills the form's fact sheet from the pattern, all libraries' fields included. */
    protected function loadFactSheet(Pattern $pattern): void
    {
        foreach (FactSheetField::cases() as $field) {
            $this->factSheet[$field->value] = (string) $pattern->getAttribute($field->value);
        }
    }

    /** Writes the form's fact sheet into the pattern; blank fields become empty. */
    protected function saveFactSheet(Pattern $pattern): void
    {
        $pattern->fillFactSheet($this->factSheet);
        $pattern->save();
    }

    /** Stores the new files and images of the form in the pattern. */
    protected function storeUploads(Pattern $pattern, Craft $craft): void
    {
        $files = app(PatternFileStore::class);
        $images = app(PatternImageStore::class);

        foreach ($this->uploads as $index => $upload) {
            $files->store($pattern, $upload, $this->propertiesOf($this->rows[$index], $craft));
        }
        foreach ($this->imageUploads as $index => $upload) {
            $image = $images->store($pattern, $upload);
            if ($index === $this->coverIndex) {
                $pattern->update(['cover_image_id' => $image->id]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'craft' => ['required', Rule::enum(Craft::class)],
            'title' => ['required', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'tags' => ['array', 'max:50'],
            'tags.*' => ['string', 'max:100'],
            'categoryIds' => ['array'],
            'categoryIds.*' => [
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('craft', $this->selectedCraft()->value),
            ],
            'uploads.*' => $this->fileRules(),
            'imageUploads.*' => app(PatternImageStore::class)->rules(),
            'coverIndex' => ['nullable', 'integer', 'min:0', 'max:'.max(0, count($this->imageRows) - 1)],
            'rows.*.content_type' => ['required', Rule::in($this->contentTypeValues())],
            'rows.*.paper_format' => ['required', Rule::enum(PaperFormat::class)],
            'rows.*.has_layers' => ['boolean'],
            'rows.*.language' => ['nullable', Rule::in(app(LanguageSuggester::class)->codes())],
            'factSheet' => ['array'],
            'factSheet.*' => ['nullable', 'string', 'max:'.FactSheetField::MAX_LENGTH],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            ...$this->statusRules(),
        ];
    }

    protected function selectedDifficulty(): ?Difficulty
    {
        return Difficulty::tryFrom($this->difficulty);
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'craft' => __('patterns.fields.craft'),
            'title' => __('patterns.fields.title'),
            'manufacturer' => __('manufacturers.field'),
            'categoryIds.*' => __('categories.field'),
            'tags.*' => __('tags.field'),
            'newFiles.*' => __('files.fields.file'),
            'uploads.*' => __('files.fields.file'),
            'imageUploads.*' => __('images.image'),
            'rows.*.content_type' => __('files.fields.content_type'),
            'rows.*.paper_format' => __('files.fields.paper_format'),
            'rows.*.has_layers' => __('files.fields.has_layers'),
            'rows.*.language' => __('files.fields.language'),
            ...collect(FactSheetField::cases())
                ->mapWithKeys(fn (FactSheetField $field) => ["factSheet.{$field->value}" => $field->label($this->selectedCraft())])
                ->all(),
            'difficulty' => __('difficulty.field'),
            'status' => __('status.field'),
        ];
    }

    protected function selectedCraft(): Craft
    {
        return Craft::tryFrom($this->craft) ?? Craft::Sewing;
    }

    /**
     * @return list<string>
     */
    protected function contentTypeValues(): array
    {
        return array_map(fn (ContentType $type) => $type->value, ContentType::availableFor($this->selectedCraft()));
    }

    /**
     * @return list<string>
     */
    private function fileRules(): array
    {
        // Deliberately no mimes rule: patterns are not limited to PDF (SVG, DXF, PES …).
        return ['file', 'max:'.config('patterns.max_file_kb')];
    }

    /**
     * Re-runs the filename rules for every new row the user has not changed. A hand-picked
     * content type that the library does not offer (chart for sewing) is replaced too.
     * Where a name says nothing, the PDF is read once and its facts kept in the row.
     */
    private function suggest(): void
    {
        $craft = $this->selectedCraft();
        $available = ContentType::availableFor($craft);
        $inspect = function (int $index): ?PdfFacts {
            if (! array_key_exists('pdf', $this->rows[$index])) {
                $path = isset($this->uploads[$index]) ? $this->uploads[$index]->getRealPath() : false;
                $this->rows[$index]['pdf'] = $path ? app(PdfInspector::class)->inspect($path)?->toArray() : null;
            }

            return is_array($this->rows[$index]['pdf']) ? PdfFacts::fromArray($this->rows[$index]['pdf']) : null;
        };
        $suggestions = app(FilePropertySuggester::class)
            ->suggest(array_column($this->rows, 'name'), $craft, $this->existingContentTypes(), $inspect);

        foreach ($this->rows as $index => $row) {
            $suggestion = $suggestions[$index];
            if (! ($row['language_manual'] ?? false)) {
                $this->rows[$index]['language'] = $suggestion->language ?? '';
                $row = $this->rows[$index];
            }
            $keep = $row['manual'] && in_array(ContentType::tryFrom($row['content_type']), $available, true);
            if ($keep) {
                continue;
            }
            $this->rows[$index] = [
                ...$row,
                'content_type' => $suggestion->contentType->value,
                'paper_format' => $suggestion->paperFormat->value,
                'has_layers' => $suggestion->hasLayers,
                'guessed' => $suggestion->guessed,
                'manual' => false,
            ];
        }
    }

    /**
     * @param  array{content_type: string, paper_format: string, has_layers: bool, guessed: bool}  $row
     */
    private function propertiesOf(array $row, Craft $craft): FileProperties
    {
        // New knitting and crochet files count as A4 without layers (SPEC: Datenmodell).
        return new FileProperties(
            ContentType::from($row['content_type']),
            $craft->hasPaperFormats() ? PaperFormat::from($row['paper_format']) : PaperFormat::A4,
            $craft->hasPaperFormats() && $row['has_layers'],
            $row['guessed'],
            ($row['language'] ?? '') !== '' ? $row['language'] : null,
        );
    }

    /**
     * The library's tree, one group per base category, each row indented by depth.
     *
     * @return list<list<array{category: Category, depth: int}>>
     */
    private function categoryGroups(Craft $craft): array
    {
        $groups = [];
        foreach (CategoryTree::load($craft)->flatten($craft) as $row) {
            if ($row['depth'] === 0) {
                $groups[] = [];
            }
            $groups[array_key_last($groups)][] = $row;
        }

        return $groups;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function form(array $data = []): View
    {
        $craft = $this->selectedCraft();

        return view('livewire.pattern-form', [
            'heading' => $this->heading(),
            'cancelUrl' => $this->cancelUrl(),
            'crafts' => Craft::cases(),
            'contentTypes' => ContentType::availableFor($craft),
            'paperFormats' => PaperFormat::cases(),
            'showPaperFormats' => $craft->hasPaperFormats(),
            'languages' => app(LanguageSuggester::class)->codes(),
            // Release 3: file format badges and the motif/image switch in plotting.
            'showFileFormats' => $craft->hasMotifs(),
            'switchable' => $this->switchable($craft),
            'existingFiles' => [],
            'categoryGroups' => $this->categoryGroups($craft),
            'categoriesRemovedOnSave' => 0,
            'factSheetFields' => $craft->factSheetFields(),
            'factSheetCraft' => $craft,
            'statuses' => PatternStatus::cases(),
            'titleSuggestions' => TitleSuggestions::offered($this->titleSuggestions(), $this->title),
            'manufacturerIsNew' => trim($this->manufacturer) !== '' && ! Manufacturer::existsWithName($this->manufacturer),
            ...$data,
        ])->title($this->heading());
    }
}
