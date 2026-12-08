<?php

namespace App\Livewire;

use App\Categories\CategoryService;
use App\Categories\CategoryTree;
use App\Enums\Craft;
use App\Models\Category;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class ManageCategories extends Component
{
    /** The library whose tree is shown. */
    #[Url]
    public string $craft = '';

    public ?int $editingId = null;

    public string $editDe = '';

    public string $editEn = '';

    /** New parent id; empty for top level. */
    public string $editParent = '';

    public function mount(): void
    {
        if (Craft::tryFrom($this->craft) === null) {
            $this->craft = (SelectedLibrary::current() ?? Craft::Sewing)->value;
        }
    }

    public function edit(int $id): void
    {
        $category = $this->find($id);
        $this->resetErrorBag();
        $this->editingId = $category->id;
        $this->editDe = (string) $category->name_de;
        $this->editEn = (string) $category->name_en;
        $this->editParent = (string) $category->parent_id;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editDe', 'editEn', 'editParent');
        $this->resetErrorBag();
    }

    public function saveEdit(CategoryService $categories): void
    {
        $category = $this->find((int) $this->editingId);
        $this->editDe = trim($this->editDe);
        $this->editEn = trim($this->editEn);

        $this->validate([
            'editDe' => ['nullable', 'string', 'max:255', 'required_without:editEn'],
            'editEn' => ['nullable', 'string', 'max:255', 'required_without:editDe'],
            'editParent' => ['nullable', CategoryService::parentRule($category->craft, $category)],
        ], [], [
            'editDe' => __('categories.fields.name_de'),
            'editEn' => __('categories.fields.name_en'),
            'editParent' => __('categories.fields.parent'),
        ]);

        $categories->update($category, $this->editDe, $this->editEn, $this->editParent === '' ? null : (int) $this->editParent);
        $this->cancelEdit();
    }

    public function moveUp(int $id, CategoryService $categories): void
    {
        $categories->move($this->find($id), -1);
    }

    public function moveDown(int $id, CategoryService $categories): void
    {
        $categories->move($this->find($id), 1);
    }

    public function delete(int $id, CategoryService $categories): void
    {
        $this->resetErrorBag();
        $categories->delete($this->find($id));
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
    }

    private function find(int $id): Category
    {
        return Category::query()->where('craft', $this->selectedCraft())->findOrFail($id);
    }

    private function selectedCraft(): Craft
    {
        return Craft::tryFrom($this->craft) ?? Craft::Sewing;
    }

    public function render(): View
    {
        $craft = $this->selectedCraft();
        $tree = CategoryTree::load($craft);
        $rows = $tree->flatten($craft);

        // Where the edited category may go: anywhere in its library except into its own subtree.
        $excluded = $this->editingId ? $tree->subtreeIds($this->editingId) : [];

        return view('livewire.manage-categories', [
            'crafts' => Craft::cases(),
            'selectedCraft' => $craft,
            'rows' => $rows,
            'patternCounts' => DB::table('category_pattern')
                ->whereIn('category_id', array_map(fn (array $row) => $row['category']->id, $rows))
                ->groupBy('category_id')
                ->pluck(DB::raw('count(*)'), 'category_id')
                ->all(),
            'parentOptions' => array_values(array_filter(
                $rows,
                fn (array $row) => ! in_array($row['category']->id, $excluded, true),
            )),
        ])->title(__('categories.manage.title'));
    }
}
