<?php

use App\Enums\Craft;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Library;
use App\Models\Category;
use App\Models\Pattern;
use App\Support\SelectedLibrary;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;

function seedCategories(): void
{
    (new CategorySeeder)->run();
}

function category(Craft $craft, string $key): Category
{
    return Category::where('craft', $craft)->where('key', $key)->sole();
}

function inLibrary(?Craft $craft): void
{
    test()->withUnencryptedCookie(SelectedLibrary::COOKIE, $craft->value ?? SelectedLibrary::ALL);
    Livewire::withCookie(SelectedLibrary::COOKIE, $craft->value ?? SelectedLibrary::ALL);
}

describe('seeder', function () {
    it('creates the base structure for every library', function () {
        seedCategories();

        foreach ([Craft::Sewing, Craft::Knitting, Craft::Crochet] as $craft) {
            expect(Category::where('craft', $craft)->whereNull('parent_id')->orderBy('sort_order')->pluck('key')->all())
                ->toBe(['women', 'men', 'kids', 'bags_home']);
        }
        $tops = category(Craft::Sewing, 'women.tops');
        expect($tops->parent->key)->toBe('women')
            ->and($tops->name_de)->toBe('Oberteile')
            ->and($tops->name_en)->toBe('Tops')
            ->and(category(Craft::Crochet, 'bags_home.toys')->name_en)->toBe('Toys & Amigurumi')
            ->and(Category::where('craft', Craft::Sewing)->count())->toBe(4 + 10 + 8 + 10 + 4);
    });

    it('gives plotting its own tree of occasions and motifs (release 3)', function () {
        expect(Category::where('craft', Craft::Plotting)->whereNull('parent_id')->orderBy('sort_order')->pluck('key')->all())
            ->toBe(['occasions', 'motifs'])
            ->and(Category::where('craft', Craft::Plotting)->where('parent_id', category(Craft::Plotting, 'occasions')->id)->orderBy('sort_order')->pluck('name_de')->all())
            ->toBe(['Weihnachten', 'Ostern', 'Geburtstag', 'Hochzeit', 'Halloween', 'Taufe & Geburt', 'Schulanfang'])
            ->and(Category::where('craft', Craft::Plotting)->where('parent_id', category(Craft::Plotting, 'motifs')->id)->orderBy('sort_order')->pluck('name_en')->all())
            ->toBe(['Animals', 'Plants & Flowers', 'Quotes & Lettering', 'Patterns & Ornaments', 'Kids'])
            ->and(category(Craft::Plotting, 'occasions.baptism_birth')->name_en)->toBe('Baptism & Birth')
            ->and(Category::where('craft', Craft::Plotting)->where('key', 'women')->exists())->toBeFalse();
    });

    it('can run again without duplicates and keeps renamed or moved categories', function () {
        seedCategories();
        $tops = category(Craft::Sewing, 'women.tops');
        $tops->update(['name_de' => 'Shirts', 'parent_id' => category(Craft::Sewing, 'men')->id]);
        $count = Category::count();

        seedCategories();

        expect(Category::count())->toBe($count)
            ->and($tops->refresh()->name_de)->toBe('Shirts')
            ->and($tops->parent->key)->toBe('men');
    });

    it('runs once with the migrations, not with db:seed', function () {
        expect(Category::where('craft', Craft::Sewing)->where('key', 'women')->exists())->toBeTrue();

        category(Craft::Sewing, 'bags_home.toys')->delete();
        $this->seed();

        expect(Category::where('craft', Craft::Sewing)->where('key', 'bags_home.toys')->exists())->toBeFalse();
    });
});

describe('names', function () {
    it('uses the name of the current language and falls back to the other one', function () {
        $both = new Category(['name_de' => 'Frauen', 'name_en' => 'Women']);
        $germanOnly = new Category(['name_de' => 'Lieblinge', 'name_en' => null]);
        $englishOnly = new Category(['name_de' => null, 'name_en' => 'Favourites']);

        App::setLocale('de');
        expect($both->name)->toBe('Frauen')->and($englishOnly->name)->toBe('Favourites');
        App::setLocale('en');
        expect($both->name)->toBe('Women')->and($germanOnly->name)->toBe('Lieblinge');
    });
});

