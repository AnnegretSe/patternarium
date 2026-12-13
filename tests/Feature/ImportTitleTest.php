<?php

use App\Enums\Craft;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Livewire\ImportFolder;
use App\Models\Pattern;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/** Stages dummy PDFs under the given paths (titles differ, so no duplicates). */
function stageTitled(array $paths): string
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($paths as $path) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($path));
    }

    return $id;
}

/** @return list<array<string, mixed>> every pattern node of a plan */
function patternNodes(array $plan): array
{
    $found = [];
    $walk = function (array $nodes) use (&$walk, &$found) {
        foreach ($nodes as $node) {
            if ($node['kind'] === 'pattern') {
                $found[] = $node;
            }
            $walk($node['children'] ?? []);
        }
    };
    $walk($plan['roots']);

    return $found;
}

it('cleans the title of a pattern folder and of a loose file', function () {
    $plan = app(ImportPlanner::class)->plan(stageTitled([
        'Stricken/Jacken/1000-ABCD-465-D__Wiesental_Strickjacke_mit_Kapuze.pdf',
        'Stricken/Socken/AnleitungSockenwunder1/Sockenwunder1.pdf',
        'Stricken/Socken/AnleitungSockenwunder1/Sockenwunder1 Bild.pdf',
    ]), Craft::Knitting);

    expect(array_column(patternNodes($plan), 'title'))
        ->toContain('Wiesental Strickjacke mit Kapuze')
        ->toContain('Sockenwunder 1');
});

it('shows the original name in the preview and can take it as the title', function () {
    Queue::fake();
    $component = Livewire::test(ImportFolder::class)->set('craft', 'knitting')->call('startStaging');
    $id = $component->get('staging');
    Storage::disk(ImportStaging::DISK)->put("{$id}/files/Root/MUSTERWORT-in-english-last-version(1).pdf", DummyPdf::make('m'));
    $component->call('stagingComplete');

    $edits = $component->get('edits');
    $patternId = collect($edits)->filter(fn (array $fields) => isset($fields['title']))->keys()->sole();

    expect($edits[$patternId]['title'])->toBe('Musterwort');
    $component->assertSee('MUSTERWORT-in-english-last-version(1).pdf')
        ->assertSee(__('import.preview.use_original'));

    $component->call('useOriginalTitle', $patternId);
    expect($component->get('edits')[$patternId]['title'])->toBe('MUSTERWORT-in-english-last-version(1)');

    $component->call('import');
    expect(Pattern::sole()->title)->toBe('MUSTERWORT-in-english-last-version(1)');
});
