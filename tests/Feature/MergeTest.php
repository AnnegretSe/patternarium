<?php

use App\Livewire\MergeEntries;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use Livewire\Livewire;

it('is linked from the settings', function () {
    $this->get(route('settings'))->assertSee(route('settings.merge'), false);
    $this->get(route('settings.merge'))->assertOk();
});

describe('manufacturers', function () {
    it('moves all patterns to the target and deletes the source', function () {
        $source = Manufacturer::create(['name' => 'nadelwerk Schnittmuster']);
        $target = Manufacturer::create(['name' => 'Nadelwerk']);
        $other = Manufacturer::create(['name' => 'Fadenmaß']);
        $moved = Pattern::factory()->count(2)->create(['manufacturer_id' => $source->id]);
        $kept = Pattern::factory()->create(['manufacturer_id' => $target->id]);
        $untouched = Pattern::factory()->create(['manufacturer_id' => $other->id]);

        Livewire::test(MergeEntries::class)
            ->set('manufacturerSource', (string) $source->id)
            ->set('manufacturerTarget', (string) $target->id)
            ->assertSeeHtml('wire:confirm="'.e(trans_choice('merge.confirm', 2, ['source' => 'nadelwerk Schnittmuster', 'target' => 'Nadelwerk'])).'"')
            ->call('mergeManufacturers')
            ->assertHasNoErrors()
            ->assertSet('manufacturerSource', '')
            ->assertSee(trans_choice('merge.done', 2, ['source' => 'nadelwerk Schnittmuster', 'target' => 'Nadelwerk']));

        expect($source->fresh())->toBeNull()
            ->and($moved->map(fn ($p) => $p->refresh()->manufacturer_id)->unique()->all())->toBe([$target->id])
            ->and($kept->refresh()->manufacturer_id)->toBe($target->id)
            ->and($untouched->refresh()->manufacturer_id)->toBe($other->id);
    });

    it('lists manufacturers with their pattern counts', function () {
        $m = Manufacturer::create(['name' => 'Stichwerk']);
        Pattern::factory()->count(3)->create(['manufacturer_id' => $m->id]);

        Livewire::test(MergeEntries::class)->assertSee('Stichwerk (3)');
    });
});

describe('tags', function () {
    it('moves assignments without duplicates and deletes the source', function () {
        $source = Tag::create(['name_de' => 'Bubi-Kragen']);
        $target = Tag::create(['name_de' => 'Bubikragen']);
        $both = Pattern::factory()->create();
        $both->tags()->attach([$source->id, $target->id]);
        $onlySource = Pattern::factory()->create();
        $onlySource->tags()->attach($source);

        Livewire::test(MergeEntries::class)
            ->set('tagSource', (string) $source->id)
            ->set('tagTarget', (string) $target->id)
            ->assertSeeHtml(e(trans_choice('merge.confirm', 2, ['source' => 'Bubi-Kragen', 'target' => 'Bubikragen'])))
            ->call('mergeTags')
            ->assertHasNoErrors();

        expect($source->fresh())->toBeNull()
            ->and($both->tags()->pluck('tags.id')->all())->toBe([$target->id])
            ->and($onlySource->tags()->pluck('tags.id')->all())->toBe([$target->id]);
    });

    it('fills a missing language and keeps the key of a predefined tag', function () {
        $woven = Tag::where('key', 'woven')->sole();
        $custom = Tag::create(['name_en' => 'Woven']);

        Livewire::test(MergeEntries::class)
            ->set('tagSource', (string) $woven->id)
            ->set('tagTarget', (string) $custom->id)
            ->call('mergeTags');

        expect($custom->refresh())
            ->key->toBe('woven')
            ->name_de->toBe('Webware')
            ->name_en->toBe('Woven');
    });

    it('shows both names to tell tags apart', function () {
        Livewire::test(MergeEntries::class)->assertSee('Webware · Woven fabric (0)');
    });
});

it('needs two different existing entries', function () {
    $tag = Tag::where('key', 'unisex')->sole();

    Livewire::test(MergeEntries::class)
        ->call('mergeTags')
        ->assertHasErrors(['tagSource' => 'required', 'tagTarget' => 'required'])
        ->set('tagSource', (string) $tag->id)
        ->set('tagTarget', (string) $tag->id)
        ->call('mergeTags')
        ->assertHasErrors(['tagTarget' => 'different'])
        ->set('tagTarget', '99999')
        ->call('mergeTags')
        ->assertHasErrors(['tagTarget' => 'exists']);

    expect($tag->fresh())->not->toBeNull();
});
