<?php

namespace App\Livewire;

use App\Enums\Craft;
use App\Files\FilePropertySuggester;
use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Support\SelectedLibrary;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreatePattern extends PatternForm
{
    public function mount(): void
    {
        // Preselect the library chosen in the header; with "all" the choice stays mandatory.
        $this->craft = SelectedLibrary::current()?->value ?? '';

        // "Neues Muster" from the inbox: files prefilled, title suggested from their names.
        $this->takeFromInbox();
        if ($this->rows !== [] || $this->imageRows !== []) {
            $this->title = app(FilePropertySuggester::class)->suggestTitle(array_column($this->rows, 'name') ?: array_column($this->imageRows, 'name'));
        }
    }

    public function save(ThumbnailGenerator $thumbnails): void
    {
        $this->title = trim($this->title);
        $validated = $this->validate();
        $craft = Craft::from($validated['craft']);

        $pattern = DB::transaction(function () use ($validated, $craft, $thumbnails) {
            $pattern = Pattern::create([
                'craft' => $craft,
                'title' => $validated['title'],
                'manufacturer_id' => $this->resolveManufacturer()?->id,
                'difficulty' => $this->selectedDifficulty(),
            ]);

            $pattern->setStatus($this->statusValue());
            $this->saveCategories($pattern);
            $this->saveTags($pattern);
            $this->saveFactSheet($pattern);

            try {
                $this->storeUploads($pattern, $craft);
            } catch (Throwable $e) {
                Storage::disk(PatternFile::DISK)->deleteDirectory((string) $pattern->id);
                throw $e;
            }

            $thumbnails->queue($pattern);
            app(TitleSuggestions::class)->queue($pattern);

            return $pattern;
        });

        $this->consumeInbox();
        app(HintChecker::class)->refresh($pattern);

        session()->flash('status', __('patterns.create.saved', ['title' => $pattern->title]));

        $this->redirectRoute('library', navigate: true);
    }

    protected function heading(): string
    {
        return __('patterns.create.title');
    }

    protected function cancelUrl(): string
    {
        return route('library');
    }

    public function render(): View
    {
        return $this->form();
    }
}
