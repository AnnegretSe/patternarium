<?php

use App\Enums\Craft;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Models\Manufacturer;
use App\Models\Pattern;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Livewire;

function createWithManufacturer(string $manufacturer, string $title = 'Coat', string $craft = 'sewing'): Pattern
{
    Livewire::test(CreatePattern::class)
        ->set('craft', $craft)
        ->set('title', $title)
        ->set('manufacturer', $manufacturer)
        ->call('save')
        ->assertHasNoErrors();

    return Pattern::where('title', $title)->sole();
}

it('creates a new manufacturer when saving', function () {
    $pattern = createWithManufacturer('nadelwerk');

    expect($pattern->manufacturer->name)->toBe('nadelwerk')
        ->and(Manufacturer::count())->toBe(1);
});

it('reuses an existing manufacturer regardless of case and spaces', function (string $typed) {
    $existing = Manufacturer::create(['name' => 'Fadenmaß']);

    $pattern = createWithManufacturer($typed);

    expect($pattern->manufacturer_id)->toBe($existing->id)
        ->and($pattern->manufacturer->name)->toBe('Fadenmaß')
        ->and(Manufacturer::count())->toBe(1);
})->with(['fadenmaß', '  FADENMAß ', 'Fadenmaß']);

it('shares manufacturers across libraries', function () {
    $sewing = createWithManufacturer('Lotte & Ludwig', 'Shirt', 'sewing');
    $knitting = createWithManufacturer('lotte & ludwig', 'Hat', 'knitting');

    expect($knitting->manufacturer_id)->toBe($sewing->manufacturer_id);
});

it('allows a pattern without manufacturer', function () {
    $pattern = createWithManufacturer('   ');

    expect($pattern->manufacturer_id)->toBeNull()
        ->and(Manufacturer::count())->toBe(0);
});

it('limits the manufacturer name length', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Coat')
        ->set('manufacturer', str_repeat('a', 256))
        ->call('save')
        ->assertHasErrors(['manufacturer' => 'max']);
});

it('keeps manufacturer names unique in the database', function () {
    Manufacturer::create(['name' => 'nadelwerk']);

    Manufacturer::create(['name' => 'NADELWERK']);
})->throws(UniqueConstraintViolationException::class);

it('suggests existing manufacturers while typing, matches at the start first', function () {
    foreach (['nadelwerk', 'Schnittmuster Nadel', 'Fadenmaß', 'Stichwerk'] as $name) {
        Manufacturer::create(['name' => $name]);
    }

    $component = Livewire::test(CreatePattern::class)->set('manufacturer', 'NADE');

    expect($component->get('manufacturerSuggestions'))->toBe(['nadelwerk', 'Schnittmuster Nadel']);
    $component->assertSee('nadelwerk')->assertDontSee('Stichwerk');
});

it('suggests nothing for an empty input and treats wildcards literally', function () {
    Manufacturer::create(['name' => 'nadelwerk']);
    Manufacturer::create(['name' => '100% Wolle']);

    expect(Livewire::test(CreatePattern::class)->set('manufacturer', '')->get('manufacturerSuggestions'))->toBe([])
        ->and(Livewire::test(CreatePattern::class)->set('manufacturer', '%')->get('manufacturerSuggestions'))->toBe(['100% Wolle'])
        ->and(Livewire::test(CreatePattern::class)->set('manufacturer', '_')->get('manufacturerSuggestions'))->toBe([]);
});

it('shows whether a new manufacturer will be created', function () {
    Manufacturer::create(['name' => 'nadelwerk']);

    Livewire::test(CreatePattern::class)
        ->set('manufacturer', 'Neu & Anders')
        ->assertSee(__('manufacturers.will_be_created'))
        ->set('manufacturer', 'NadelWerk')
        ->assertDontSee(__('manufacturers.will_be_created'));
});

it('shows the manufacturer on tile and pattern page', function () {
    $pattern = createWithManufacturer('<b>Studio</b>');

    $this->get(route('library'))->assertSee('<b>Studio</b>')->assertDontSee('<b>Studio</b>', false);
    $this->get(route('patterns.show', $pattern))->assertSee('<b>Studio</b>');
});

it('changes and removes the manufacturer in the edit form', function () {
    $pattern = createWithManufacturer('nadelwerk');

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->assertSet('manufacturer', 'nadelwerk')
        ->set('manufacturer', 'Stichwerk')
        ->call('save');
    expect($pattern->refresh()->manufacturer->name)->toBe('Stichwerk');

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('manufacturer', '')
        ->call('save');
    expect($pattern->refresh()->manufacturer_id)->toBeNull()
        ->and(Manufacturer::where('name', 'nadelwerk')->exists())->toBeTrue(); // stays for suggestions
});

it('keeps the pattern when its manufacturer is deleted', function () {
    $pattern = createWithManufacturer('nadelwerk');

    $pattern->manufacturer->delete();

    expect($pattern->refresh()->manufacturer_id)->toBeNull();
});

it('keeps the library of the pattern untouched', function () {
    $pattern = createWithManufacturer('nadelwerk', craft: 'crochet');

    expect($pattern->craft)->toBe(Craft::Crochet);
});
