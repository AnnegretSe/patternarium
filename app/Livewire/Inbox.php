<?php

namespace App\Livewire;

use App\Files\Duplicates;
use App\Files\InboxStore;
use App\Models\InboxFile;
use App\Models\Pattern;
use App\Support\SearchText;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Inbox extends Component
{
    use WithFileUploads;

    /** Upload target of the drop zone; every file goes into the inbox at once. */
    public array $newFiles = [];

    /**
     * Files just dropped that exist already (same checksum), with where they live.
     *
     * @var list<array{id: int, name: string, patterns: list<array{id: int, title: string}>, inbox: list<string>}>
     */
    public array $warnings = [];

    /** @var list<int|string> ids of the files ticked in the list */
    public array $selected = [];

    /** Search for the pattern to add the selection to. */
    public string $patternSearch = '';

    /** "Neues Muster": the create form, prefilled with the selection. */
    public function createPattern(): void
    {
        $this->redirectRoute('patterns.create', ['inbox' => $this->selection()], navigate: true);
    }

    /** "Zu bestehendem hinzufügen": the pattern's edit form, prefilled with the selection. */
    public function addToPattern(int $patternId): void
    {
        $pattern = Pattern::findOrFail($patternId);
        $this->redirectRoute('patterns.edit', ['pattern' => $pattern, 'inbox' => $this->selection()], navigate: true);
    }

    /** The ticked ids that still exist, as "1,2,3"; a validation error without any. */
    private function selection(): string
    {
        $ids = InboxFile::whereIn('id', array_filter($this->selected, fn ($id) => ctype_digit((string) $id)))
            ->orderBy('id')
            ->pluck('id');
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['selected' => __('inbox.select_first')]);
        }

        return $ids->implode(',');
    }

    public function updatedNewFiles(InboxStore $inbox, Duplicates $duplicates): void
    {
        $this->validate(
            ['newFiles.*' => ['file', 'max:'.config('patterns.max_file_kb')]],
            [],
            ['newFiles.*' => __('files.fields.file')],
        );

        foreach ($this->newFiles as $upload) {
            $file = $inbox->store($upload);

            $patterns = $duplicates->patternsWith($file->checksum_sha256);
            $inboxFiles = $duplicates->inboxFilesWith($file->checksum_sha256, $file->id);
            if ($patterns->isNotEmpty() || $inboxFiles->isNotEmpty()) {
                $this->warnings[] = [
                    'id' => $file->id,
                    'name' => $file->original_name,
                    'patterns' => $patterns->map(fn (Pattern $p) => ['id' => $p->id, 'title' => $p->title])->all(),
                    'inbox' => $inboxFiles->pluck('original_name')->all(),
                ];
            }
        }
        $this->newFiles = [];
    }

    /** Keeps a duplicate: the warning goes away, the file stays. */
    public function keep(int $id): void
    {
        $this->forget($id);
    }

    public function delete(int $id, InboxStore $inbox): void
    {
        $inbox->delete(InboxFile::findOrFail($id));
        $this->forget($id);
    }

    private function forget(int $id): void
    {
        $this->warnings = array_values(array_filter($this->warnings, fn (array $w) => $w['id'] !== $id));
    }

    public function render(): View
    {
        $terms = SearchText::terms($this->patternSearch);

        return view('livewire.inbox', [
            'files' => InboxFile::query()->latest()->latest('id')->get(),
            'patternMatches' => $terms === [] ? collect() : Pattern::query()
                ->tap(function ($query) use ($terms) {
                    foreach ($terms as $term) {
                        $query->whereRaw(SearchText::SQL_FUNCTION."(title) LIKE ? ESCAPE '\\'", [SearchText::containsPattern($term)]);
                    }
                })
                ->orderBy('title')
                ->limit(10)
                ->get(),
        ])->title(__('inbox.title'));
    }
}
