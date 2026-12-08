<?php

namespace App\Livewire;

use App\Merging\Merger;
use App\Models\Manufacturer;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class MergeEntries extends Component
{
    public string $tagSource = '';

    public string $tagTarget = '';

    public string $manufacturerSource = '';

    public string $manufacturerTarget = '';

    /** Result of the last merge, shown as status. */
    public string $status = '';

    public function mergeTags(Merger $merger): void
    {
        $this->validate($this->pairRules('tag', 'tags'), [], $this->attributes('tag'));

        $source = Tag::findOrFail((int) $this->tagSource);
        $target = Tag::findOrFail((int) $this->tagTarget);
        $names = ['source' => $source->name, 'target' => $target->name];
        $moved = $merger->tags($source, $target);

        $this->status = trans_choice('merge.done', $moved, $names);
        $this->reset('tagSource', 'tagTarget');
    }

    public function mergeManufacturers(Merger $merger): void
    {
        $this->validate($this->pairRules('manufacturer', 'manufacturers'), [], $this->attributes('manufacturer'));

        $source = Manufacturer::findOrFail((int) $this->manufacturerSource);
        $target = Manufacturer::findOrFail((int) $this->manufacturerTarget);
        $names = ['source' => $source->name, 'target' => $target->name];
        $moved = $merger->manufacturers($source, $target);

        $this->status = trans_choice('merge.done', $moved, $names);
        $this->reset('manufacturerSource', 'manufacturerTarget');
    }

    /**
     * @return array<string, list<string>>
     */
    private function pairRules(string $prefix, string $table): array
    {
        return [
            "{$prefix}Source" => ['required', 'integer', "exists:{$table},id"],
            "{$prefix}Target" => ['required', 'integer', "exists:{$table},id", "different:{$prefix}Source"],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(string $prefix): array
    {
        return [
            "{$prefix}Source" => __('merge.source'),
            "{$prefix}Target" => __('merge.target'),
        ];
    }

    public function render(Merger $merger): View
    {
        $tags = Tag::withCount('patterns')->get()
            ->map(fn (Tag $tag) => [
                'id' => $tag->id,
                'label' => collect([$tag->name, $tag->name === $tag->name_de ? $tag->name_en : $tag->name_de])
                    ->filter()->unique()->implode(' · ')." ({$tag->patterns_count})",
                'name' => $tag->name,
                'count' => $tag->patterns_count,
            ]);
        $manufacturers = Manufacturer::withCount('patterns')->get()
            ->map(fn (Manufacturer $m) => [
                'id' => $m->id,
                'label' => "{$m->name} ({$m->patterns_count})",
                'name' => $m->name,
                'count' => $m->patterns_count,
            ]);

        return view('livewire.merge-entries', [
            'tags' => $this->sorted($tags),
            'manufacturers' => $this->sorted($manufacturers),
            'tagConfirm' => $this->confirmation($tags, $this->tagSource, $this->tagTarget),
            'manufacturerConfirm' => $this->confirmation($manufacturers, $this->manufacturerSource, $this->manufacturerTarget),
        ])->title(__('merge.title'));
    }

    /**
     * @param  Collection<int, array{id: int, label: string, name: string, count: int}>  $entries
     * @return Collection<int, array{id: int, label: string, name: string, count: int}>
     */
    private function sorted(Collection $entries): Collection
    {
        return $entries->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * The question asked before merging, with the number of patterns that move; null until
     * two different entries are chosen.
     *
     * @param  Collection<int, array{id: int, label: string, name: string, count: int}>  $entries
     */
    private function confirmation(Collection $entries, string $sourceId, string $targetId): ?string
    {
        $source = $entries->firstWhere('id', (int) $sourceId);
        $target = $entries->firstWhere('id', (int) $targetId);
        if (! $source || ! $target || $source['id'] === $target['id']) {
            return null;
        }

        return trans_choice('merge.confirm', $source['count'], ['source' => $source['name'], 'target' => $target['name']]);
    }
}
