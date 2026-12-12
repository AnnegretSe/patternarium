<?php

use App\Enums\Craft;
use App\Livewire\CreatePattern;
use App\Livewire\CreateTag;
use App\Livewire\EditPattern;
use App\Livewire\Library;
use App\Livewire\ShowPattern;
use App\Models\Category;
use App\Models\Pattern;
use App\Models\Tag;
use App\Support\SelectedLibrary;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;

function tag(string $key): Tag
{
    return Tag::where('key', $key)->sole();
}

describe('predefined tags', function () {
    it('come with the migrations, bilingual', function () {
        expect(Tag::whereNotNull('key')->orderBy('id')->get(['key', 'name_de', 'name_en'])->toArray())->toBe([
            ['key' => 'unisex', 'name_de' => 'Unisex', 'name_en' => 'Unisex'],
            ['key' => 'woven', 'name_de' => 'Webware', 'name_en' => 'Woven fabric'],
            ['key' => 'stretch', 'name_de' => 'Dehnbare Stoffe', 'name_en' => 'Stretch fabric'],
            // Release 3: material of plotter projects, shared across libraries.
            ['key' => 'htv', 'name_de' => 'Flex & Flock', 'name_en' => 'HTV'],
            ['key' => 'vinyl', 'name_de' => 'Vinyl & Aufkleber', 'name_en' => 'Vinyl & Stickers'],
            ['key' => 'paper', 'name_de' => 'Papier & Karten', 'name_en' => 'Paper & Cards'],
            ['key' => 'wood', 'name_de' => 'Holz', 'name_en' => 'Wood'],
        ]);
    });

    it('show the name of the current language with fallback', function () {
        App::setLocale('en');
        expect(tag('woven')->name)->toBe('Woven fabric')
            ->and((new Tag(['name_de' => 'Kragen']))->name)->toBe('Kragen');
    });
});

describe('assigning in the form', function () {
    it('adds tags with suggestions and saves them', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Shirt')
            ->set('tagInput', 'web')
            ->assertSet('tagSuggestions', ['Webware'])
            ->set('tagInput', 'Webware') // picked from the suggestion list
            ->call('addTag')
            ->assertSet('tags', ['Webware'])
            ->assertSet('tagInput', '')
            ->set('tagInput', 'Bubikragen')
            ->call('addTag')
            ->call('save')
            ->assertHasNoErrors();

        $pattern = Pattern::sole();
        expect($pattern->tags->pluck('name')->sort()->values()->all())->toBe(['Bubikragen', 'Webware'])
            ->and(Tag::firstWhere('name_de', 'Bubikragen'))->name_en->toBeNull()->key->toBeNull();
    });

    it('finds suggestions in both languages and treats wildcards literally', function () {
        Tag::create(['name_de' => '100% Baumwolle']);

        expect(Livewire::test(CreatePattern::class)->set('tagInput', 'STRETCH')->get('tagSuggestions'))->toBe(['Dehnbare Stoffe'])
            ->and(Livewire::test(CreatePattern::class)->set('tagInput', '%')->get('tagSuggestions'))->toBe(['100% Baumwolle'])
            ->and(Livewire::test(CreatePattern::class)->set('tagInput', ' ')->get('tagSuggestions'))->toBe([]);
    });

    it('reuses an existing tag regardless of case and language', function (string $typed) {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Shirt')
            ->set('tagInput', $typed)
            ->call('addTag')
            ->call('save');

        expect(Pattern::sole()->tags->pluck('id')->all())->toBe([tag('woven')->id])
            ->and(Tag::count())->toBe(7);
    })->with(['webware', ' WOVEN   FABRIC ', 'Webware']);

    it('ignores empty input and duplicates in the list', function () {
        Livewire::test(CreatePattern::class)
            ->set('tagInput', '  ')->call('addTag')
            ->set('tagInput', 'Unisex')->call('addTag')
            ->set('tagInput', 'unisex')->call('addTag')
            ->assertSet('tags', ['Unisex']);
    });

    it('removes a tag from the list', function () {
        Livewire::test(CreatePattern::class)
            ->set('tags', ['Unisex', 'Webware'])
            ->call('removeTag', 0)
            ->assertSet('tags', ['Webware']);
    });

    it('limits the length of a tag', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')->set('title', 'Shirt')
            ->set('tags', [str_repeat('x', 101)])
            ->call('save')
            ->assertHasErrors(['tags.0' => 'max']);
    });

    it('keeps tags across libraries and when the library changes', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $pattern->tags()->attach(tag('unisex'));

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('tags', ['Unisex'])
            ->set('craft', 'knitting')
            ->set('tagInput', 'Dehnbare Stoffe')
            ->call('addTag')
            ->call('save')
            ->assertHasNoErrors();

        expect($pattern->refresh()->craft)->toBe(Craft::Knitting)
            ->and($pattern->tags()->pluck('key')->sort()->values()->all())->toBe(['stretch', 'unisex']);
    });

    it('removes tags in the edit form', function () {
        $pattern = Pattern::factory()->create();
        $pattern->tags()->attach([tag('unisex')->id, tag('woven')->id]);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])->call('removeTag', 0)->call('save');

        expect($pattern->tags()->pluck('key')->all())->toBe(['woven'])
            ->and(Tag::count())->toBe(7); // the tag itself stays
    });
});

