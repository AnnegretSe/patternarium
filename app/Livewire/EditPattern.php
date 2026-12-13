<?php

namespace App\Livewire;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\InboxStore;
use App\Files\LanguageSuggester;
use App\Files\PatternFileStore;
use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\Tag;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditPattern extends PatternForm
{
    public Pattern $pattern;

    /**
     * The files the pattern already has, with their editable properties.
     * "stored_content_type" lets a chart stay a chart after switching to sewing.
     *
     * @var list<array{id: int, name: string, size: int, content_type: string, stored_content_type: string, paper_format: string, has_layers: bool, guessed: bool, changed: bool}>
     */
    public array $existing = [];

    public function mount(): void
    {
        $this->craft = $this->pattern->craft->value;
        $this->title = $this->pattern->title;
        $this->manufacturer = $this->pattern->manufacturer->name ?? '';
        $this->status = $this->pattern->status->value ?? '';
        $this->difficulty = $this->pattern->difficulty->value ?? '';
        $this->tags = $this->pattern->tags()->orderBy('tags.id')->get()->map(fn (Tag $tag) => $tag->name)->all();
        $this->categoryIds = $this->pattern->categories()->orderBy('categories.id')->pluck('categories.id')->all();
        $this->loadFactSheet($this->pattern);
        $this->existing = $this->pattern->files()->orderBy('id')->get()
            ->map(fn (PatternFile $file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'size' => $file->size_bytes,
                'content_type' => $file->content_type->value,
                'stored_content_type' => $file->content_type->value,
                'paper_format' => $file->paper_format->value,
                'has_layers' => $file->has_layers,
                'guessed' => $file->guessed,
                'language' => $file->language ?? '',
                'stored_language' => $file->language ?? '',
                'changed' => false,
            ])
            ->all();

        // "Zu bestehendem hinzufügen" from the inbox.
        $this->takeFromInbox();
    }

    /** A property changed by hand is the user's choice: it is no longer "guessed". */
    public function updatedExisting(mixed $value, string $key): void
    {
        [$index] = explode('.', $key);
        if (isset($this->existing[$index])) {
            $this->existing[$index]['changed'] = true;
            // The language says nothing about content or format (release 4).
            if (! str_ends_with($key, '.language')) {
                $this->existing[$index]['guessed'] = false;
            }
        }
    }

    /** Release 2, ticket 01: what was read from the instructions already stored. */
    protected function storedTitleSuggestions(): array
    {
        return app(TitleSuggestions::class)->forPattern($this->pattern);
    }

    protected function currentPatternId(): ?int
    {
        return $this->pattern->id;
    }

    public function deleteFile(int $fileId, bool $toInbox = false): void
    {
        $file = $this->pattern->files()->findOrFail($fileId);
        if ($toInbox) {
            app(InboxStore::class)->takeFromPattern($file);
        } else {
            app(PatternFileStore::class)->delete($file);
        }
        $this->existing = array_values(array_filter($this->existing, fn (array $row) => $row['id'] !== $fileId));

        app(ThumbnailGenerator::class)->queue($this->pattern);
        app(TitleSuggestions::class)->queue($this->pattern);
        app(HintChecker::class)->refresh($this->pattern);
    }

    public function save(ThumbnailGenerator $thumbnails): void
    {
        $this->title = trim($this->title);
        $validated = $this->validate();
        $craft = Craft::from($validated['craft']);
        $thumbnailSource = $thumbnails->sourceFor($this->pattern)?->id;

        DB::transaction(function () use ($validated, $craft) {
            $this->pattern->update([
                'craft' => $craft,
                'title' => $validated['title'],
                'manufacturer_id' => $this->resolveManufacturer()?->id,
                'difficulty' => $this->selectedDifficulty(),
            ]);

            $this->pattern->setStatus($this->statusValue());

            // After a library switch this removes the old library's categories (SPEC: Bibliothek wechseln).
            $this->saveCategories($this->pattern);
            $this->saveTags($this->pattern);
            $this->saveFactSheet($this->pattern);

            $files = $this->pattern->files()->get()->keyBy('id');
            foreach ($this->existing as $row) {
                $file = $files[$row['id']] ?? null;
                if ($file === null || ! $row['changed']) {
                    continue;
                }
                $file->content_type = ContentType::from($row['content_type']);
                $file->language = $row['language'] !== '' ? $row['language'] : null;
                // Libraries without paper formats hide these, but keep what is stored.
                if ($craft->hasPaperFormats()) {
                    $file->paper_format = PaperFormat::from($row['paper_format']);
                    $file->has_layers = (bool) $row['has_layers'];
                }
                $file->guessed = (bool) $row['guessed'];
                $file->save();
            }

            $this->storeUploads($this->pattern, $craft);
        });

        $thumbnails->queueIfSourceChanged($this->pattern->refresh(), $thumbnailSource);
        app(TitleSuggestions::class)->queue($this->pattern);

        $this->consumeInbox();
        app(HintChecker::class)->refresh($this->pattern);

        session()->flash('status', __('patterns.edit.saved', ['title' => $this->pattern->title]));

        $this->redirectRoute('patterns.show', $this->pattern, navigate: true);
    }

    protected function rules(): array
    {
        $rules = parent::rules();
        $available = $this->contentTypeValues();

        foreach ($this->existing as $index => $row) {
            // A stored content type stays valid even if the new library does not offer it.
            $rules["existing.{$index}.content_type"] = [
                'required',
                Rule::in(array_unique([...$available, $row['stored_content_type']])),
            ];
        }
        $rules['existing.*.paper_format'] = ['required', Rule::enum(PaperFormat::class)];
        $rules['existing.*.has_layers'] = ['boolean'];
        $codes = app(LanguageSuggester::class)->codes();
        foreach ($this->existing as $index => $row) {
            // A stored code stays valid even if it was removed from the config.
            $rules["existing.{$index}.language"] = ['nullable', Rule::in(array_values(array_unique([...$codes, $row['stored_language'] ?? ''])))];
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            'existing.*.content_type' => __('files.fields.content_type'),
            'existing.*.paper_format' => __('files.fields.paper_format'),
            'existing.*.has_layers' => __('files.fields.has_layers'),
            'existing.*.language' => __('files.fields.language'),
        ];
    }

    protected function existingContentTypes(): array
    {
        return array_map(fn (array $row) => ContentType::from($row['content_type']), $this->existing);
    }

    protected function needsCover(): bool
    {
        return $this->pattern->cover_image_id === null;
    }

    protected function heading(): string
    {
        return __('patterns.edit.title');
    }

    protected function cancelUrl(): string
    {
        return route('patterns.show', $this->pattern);
    }

    public function render(): View
    {
        $available = ContentType::availableFor($this->selectedCraft());

        return $this->form([
            'existingFiles' => $this->existing,
            'categoriesRemovedOnSave' => $this->craft !== $this->pattern->craft->value
                ? $this->pattern->categories()->count()
                : 0,
            // Per existing file: the library's content types plus its stored one.
            'existingContentTypes' => array_map(
                fn (array $row) => array_values(array_unique(
                    [...$available, ContentType::from($row['stored_content_type'])],
                    SORT_REGULAR,
                )),
                $this->existing,
            ),
        ]);
    }
}
