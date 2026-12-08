<?php

namespace App\Livewire;

use App\Models\Tag;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CreateTag extends Component
{
    public string $nameDe = '';

    public string $nameEn = '';

    public function save(): void
    {
        $this->nameDe = (string) Tag::cleanName($this->nameDe);
        $this->nameEn = (string) Tag::cleanName($this->nameEn);
        $this->validate();

        $tag = Tag::create(['name_de' => $this->nameDe ?: null, 'name_en' => $this->nameEn ?: null]);

        session()->flash('status', __('tags.create.saved', ['name' => $tag->name]));
        $this->redirectRoute('library', ['tag' => $tag->id], navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $unique = function (string $attribute, mixed $value, Closure $fail) {
            if (filled($value) && ($existing = Tag::findByName($value))) {
                $fail(__('tags.create.exists', ['name' => $existing->name]));
            }
        };

        return [
            'nameDe' => ['nullable', 'string', 'max:100', 'required_without:nameEn', $unique],
            'nameEn' => ['nullable', 'string', 'max:100', 'required_without:nameDe', $unique],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nameDe' => __('categories.fields.name_de'),
            'nameEn' => __('categories.fields.name_en'),
        ];
    }

    public function render(): View
    {
        return view('livewire.create-tag')->title(__('tags.create.title'));
    }
}
