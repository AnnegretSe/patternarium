<?php

namespace App\Livewire;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\LanguageSuggester;
use App\Import\ImportEdits;
use App\Import\Importer;
use App\Import\ImportHints;
use App\Import\ImportPlanner;
use App\Import\ImportPreview;
use App\Import\ImportStaging;
use App\Import\ImportTitle;
use App\Models\Manufacturer;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "+ → Ordner importieren": pick the library, upload a folder into the staging area
 * (chunked, with relative paths), check and correct the preview, then take it over or
 * cancel. Corrections (ImportEdits) are keyed by node id; switching a folder between
 * pattern and category plans again and keeps what was changed by hand.
 */
class ImportFolder extends Component
{
    public string $craft = '';

    #[Locked]
    public ?string $staging = null;

    /** @var array{roots: list<array<string, mixed>>, inbox: list<array<string, string>>}|null */
    #[Locked]
    public ?array $plan = null;

    /** @var array<string, string> folder path => "pattern" | "category", set by the switches */
    #[Locked]
    public array $decisions = [];

    /** @var array<string, string> file path => "image" | "file", set by the switch of a PNG in plotting */
    #[Locked]
    public array $kinds = [];

    /** @var array<string, array<string, mixed>> node id => corrections (ImportEdits) */
    public array $edits = [];

    /** @var list<string> ids of the patterns, categories and roots chosen for the manufacturer */
    public array $selected = [];

    public string $bulkManufacturer = '';

    public function mount(): void
    {
        $this->craft = SelectedLibrary::current()?->value ?? '';
    }

    /** Called by the browser before the first file goes up; returns the staging id. */
    public function startStaging(ImportStaging $staging): ?string
    {
        $this->validate(['craft' => ['required', Rule::enum(Craft::class)]], attributes: ['craft' => __('import.library')]);

        if ($this->staging !== null) {
            $staging->delete($this->staging);
        }
        $this->resetPreview();
        $this->staging = $staging->start();

        return $this->staging;
    }

    /** Called by the browser when every file is up: work out the proposal. */
    public function stagingComplete(ImportPlanner $planner): void
    {
        if ($this->staging === null) {
            return;
        }
        $this->resetPreview();
        $this->plan = $planner->plan($this->staging, Craft::from($this->craft));
        $this->edits = ImportEdits::defaults($this->plan);
    }

    /** The switch "ist ein Schnittmuster / ist eine Kategorie" of a folder without subfolders. */
    public function toggle(string $id, ImportPlanner $planner): void
    {
        $node = $this->plan ? $this->find($this->plan['roots'], $id) : null;
        if ($this->staging === null || $node === null || ! ($node['toggle'] ?? false)) {
            return;
        }
        $this->decisions[$node['path']] = $node['kind'] === 'pattern' ? 'category' : 'pattern';

        $this->replan($planner);
    }

    /** Release 3: switches a PNG of a plotting pattern between image and motif. */
    public function toggleKind(string $id, ImportPlanner $planner): void
    {
        $entry = $this->plan ? $this->findEntry($this->plan['roots'], $id) : null;
        if ($this->staging === null || $entry === null || ! ($entry['switchable'] ?? false)) {
            return;
        }
        $this->kinds[$entry['path']] = str_starts_with($id, 'i') ? 'file' : 'image';

        $this->replan($planner);
    }

    /** Release 4: takes a skipped shop supplement over as instructions, or skips it again. */
    public function toggleSupplement(string $id, ImportPlanner $planner): void
    {
        $entry = $this->plan ? ($this->findEntry($this->plan['roots'], $id) ?? $this->find($this->plan['roots'], $id)) : null;
        $skipped = ($entry['kind'] ?? null) === 'skipped' && ($entry['reason'] ?? null) === 'shop_supplement';
        if ($this->staging === null || $entry === null || (! $skipped && ! ($entry['supplement'] ?? false))) {
            return;
        }
        $this->kinds[$entry['path']] = $skipped ? 'file' : 'skip';

        $this->replan($planner);
    }

    /** Plans again after a switch, keeping what was changed by hand. */
    private function replan(ImportPlanner $planner): void
    {
        $oldDefaults = ImportEdits::defaults($this->plan);
        $this->plan = $planner->plan($this->staging, Craft::from($this->craft), $this->decisions, $this->kinds);
        $this->edits = ImportEdits::rebase($this->edits, $oldDefaults, ImportEdits::defaults($this->plan));
    }

