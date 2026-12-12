<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
use App\Jobs\ReadTitleSuggestions;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Hints;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/*
 * Release 2, ticket 01: where the title suggestions are read, stored and shown
 * (SPEC: Nacharbeiten, "Phase 2 – Titelvorschlag"). All names are invented.
 */

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Storage::fake('local');
});

function titledPdf(string $filename, string $name): UploadedFile
{
    return DummyPdf::upload($filename, texts: [['text' => $name, 'size' => 36]], infoTitle: '');
}

function addTitleSourceFile(Pattern $pattern, UploadedFile $upload, ContentType $type): PatternFile
{
    return app(PatternFileStore::class)->store($pattern, $upload, new FileProperties($type, PaperFormat::A4, false, false));
}

describe('reading and storing', function () {
    it('queues the reading after creating a pattern with instructions', function () {
        Queue::fake();

        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse')
            ->set('newFiles', [titledPdf('Anleitung.pdf', 'Lindgard')])
            ->call('save');

        $file = PatternFile::sole();
        Queue::assertPushed(ReadTitleSuggestions::class, fn ($job) => $job->file->is($file));
    });

    it('stores what it reads, also an empty result', function () {
        $pattern = Pattern::factory()->create();
        $named = addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions);
        $empty = addTitleSourceFile(Pattern::factory()->create(), DummyPdf::upload('download.pdf', texts: [['text' => 'inklusive', 'size' => 20]], infoTitle: ''), ContentType::Instructions);

        (new ReadTitleSuggestions($named))->handle(app(TitleSuggestions::class));
        (new ReadTitleSuggestions($empty))->handle(app(TitleSuggestions::class));

        expect($named->fresh()->title_suggestions)->toBe(['Lindgard'])
            ->and($empty->fresh()->title_suggestions)->toBe([])
            ->and(app(TitleSuggestions::class)->forPattern($pattern))->toBe(['Lindgard']);
    });

    it('reads the instructions, else the combined file, never a pattern sheet', function () {
        $pattern = Pattern::factory()->create();
        addTitleSourceFile($pattern, titledPdf('Bogen.pdf', 'Schnittteile'), ContentType::PatternSheet);
        $combined = addTitleSourceFile($pattern, titledPdf('Kombi.pdf', 'Faltenrock'), ContentType::Combined);

        expect(app(TitleSuggestions::class)->sourceFor($pattern)?->is($combined))->toBeTrue();

        $instructions = addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions);

        expect(app(TitleSuggestions::class)->sourceFor($pattern->fresh())?->is($instructions))->toBeTrue();
    });

    it('has no suggestions without instructions', function () {
        $pattern = Pattern::factory()->create();
        addTitleSourceFile($pattern, titledPdf('Bogen.pdf', 'Lindgard'), ContentType::PatternSheet);

        app(TitleSuggestions::class)->queue($pattern);

        expect(app(TitleSuggestions::class)->forPattern($pattern))->toBe([]);
    });

    it('reads the new source when an edit makes another file the instructions', function () {
        Queue::fake();
        $pattern = Pattern::factory()->create(['craft' => 'sewing', 'title' => 'Bluse']);
        $file = addTitleSourceFile($pattern, titledPdf('Datei.pdf', 'Lindgard'), ContentType::PatternSheet);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('existing.0.content_type', 'instructions')
            ->call('save');

        Queue::assertPushed(ReadTitleSuggestions::class, fn ($job) => $job->file->is($file));
    });

    it('reads every existing pattern again on request', function () {
        Queue::fake();
        $pattern = Pattern::factory()->create();
        $file = addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions);
        $file->forceFill(['title_suggestions' => ['Alt']])->save();

        $this->artisan('patterns:title-suggestions')->assertSuccessful();

        expect($file->fresh()->title_suggestions)->toBeNull();
        Queue::assertPushed(ReadTitleSuggestions::class, fn ($job) => $job->file->is($file));
    });
});

describe('the create form', function () {
    it('shows suggestions once instructions are uploaded', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->assertDontSee('data-title-suggestion', false)
            ->set('newFiles', [titledPdf('Anleitung.pdf', 'Lindgard')])
            ->assertSeeHtml('wire:click="useTitleSuggestion(&#039;Lindgard&#039;)"');
    });

    it('replaces an empty or cryptic title and appends to a real one', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('newFiles', [DummyPdf::upload('Anleitung.pdf', texts: [
                ['text' => 'Lindgard', 'size' => 36],
                ['text' => 'Raglanshirt', 'size' => 20],
            ], infoTitle: '')])
            ->set('title', 'schnittmuster-48213')
            ->call('useTitleSuggestion', 'Raglanshirt')
            ->assertSet('title', 'Raglanshirt')
            ->call('useTitleSuggestion', 'Lindgard')
            ->assertSet('title', 'Raglanshirt Lindgard');
    });

    it('only offers what it suggested', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse')
            ->call('useTitleSuggestion', 'Irgendwas')
            ->assertSet('title', 'Bluse');
    });
});

describe('the edit form', function () {
    it('shows the stored suggestions unless the title already is one', function () {
        $pattern = Pattern::factory()->create(['craft' => 'sewing', 'title' => 'schnittmuster-48213']);
        addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions)
            ->forceFill(['title_suggestions' => ['Lindgard', 'Raglanshirt']])->save();

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSee('data-title-suggestion', false)
            ->call('useTitleSuggestion', 'Lindgard')
            ->assertSet('title', 'Lindgard')
            ->assertDontSee('data-title-suggestion', false);

        expect($pattern->fresh()->title)->toBe('schnittmuster-48213');
    });
});

describe('Nacharbeiten', function () {
    it('offers the suggestions at a cryptic title and saves the chosen one', function () {
        $pattern = Pattern::factory()->create(['title' => 'schnittmuster-48213']);
        addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions)
            ->forceFill(['title_suggestions' => ['Lindgard']])->save();
        app(HintChecker::class)->refresh($pattern);

        Livewire::test(Hints::class)
            ->assertSeeHtml("wire:click=\"useTitleSuggestion({$pattern->id}, &#039;Lindgard&#039;)\"")
            ->call('useTitleSuggestion', $pattern->id, 'Lindgard');

        expect($pattern->fresh()->title)->toBe('Lindgard')
            ->and($pattern->hints()->pluck('rule')->all())->not->toContain('cryptic_title');
    });

    it('ignores a title it did not suggest', function () {
        $pattern = Pattern::factory()->create(['title' => 'schnittmuster-48213']);
        app(HintChecker::class)->refresh($pattern);

        Livewire::test(Hints::class)->call('useTitleSuggestion', $pattern->id, 'Irgendwas');

        expect($pattern->fresh()->title)->toBe('schnittmuster-48213');
    });
});

it('shows only the title on the tile', function () {
    $pattern = Pattern::factory()->create(['title' => 'Bluse']);
    addTitleSourceFile($pattern, titledPdf('Anleitung.pdf', 'Lindgard'), ContentType::Instructions)
        ->forceFill(['title_suggestions' => ['Lindgard']])->save();

    $this->get(route('library'))->assertSee('Bluse')->assertDontSee('Lindgard');
});