describe('assigning', function () {
    beforeEach(fn () => seedCategories());

    it('assigns several categories when creating', function () {
        $women = category(Craft::Sewing, 'women.tops');
        $men = category(Craft::Sewing, 'men.tops');

        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Unisex Shirt')
            ->set('categoryIds', [$women->id, $men->id])
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->categories->pluck('id')->sort()->values()->all())
            ->toBe(collect([$women->id, $men->id])->sort()->values()->all());
    });

    it('offers only categories of the selected library', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'knitting')
            ->assertSee('value="'.category(Craft::Knitting, 'women.tops')->id.'"', false)
            ->assertDontSee('value="'.category(Craft::Sewing, 'women.tops')->id.'"', false);
    });

    it('rejects a category of another library', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Shirt')
            ->set('categoryIds', [category(Craft::Knitting, 'women.tops')->id])
            ->call('save')
            ->assertHasErrors(['categoryIds.0']);
    });

    it('drops chosen categories when the library changes before the first save', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('categoryIds', [category(Craft::Sewing, 'women.tops')->id])
            ->set('craft', 'crochet')
            ->assertSet('categoryIds', []);
    });

    it('allows a pattern without category', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')->set('title', 'Shirt')->call('save')->assertHasNoErrors();

        expect(Pattern::sole()->categories)->toBeEmpty();
    });

    it('changes categories in the edit form', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $pattern->categories()->attach(category(Craft::Sewing, 'women.tops'));
        $dresses = category(Craft::Sewing, 'women.dresses');

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('categoryIds', [category(Craft::Sewing, 'women.tops')->id])
            ->set('categoryIds', [$dresses->id])
            ->call('save')
            ->assertHasNoErrors();

        expect($pattern->categories()->pluck('categories.id')->all())->toBe([$dresses->id]);
    });

    it('shows the category paths on the pattern page, linked to the filter', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $tops = category(Craft::Sewing, 'women.tops');
        $pattern->categories()->attach($tops);

        $this->get(route('patterns.show', $pattern))
            ->assertSeeInOrder(['Frauen', '→', 'Oberteile'])
            ->assertSee(route('library', ['category' => $tops->id]), false);
    });
});

describe('switching the library', function () {
    beforeEach(fn () => seedCategories());

    it('removes the categories of the old library after confirmation', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $pattern->categories()->attach(category(Craft::Sewing, 'women.tops'));
        $hat = category(Craft::Knitting, 'women.accessories');

        $component = Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('craft', 'knitting')
            ->assertSet('categoryIds', [])
            ->assertSee(trans_choice('categories.switch_warning', 1))
            ->assertSeeHtml('wire:confirm="'.e(trans_choice('categories.switch_confirm', 1)).'"');

        $component->set('categoryIds', [$hat->id])->call('save')->assertHasNoErrors();

        expect($pattern->refresh()->craft)->toBe(Craft::Knitting)
            ->and($pattern->categories()->pluck('categories.id')->all())->toBe([$hat->id]);
    });

    it('asks nothing when the pattern has no categories or the library stays', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('craft', 'knitting')
            ->assertDontSeeHtml('wire:confirm="')
            ->assertDontSee(trans_choice('categories.switch_warning', 1));

        $pattern->categories()->attach(category(Craft::Sewing, 'women.tops'));
        Livewire::test(EditPattern::class, ['pattern' => $pattern->refresh()])
            ->assertDontSee(trans_choice('categories.switch_warning', 1));
    });

    it('gets the old categories back when switching back before saving', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $tops = category(Craft::Sewing, 'women.tops');
        $pattern->categories()->attach($tops);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('craft', 'knitting')
            ->set('craft', 'sewing')
            ->assertSet('categoryIds', [$tops->id]);
    });
});

describe('sidebar and filter', function () {
    beforeEach(fn () => seedCategories());

    it('shows the tree of the selected library', function () {
        inLibrary(Craft::Sewing);

        $this->get(route('library'))
            ->assertSee(route('library', ['category' => category(Craft::Sewing, 'women.tops')->id]), false)
            ->assertDontSee(route('library', ['category' => category(Craft::Knitting, 'women.tops')->id]), false);
    });

    it('shows all three trees under library headings for "all"', function () {
        inLibrary(null);

        $this->get(route('library'))
            ->assertSeeInOrder([Craft::Sewing->label(), 'Frauen', Craft::Knitting->label(), 'Frauen', Craft::Crochet->label(), 'Frauen'])
            ->assertSee(route('library', ['category' => category(Craft::Crochet, 'kids.baby')->id]), false);
    });

    it('filters by a category including its subcategories', function () {
        inLibrary(Craft::Sewing);
        $blouse = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Blouse']);
        $blouse->categories()->attach(category(Craft::Sewing, 'women.tops'));
        $dress = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Dress']);
        $dress->categories()->attach(category(Craft::Sewing, 'women.dresses'));
        $shirt = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Shirt']);
        $shirt->categories()->attach(category(Craft::Sewing, 'men.tops'));
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Loose']);

        Livewire::withQueryParams(['category' => category(Craft::Sewing, 'women')->id])
            ->test(Library::class)
            ->assertSee(['Blouse', 'Dress'])
            ->assertDontSee(['Shirt', 'Loose']);

        Livewire::withQueryParams(['category' => category(Craft::Sewing, 'women.tops')->id])
            ->test(Library::class)
            ->assertSee('Blouse')
            ->assertDontSee(['Dress', 'Shirt']);
    });

    it('marks the active category and offers to clear the filter', function () {
        inLibrary(Craft::Sewing);
        $tops = category(Craft::Sewing, 'women.tops');

        $this->get(route('library', ['category' => $tops->id]))
            ->assertSee('aria-current="page"', false)
            ->assertSee(__('categories.show_all'));
    });

    it('ignores the filter for a category of another library', function () {
        inLibrary(Craft::Sewing);
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Blouse']);

        Livewire::withQueryParams(['category' => category(Craft::Knitting, 'women')->id])
            ->test(Library::class)
            ->assertSee('Blouse');
        Livewire::withQueryParams(['category' => 99999])->test(Library::class)->assertSee('Blouse');
    });
});