    /** Sets the manufacturer of every chosen pattern and of every pattern in a chosen folder. */
    public function applyManufacturer(): void
    {
        $this->validate(['bulkManufacturer' => ['nullable', 'string', 'max:255']], attributes: ['bulkManufacturer' => __('manufacturers.field')]);
        if ($this->plan === null) {
            return;
        }
        $patternIds = [];
        $collect = function (array $nodes, bool $chosen) use (&$collect, &$patternIds) {
            foreach ($nodes as $node) {
                $here = $chosen || in_array($node['id'] ?? null, $this->selected, true);
                if ($here && $node['kind'] === 'pattern') {
                    $patternIds[] = $node['id'];
                }
                $collect($node['children'] ?? [], $here);
            }
        };
        $collect($this->plan['roots'], false);

        foreach ($patternIds as $id) {
            if (isset($this->edits[$id]) && array_key_exists('manufacturer', $this->edits[$id])) {
                $this->edits[$id]['manufacturer'] = trim($this->bulkManufacturer);
            }
        }
        $this->reset('bulkManufacturer', 'selected');
    }

    /** Release 4: takes the folder or file name the title was cleaned from as the title. */
    public function useOriginalTitle(string $id): void
    {
        $node = $this->plan ? $this->find($this->plan['roots'], $id) : null;
        if ($node === null || $node['kind'] !== 'pattern' || ! isset($this->edits[$id])) {
            return;
        }
        $this->edits[$id]['title'] = mb_substr(ImportTitle::original($node), 0, 255);
    }

    public function updatedEdits(): void
    {
        $this->validate($this->editRules(), attributes: $this->editAttributes());
    }

    public function cancel(ImportStaging $staging): void
    {
        if ($this->staging !== null) {
            $staging->delete($this->staging);
        }
        $this->staging = null;
        $this->resetPreview();
    }

    public function import(Importer $importer): void
    {
        if ($this->staging === null || $this->plan === null) {
            return;
        }
        $this->validate($this->editRules(), attributes: $this->editAttributes());

        $result = $importer->run($this->staging, $this->plan, $this->edits);
        $this->staging = null;
        $this->resetPreview();

        session()->flash('status', __('import.done', $result));
        $this->redirectRoute('library', navigate: true);
    }

    public function render(ImportHints $hints): View
    {
        $effective = $this->plan ? ImportEdits::apply($this->plan, $this->edits) : null;

        return view('livewire.import-folder', [
            'crafts' => Craft::cases(),
            'rows' => $effective ? ImportPreview::rows($effective, $hints->forPlan($effective)) : [],
            'totals' => $effective ? ImportPreview::totals($effective) : null,
            'actions' => ImportEdits::ACTIONS,
            'paperFormats' => PaperFormat::cases(),
            'languages' => app(LanguageSuggester::class)->codes(),
            'manufacturers' => $effective ? $this->manufacturerNames() : [],
        ])->title(__('import.title'));
    }

    /** Existing manufacturers and the ones typed in the preview, for the suggestions. */
    private function manufacturerNames(): array
    {
        $typed = array_filter(array_map(fn (array $fields) => trim((string) ($fields['manufacturer'] ?? '')), $this->edits));
        $names = [...Manufacturer::orderBy('name')->pluck('name')->all(), ...$typed];

        return array_values(array_unique($names));
    }

    private function editRules(): array
    {
        return [
            'edits' => ['array'],
            'edits.*.action' => ['sometimes', Rule::in(ImportEdits::ACTIONS)],
            'edits.*.title' => ['sometimes', 'required', 'string', 'max:255'],
            'edits.*.manufacturer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'edits.*.content_type' => ['sometimes', Rule::enum(ContentType::class)],
            'edits.*.paper_format' => ['sometimes', Rule::enum(PaperFormat::class)],
            'edits.*.has_layers' => ['sometimes', 'boolean'],
            'edits.*.language' => ['sometimes', 'nullable', Rule::in(app(LanguageSuggester::class)->codes())],
            'edits.*.craft' => ['sometimes', Rule::in(array_map(fn (Craft $craft) => $craft->value, ImportPlanner::YARN_CRAFTS))],
        ];
    }

    private function editAttributes(): array
    {
        return [
            'edits.*.title' => __('import.preview.title_field'),
            'edits.*.manufacturer' => __('manufacturers.field'),
        ];
    }

    private function resetPreview(): void
    {
        $this->plan = null;
        $this->decisions = [];
        $this->kinds = [];
        $this->edits = [];
        $this->selected = [];
        $this->bulkManufacturer = '';
    }

    /** A file or image of a pattern in the plan. */
    private function findEntry(array $nodes, string $id): ?array
    {
        foreach ($nodes as $node) {
            if ($node['kind'] === 'pattern') {
                foreach ([...$node['files'], ...$node['images']] as $entry) {
                    if ($entry['id'] === $id) {
                        return $entry;
                    }
                }
            }
            if ($found = $this->findEntry($node['children'] ?? [], $id)) {
                return $found;
            }
        }

        return null;
    }

    private function find(array $nodes, string $id): ?array
    {
        foreach ($nodes as $node) {
            if (($node['id'] ?? null) === $id) {
                return $node;
            }
            if ($found = $this->find($node['children'] ?? [], $id)) {
                return $found;
            }
        }

        return null;
    }
}
