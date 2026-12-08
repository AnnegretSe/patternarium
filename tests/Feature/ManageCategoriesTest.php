<?php

use App\Enums\Craft;
use App\Livewire\CreateCategory;
use App\Livewire\ManageCategories;
use App\Models\Category;
use App\Models\Pattern;
use App\Support\SelectedLibrary;
use Livewire\Livewire;

function cat(Craft $craft, string $key): Category
{
    return Category::where('craft', $craft)->where('key', $key)->sole();
}

describe('creating', function () {
    it('is reachable from the plus menu', function () {
        $this->get(route('library'))->assertSee(route('categories.create'), false);
    });

    it('needs only one name', function (string $field) {
        Livewire::test(CreateCategory::class)
            ->set('craft', 'sewing')
            ->set($field, '  Lieblinge ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('categories.index', ['craft' => 'sewing']));

        $category = Category::whereNull('key')->sole();
        expect($category->{$field === 'nameDe' ? 'name_de' : 'name_en'})->toBe('Lieblinge')
            ->and($category->{$field === 'nameDe' ? 'name_en' : 'name_de'})->toBeNull()
            ->and($category->parent_id)->toBeNull()
            ->and($category->craft)->toBe(Craft::Sewing);
    })->with(['nameDe', 'nameEn']);

    it('requires a name and a library', function () {
        Livewire::test(CreateCategory::class)
            ->set('craft', '')
            ->call('save')
            ->assertHasErrors(['craft' => 'required', 'nameDe' => 'required_without']);
    });

    it('preselects the library from the header and a parent from the link', function () {
        $women = cat(Craft::Knitting, 'women');

        Livewire::withCookie(SelectedLibrary::COOKIE, 'crochet')
            ->test(CreateCategory::class)
            ->assertSet('craft', 'crochet');

        Livewire::withQueryParams(['parent' => $women->id])
            ->test(CreateCategory::class)
            ->assertSet('craft', 'knitting')
            ->assertSet('parentId', (string) $women->id);
    });

    it('creates a subcategory at the end of its siblings', function () {
        $women = cat(Craft::Sewing, 'women');

        Livewire::test(CreateCategory::class)
            ->set('craft', 'sewing')
            ->set('parentId', (string) $women->id)
            ->set('nameDe', 'Blusen')
            ->call('save')
            ->assertHasNoErrors();

        $blouses = Category::firstWhere('name_de', 'Blusen');
        expect($blouses->parent_id)->toBe($women->id)
            ->and($blouses->sort_order)->toBeGreaterThan(cat(Craft::Sewing, 'women.accessories')->sort_order);
    });

    it('rejects a parent of another library', function () {
        Livewire::test(CreateCategory::class)
            ->set('craft', 'sewing')
            ->set('parentId', (string) cat(Craft::Knitting, 'women')->id)
            ->set('nameDe', 'Blusen')
            ->call('save')
            ->assertHasErrors(['parentId']);
    });
});

describe('managing', function () {
    it('is linked from the settings and lists the tree of one library', function () {
        $this->get(route('settings'))->assertSee(route('categories.index'), false);

        Livewire::withQueryParams(['craft' => 'crochet'])
            ->test(ManageCategories::class)
            ->assertSee('Spielzeug & Amigurumi')
            ->assertSeeHtml('data-category="'.cat(Craft::Crochet, 'women')->id.'"')
            ->assertDontSeeHtml('data-category="'.cat(Craft::Sewing, 'women')->id.'"');
    });

    it('shows how many patterns are in a category', function () {
        $tops = cat(Craft::Sewing, 'women.tops');
        Pattern::factory()->count(2)->create(['craft' => Craft::Sewing])->each(fn (Pattern $p) => $p->categories()->attach($tops));

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->assertSeeHtml('data-pattern-count="'.$tops->id.':2"');
    });

    it('renames in both languages', function () {
        $tops = cat(Craft::Sewing, 'women.tops');

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', $tops->id)
            ->assertSet('editDe', 'Oberteile')
            ->assertSet('editEn', 'Tops')
            ->set('editDe', 'Shirts & Blusen')
            ->set('editEn', '')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSet('editingId', null);

        expect($tops->refresh())
            ->name_de->toBe('Shirts & Blusen')
            ->name_en->toBeNull()
            ->key->toBe('women.tops');
    });

    it('needs one name when renaming', function () {
        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', cat(Craft::Sewing, 'women.tops')->id)
            ->set('editDe', ' ')
            ->set('editEn', '')
            ->call('saveEdit')
            ->assertHasErrors(['editDe' => 'required_without']);
    });

    it('moves a category with its subtree to another parent or to the top level', function () {
        $women = cat(Craft::Sewing, 'women');
        $kids = cat(Craft::Sewing, 'kids');

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', $women->id)
            ->set('editParent', (string) $kids->id)
            ->call('saveEdit')
            ->assertHasNoErrors();
        expect($women->refresh()->parent_id)->toBe($kids->id)
            ->and(cat(Craft::Sewing, 'women.tops')->parent_id)->toBe($women->id);

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', $women->id)
            ->set('editParent', '')
            ->call('saveEdit');
        expect($women->refresh()->parent_id)->toBeNull();
    });

    it('refuses to move a category into itself or below itself', function (string $target) {
        $women = cat(Craft::Sewing, 'women');
        $tops = cat(Craft::Sewing, 'women.tops');
        $child = Category::create(['craft' => Craft::Sewing, 'parent_id' => $tops->id, 'name_de' => 'Blusen']);
        $parent = ['self' => $women, 'child' => $tops, 'grandchild' => $child][$target];

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', $women->id)
            ->assertDontSeeHtml('<option value="'.$parent->id.'"')
            ->set('editParent', (string) $parent->id)
            ->call('saveEdit')
            ->assertHasErrors(['editParent']);

        expect($women->refresh()->parent_id)->toBeNull();
    })->with(['self', 'child', 'grandchild']);

    it('refuses to move a category into another library', function () {
        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('edit', cat(Craft::Sewing, 'women.tops')->id)
            ->set('editParent', (string) cat(Craft::Knitting, 'men')->id)
            ->call('saveEdit')
            ->assertHasErrors(['editParent']);
    });

    it('changes the order among siblings', function () {
        $women = cat(Craft::Sewing, 'women');
        $men = cat(Craft::Sewing, 'men');
        $order = fn () => Category::where('craft', Craft::Sewing)->whereNull('parent_id')->orderBy('sort_order')->pluck('key')->all();

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])->call('moveDown', $women->id);
        expect($order())->toBe(['men', 'women', 'kids', 'bags_home']);

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])->call('moveUp', $men->id)->call('moveUp', $men->id);
        expect($order())->toBe(['men', 'women', 'kids', 'bags_home']);

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])->call('moveDown', cat(Craft::Sewing, 'bags_home')->id);
        expect($order())->toBe(['men', 'women', 'kids', 'bags_home']);
    });

    it('deletes an empty category', function () {
        $toys = cat(Craft::Sewing, 'bags_home.toys');

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->assertSeeHtml('wire:confirm="'.e(__('categories.manage.delete_confirm', ['name' => 'Spielzeug & Amigurumi'])).'"')
            ->call('delete', $toys->id)
            ->assertHasNoErrors();

        expect($toys->fresh())->toBeNull();
    });

    it('refuses to delete a category with patterns or subcategories', function () {
        $tops = cat(Craft::Sewing, 'women.tops');
        Pattern::factory()->create(['craft' => Craft::Sewing])->categories()->attach($tops);

        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])
            ->call('delete', $tops->id)
            ->assertHasErrors(['delete'])
            ->assertSee(trans_choice('categories.manage.not_empty_patterns', 1, ['name' => 'Oberteile']))
            ->call('delete', cat(Craft::Sewing, 'women')->id)
            ->assertSee(__('categories.manage.not_empty_children', ['name' => 'Frauen']));

        expect($tops->fresh())->not->toBeNull();
    });

    it('returns 404 for unknown categories', function () {
        Livewire::test(ManageCategories::class, ['craft' => 'sewing'])->call('delete', 99999)->assertNotFound();
    });
});