describe('creating a tag', function () {
    it('is reachable from the plus menu', function () {
        $this->get(route('library'))->assertSee(route('tags.create'), false);
    });

    it('needs one name and leads to the filtered grid', function () {
        Livewire::test(CreateTag::class)
            ->set('nameEn', ' Peter Pan collar ')
            ->call('save')
            ->assertHasNoErrors();

        $tag = Tag::firstWhere('name_en', 'Peter Pan collar');
        expect($tag->name_de)->toBeNull();
    });

    it('redirects to the grid filtered by the new tag', function () {
        Livewire::test(CreateTag::class)
            ->set('nameDe', 'Bubikragen')
            ->call('save')
            ->assertRedirect(route('library', ['tag' => Tag::firstWhere('name_de', 'Bubikragen')->id]));
    });

    it('requires a name and refuses an existing one', function () {
        Livewire::test(CreateTag::class)->call('save')->assertHasErrors(['nameDe' => 'required_without']);
        Livewire::test(CreateTag::class)->set('nameEn', 'webware')->call('save')->assertHasErrors(['nameEn']);
    });
});

describe('detail page and filter', function () {
    it('shows the tags on the pattern page, linked to the filter', function () {
        $pattern = Pattern::factory()->create();
        $pattern->tags()->attach(tag('stretch'));

        $this->get(route('patterns.show', $pattern))
            ->assertSee('Dehnbare Stoffe')
            ->assertSee(route('library', ['tag' => tag('stretch')->id]), false);
    });

    it('filters the grid by tag, also together with a category', function () {
        $tops = Category::where('craft', Craft::Sewing)->where('key', 'women.tops')->sole();
        $a = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Alpha']);
        $a->tags()->attach(tag('unisex'));
        $a->categories()->attach($tops);
        $b = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Beta']);
        $b->tags()->attach(tag('unisex'));
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Gamma'])->categories()->attach($tops);

        Livewire::withQueryParams(['tag' => tag('unisex')->id])->test(Library::class)
            ->assertSee(['Alpha', 'Beta'])->assertDontSee('Gamma');
        Livewire::withQueryParams(['tag' => tag('unisex')->id, 'category' => $tops->id])->test(Library::class)
            ->assertSee('Alpha')->assertDontSee(['Beta', 'Gamma']);
        Livewire::withQueryParams(['tag' => '999'])->test(Library::class)
            ->assertSee(['Alpha', 'Beta', 'Gamma']);
    });

    it('offers the tags used in the shown library as filter chips', function () {
        Pattern::factory()->create(['craft' => Craft::Sewing])->tags()->attach(tag('woven'));
        Pattern::factory()->create(['craft' => Craft::Knitting])->tags()->attach(tag('stretch'));

        Livewire::withCookie(SelectedLibrary::COOKIE, 'sewing')->test(Library::class)
            ->assertSeeHtml('href="'.e(route('library', ['tag' => tag('woven')->id])).'"')
            ->assertDontSee(['Dehnbare Stoffe', 'Unisex']);
        Livewire::withCookie(SelectedLibrary::COOKIE, 'all')->test(Library::class)
            ->assertSee(['Webware', 'Dehnbare Stoffe']);
    });

    it('marks the active tag and offers to remove it', function () {
        Pattern::factory()->create()->tags()->attach(tag('woven'));

        Livewire::withQueryParams(['tag' => tag('woven')->id])->test(Library::class)
            ->assertSeeHtml('aria-current="true"')
            ->assertSee(__('tags.remove_filter', ['name' => 'Webware']));
    });
});

describe('tags on the detail page', function () {
    it('adds a typed tag at once and offers suggestions', function () {
        $pattern = Pattern::factory()->create();
        Tag::create(['name_de' => 'Bubikragen']);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->set('tagInput', 'bubi')
            ->assertSet('tagSuggestions', ['Bubikragen'])
            ->set('tagInput', 'Bubikragen') // picked from the suggestions
            ->call('addTag')
            ->assertHasNoErrors()
            ->assertSet('tagInput', '')
            ->assertSeeHtml('href="'.route('library', ['tag' => Tag::firstWhere('name_de', 'Bubikragen')->id]).'"');

        expect($pattern->tags()->pluck('name_de')->all())->toBe(['Bubikragen']);
    });

    it('recognises a known tag in either language and any case', function () {
        $pattern = Pattern::factory()->create();
        $tagsBefore = Tag::count();

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->set('tagInput', 'WOVEN FABRIC')->call('addTag')
            ->set('tagInput', 'webware')->call('addTag');

        expect($pattern->tags()->pluck('tags.id')->all())->toBe([tag('woven')->id])
            ->and(Tag::count())->toBe($tagsBefore);
    });

    it('creates a new tag and does not offer tags the pattern has already', function () {
        $pattern = Pattern::factory()->create();

        $component = Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->set('tagInput', '  Lieblingsstück ')->call('addTag');

        expect($pattern->tags()->sole()->name_de)->toBe('Lieblingsstück');
        $component->set('tagInput', 'lieb')->assertSet('tagSuggestions', []);
    });

    it('needs some text', function () {
        $pattern = Pattern::factory()->create();

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->set('tagInput', '   ')->call('addTag')->assertHasErrors('tagInput');
        expect($pattern->tags()->exists())->toBeFalse();
    });

    it('removes a tag from this pattern only', function () {
        [$pattern, $other] = Pattern::factory()->count(2)->create();
        $tag = Tag::create(['name_de' => 'Sommer']);
        $pattern->tags()->attach($tag);
        $other->tags()->attach($tag);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertSee(__('tags.remove', ['name' => 'Sommer']))
            ->call('removeTag', $tag->id)
            ->assertDontSee(__('tags.remove', ['name' => 'Sommer']));

        expect($pattern->tags()->exists())->toBeFalse()
            ->and($other->tags()->sole()->id)->toBe($tag->id)
            ->and(Tag::whereKey($tag->id)->exists())->toBeTrue();
    });
});
