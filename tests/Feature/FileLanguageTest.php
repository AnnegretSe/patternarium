<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Import\ImportStaging;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\ImportFolder;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

// Release 4, ticket 01: the language of a pattern file (SPEC: "Release 4: Import Stricken und Häkeln").

beforeEach(function () {
    Storage::fake('local');
    Storage::fake(PatternFile::DISK);
    Storage::fake(ImportStaging::DISK);
    Queue::fake();
});

function knittingPatternWith(array $files): Pattern
{
    $pattern = Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Wolkenschal']);
    foreach ($files as $name => $language) {
        app(PatternFileStore::class)->store(
            $pattern,
            DummyPdf::upload($name),
            new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false, $language),
        );
    }

    return $pattern;
}

describe('create form', function () {
    it('suggests the language from the filename and stores it', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'knitting')
            ->set('title', 'Wolkenschal')
            ->set('newFiles', [
                DummyPdf::upload('Wolkenschal deutsch.pdf'),
                DummyPdf::upload('Wolkenschal english.pdf'),
                DummyPdf::upload('Wolkenschal.pdf'),
            ])
            ->assertSet('rows.0.language', 'de')
            ->assertSet('rows.1.language', 'en')
            ->assertSet('rows.2.language', '')
            ->assertSee(__('files.fields.language'))
            ->assertSeeHtml('data-language-select')
            ->call('save')
            ->assertHasNoErrors();

        expect(PatternFile::orderBy('id')->pluck('language')->all())->toBe(['de', 'en', null]);
    });

    it('keeps a language picked by hand without ending the guess', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse')
            ->set('newFiles', [DummyPdf::upload('12345.pdf')])
            ->assertSet('rows.0.guessed', true)
            ->set('rows.0.language', 'fr')
            ->assertSet('rows.0.guessed', true)
            ->set('newFiles', [DummyPdf::upload('67890 deutsch.pdf')])
            ->assertSet('rows.0.language', 'fr')
            ->assertSet('rows.1.language', 'de');
    });

    it('rejects an unknown language', function () {
        Livewire::test(CreatePattern::class)
            ->set('title', 'Bluse')
            ->set('newFiles', [DummyPdf::upload('Bluse.pdf')])
            ->set('rows.0.language', 'xx')
            ->call('save')
            ->assertHasErrors('rows.0.language');
    });
});

describe('edit form', function () {
    it('changes the language of a stored file and keeps it guessed', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Knitting]);
        $file = app(PatternFileStore::class)->store(
            $pattern,
            DummyPdf::upload('Wolkenschal.pdf'),
            new FileProperties(ContentType::Instructions, PaperFormat::A4, false, true),
        );

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('existing.0.language', '')
            ->set('existing.0.language', 'nl')
            ->call('save')
            ->assertHasNoErrors();

        expect($file->refresh())->language->toBe('nl')->guessed->toBeTrue();
    });

    it('clears the language', function () {
        $pattern = knittingPatternWith(['Wolkenschal deutsch.pdf' => 'de']);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('existing.0.language', 'de')
            ->set('existing.0.language', '')
            ->call('save')
            ->assertHasNoErrors();

        expect($pattern->files()->first()->language)->toBeNull();
    });
});

describe('detail page', function () {
    it('shows the language as a badge and lists files in the UI language first', function () {
        app()->setLocale('de');
        $pattern = knittingPatternWith([
            'A Wolkenschal english.pdf' => 'en',
            'B Wolkenschal suomeksi.pdf' => 'fi',
            'C Wolkenschal deutsch.pdf' => 'de',
            'D Wolkenschal.pdf' => null,
        ]);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertSeeHtml('data-file-language')
            ->assertSeeInOrder(['C Wolkenschal deutsch.pdf', 'A Wolkenschal english.pdf', 'B Wolkenschal suomeksi.pdf', 'D Wolkenschal.pdf'])
            ->assertSee(__('files.languages.fi'));
    });

    it('puts English files first for an English interface', function () {
        app()->setLocale('en');
        $pattern = knittingPatternWith(['A Schal deutsch.pdf' => 'de', 'B Schal english.pdf' => 'en']);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertSeeInOrder(['B Schal english.pdf', 'A Schal deutsch.pdf']);
    });
});

describe('folder import', function () {
    function languagePreview(): Testable
    {
        $component = Livewire::test(ImportFolder::class)->set('craft', 'knitting')->call('startStaging');
        $id = $component->get('staging');
        foreach (['Root/Wolkenschal/Wolkenschal deutsch.pdf' => 'a', 'Root/Wolkenschal/Wolkenschal english.pdf' => 'b', 'Root/Wolkenschal/Wolkenschal Anleitung.pdf' => 'c'] as $path => $title) {
            Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
        }

        return $component->call('stagingComplete');
    }

    function fileIdIn(array $plan, string $name): string
    {
        foreach ($plan['roots'] as $root) {
            foreach ([$root, ...$root['children']] as $node) {
                foreach ($node['files'] ?? [] as $file) {
                    if ($file['name'] === $name) {
                        return $file['id'];
                    }
                }
            }
        }
        throw new RuntimeException("No file {$name}");
    }

    it('suggests the language in the preview and imports it, also when changed', function () {
        $component = languagePreview();
        $plan = $component->get('plan');
        $german = fileIdIn($plan, 'Wolkenschal deutsch.pdf');
        $english = fileIdIn($plan, 'Wolkenschal english.pdf');
        $unnamed = fileIdIn($plan, 'Wolkenschal Anleitung.pdf');

        expect($component->get('edits')[$german]['language'])->toBe('de')
            ->and($component->get('edits')[$english]['language'])->toBe('en')
            ->and($component->get('edits')[$unnamed]['language'])->toBe('');
        $component->assertSeeHtml('data-language-select');

        $component->set("edits.{$unnamed}.language", 'fi')
            ->set("edits.{$english}.language", '')
            ->call('import')
            ->assertHasNoErrors();

        expect(PatternFile::orderBy('original_name')->pluck('language', 'original_name')->all())->toBe([
            'Wolkenschal Anleitung.pdf' => 'fi',
            'Wolkenschal deutsch.pdf' => 'de',
            'Wolkenschal english.pdf' => null,
        ]);
    });

    it('rejects an unknown language in the preview', function () {
        $component = languagePreview();
        $german = fileIdIn($component->get('plan'), 'Wolkenschal deutsch.pdf');

        $component->set("edits.{$german}.language", 'xx')->call('import')->assertHasErrors("edits.{$german}.language");
    });
});
