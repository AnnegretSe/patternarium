<?php

namespace App\Livewire;

use App\Categories\CategoryService;
use App\Categories\CategoryTree;
use App\Enums\Craft;
use App\Models\Category;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CreateCategory extends Component
{
    public string $craft = '';

    /** Id of the parent category; empty for a top-level category. */
    public string $parentId = '';

    public string $nameDe = '';

    public string $nameEn = '';

    public function mount(): void
    {
        // "Unterkategorie anlegen" links pass the parent; it decides the library.
        $parent = Category::find((int) request()->query('parent'));
        if ($parent) {
            $this->craft = $parent->craft->value;
            $this->parentId = (string) $parent->id;

            return;
        }

        $this->craft = Craft::tryFrom((string) request()->query('craft'))?->value
            ?? SelectedLibrary::current()?->value
            ?? '';
    }

    public function updatedCraft(): void
    {
        $this->parentId = '';
    }

    public function save(CategoryService $categories): void
    {
        $this->nameDe = trim($this->nameDe);
        $this->nameEn = trim($this->nameEn);
        $this->validate();

        $craft = Craft::from($this->craft);
        $category = $categories->create(
            $craft,
            $this->parentId === '' ? null : (int) $this->parentId,
            $this->nameDe,
            $this->nameEn,
        );

        session()->flash('status', __('categories.create.saved', ['name' => $category->name]));

        $this->redirectRoute('categories.index', ['craft' => $craft->value], navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $craft = Craft::tryFrom($this->craft);

        return [
            'craft' => ['required', Rule::enum(Craft::class)],
            'parentId' => $craft ? ['nullable', CategoryService::parentRule($craft)] : ['nullable'],
            'nameDe' => ['nullable', 'string', 'max:255', 'required_without:nameEn'],
            'nameEn' => ['nullable', 'string', 'max:255', 'required_without:nameDe'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'craft' => __('patterns.fields.craft'),
            'parentId' => __('categories.fields.parent'),
            'nameDe' => __('categories.fields.name_de'),
            'nameEn' => __('categories.fields.name_en'),
        ];
    }

    public function render(): View
    {
        $craft = Craft::tryFrom($this->craft);

        return view('livewire.create-category', [
            'crafts' => Craft::cases(),
            'parentOptions' => $craft ? CategoryTree::load($craft)->flatten($craft) : [],
        ])->title(__('categories.create.title'));
    }
}
