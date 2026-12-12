<?php

use App\Enums\Craft;
use App\Enums\FactSheetField;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Library;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Support\SelectedLibrary;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Release 2, ticket 06: the fact sheet (Steckbrief), free-text details per library.
 */

function factSheetSearch(array $query, string $craft = 'sewing')
{
    return Livewire::withCookie(SelectedLibrary::COOKIE, $craft)->withQueryParams($query)->test(Library::class);
}

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Queue::fake();
});

describe('fields per library', function () {
    it('gives every library its own fields', function (Craft $craft, array $fields) {
        expect(array_map(fn (FactSheetField $field) => $field->value, $craft->factSheetFields()))->toBe($fields);
    })->with([
        'sewing' => [Craft::Sewing, ['sizes', 'fabric_recommendation', 'fabric_requirement', 'notions', 'usage_license']],
        'knitting' => [Craft::Knitting, ['sizes', 'yarn', 'yarn_amount', 'needle_size', 'gauge', 'notions']],
        'crochet' => [Craft::Crochet, ['sizes', 'yarn', 'yarn_amount', 'needle_size', 'gauge', 'notions']],
        'plotting' => [Craft::Plotting, ['sizes', 'notions', 'usage_license']],
    ]);

    it('calls the sizes dimensions when plotting', function () {
        expect(FactSheetField::Sizes->label(Craft::Plotting))->toBe('Maße')
            ->and(FactSheetField::Sizes->label(Craft::Sewing))->toBe('Größen')
            ->and(FactSheetField::UsageLicense->label(Craft::Sewing))->toBe('Nutzung / Lizenz');
    });

    it('calls the needle size a hook size when crocheting', function () {
        expect(FactSheetField::NeedleSize->label(Craft::Knitting))->toBe(__('fact_sheet.fields.needle_size'))
            ->and(FactSheetField::NeedleSize->label(Craft::Crochet))->toBe(__('fact_sheet.fields.hook_size'))
            ->and(__('fact_sheet.fields.hook_size', [], 'de'))->toBe('Häkelnadel');
    });

    it('searches every field except the sizes', function () {
        expect(FactSheetField::searchable())->not->toContain(FactSheetField::Sizes)
            ->and(count(FactSheetField::searchable()))->toBe(count(FactSheetField::cases()) - 1);
    });
});

describe('form', function () {
    it('shows only the fields of the chosen library', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->assertSee(__('fact_sheet.fields.fabric_requirement'))
            ->assertDontSee(__('fact_sheet.fields.gauge'))
            ->set('craft', 'crochet')
            ->assertSee(__('fact_sheet.fields.gauge'))
            ->assertSee(__('fact_sheet.fields.hook_size'))
            ->assertDontSee(__('fact_sheet.fields.fabric_requirement'));
    });

    it('stores the fact sheet of a new pattern, trimmed, empty as null', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'knitting')
            ->set('title', 'Raglan Sweater')
            ->set('factSheet.yarn', '  Merino fine  ')
            ->set('factSheet.gauge', '22 M × 30 R = 10 cm')
            ->set('factSheet.sizes', '   ')
            ->call('save')
            ->assertHasNoErrors();

        $pattern = Pattern::sole();
        expect($pattern->yarn)->toBe('Merino fine')
            ->and($pattern->gauge)->toBe('22 M × 30 R = 10 cm')
            ->and($pattern->sizes)->toBeNull();
    });

    it('loads and saves the fact sheet when editing', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'sizes' => '34–50', 'notions' => 'Reißverschluss']);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('factSheet.sizes', '34–50')
            ->assertSet('factSheet.notions', 'Reißverschluss')
            ->set('factSheet.fabric_requirement', '1,8 m bei 140 cm')
            ->set('factSheet.notions', '')
            ->call('save')
            ->assertHasNoErrors();

        $pattern->refresh();
        expect($pattern->fabric_requirement)->toBe('1,8 m bei 140 cm')
            ->and($pattern->sizes)->toBe('34–50')
            ->and($pattern->notions)->toBeNull();
    });

    it('keeps hidden values when the library changes', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'fabric_recommendation' => 'Jersey']);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('craft', 'knitting')
            ->assertDontSee(__('fact_sheet.fields.fabric_recommendation'))
            ->set('factSheet.yarn', 'Sockenwolle')
            ->call('save')
            ->assertHasNoErrors();

        $pattern->refresh();
        expect($pattern->craft)->toBe(Craft::Knitting)
            ->and($pattern->yarn)->toBe('Sockenwolle')
            ->and($pattern->fabric_recommendation)->toBe('Jersey');
    });

    it('limits the length of a field', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Blouse')
            ->set('factSheet.notions', str_repeat('x', 2001))
            ->call('save')
            ->assertHasErrors(['factSheet.notions' => 'max']);
    });

    it('ignores keys that are no fact sheet field', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Blouse')
            ->set('factSheet.title', 'Hacked')
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->title)->toBe('Blouse');
    });
});

describe('detail page', function () {
    it('shows the filled fields of the library next to the cover, below the tags', function () {
        $pattern = Pattern::factory()->create([
            'craft' => Craft::Crochet,
            'title' => 'Amigurumi Fuchs',
            'needle_size' => '3,5 mm',
            'yarn' => 'Baumwolle',
            'fabric_recommendation' => 'Hidden sewing value',
        ]);

        $this->get(route('patterns.show', $pattern))
            ->assertOk()
            ->assertSeeInOrder(['data-pattern-tags', 'data-fact-sheet', __('fact_sheet.fields.yarn'), 'Baumwolle', __('fact_sheet.fields.hook_size'), '3,5 mm'], false)
            ->assertDontSee(__('fact_sheet.fields.gauge'))
            ->assertDontSee('Hidden sewing value');
    });

    it('sets measurements in the mono font', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'sizes' => '34–50', 'fabric_recommendation' => 'Jersey']);

        $html = $this->get(route('patterns.show', $pattern))->getContent();

        expect($html)->toMatch('/<dd[^>]*font-mono[^>]*>\s*34–50/')
            ->and($html)->not->toMatch('/<dd[^>]*font-mono[^>]*>\s*Jersey/');
    });

    it('shows no fact sheet when every field of the library is empty', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'yarn' => 'Only for knitting']);

        $this->get(route('patterns.show', $pattern))
            ->assertOk()
            ->assertDontSee('data-fact-sheet', false)
            ->assertDontSee(__('fact_sheet.title'));
    });
});

describe('search', function () {
    it('finds fact sheet text, but not the sizes', function () {
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Shirt Mila', 'fabric_recommendation' => 'Jersey, Sweat', 'sizes' => '44–56']);
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Rock Ida', 'notions' => 'Reißverschluss 20 cm']);
        Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Hose Paula']);

        factSheetSearch(['q' => 'jersey'])->assertSee('Shirt Mila')->assertDontSee(['Rock Ida', 'Hose Paula']);
        factSheetSearch(['q' => 'reissverschluss'])->assertSee('Rock Ida')->assertDontSee(['Shirt Mila', 'Hose Paula']);
        factSheetSearch(['q' => '44'])->assertDontSee(['Shirt Mila', 'Rock Ida', 'Hose Paula']);
    });

    it('finds yarn and gauge in knitting patterns', function () {
        Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Socken Ella', 'yarn' => 'Sockenwolle 4-fach']);
        Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Mütze Ben']);

        factSheetSearch(['q' => 'sockenwolle'], 'knitting')->assertSee('Socken Ella')->assertDontSee('Mütze Ben');
    });
});
