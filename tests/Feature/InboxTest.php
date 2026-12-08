<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Livewire\Inbox;
use App\Models\InboxFile;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake(InboxFile::DISK);
    Storage::fake(PatternFile::DISK);
});

it('is reachable from the plus menu and the sidebar shows the count', function () {
    $this->get(route('library'))
        ->assertSee(route('inbox'), false)
        ->assertSeeHtml('data-inbox-count="0"');

    Livewire::test(Inbox::class)->set('newFiles', [DummyPdf::upload('a.pdf'), DummyPdf::upload('b.pdf', title: 'B')]);

    $this->get(route('library'))->assertSeeHtml('data-inbox-count="2"');
});

it('stores dropped files right away with checksum, also non-PDFs', function () {
    $pdf = DummyPdf::upload('Wilma A0.pdf');
    $svg = UploadedFile::fake()->createWithContent('Plott.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

    Livewire::test(Inbox::class)
        ->set('newFiles', [$pdf, $svg])
        ->assertHasNoErrors()
        ->assertSet('newFiles', [])
        ->assertSee(['Wilma A0.pdf', 'Plott.svg']);

    $file = InboxFile::firstWhere('original_name', 'Wilma A0.pdf');
    expect($file)
        ->size_bytes->toBe($pdf->getSize())
        ->checksum_sha256->toBe(hash_file('sha256', $pdf->getRealPath()))
        ->and(InboxFile::count())->toBe(2);
    Storage::disk(InboxFile::DISK)->assertExists($file->storage_path);
});

it('keeps two files with the same name apart', function () {
    Livewire::test(Inbox::class)
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf', title: 'Other')]);

    expect(InboxFile::pluck('storage_path')->unique())->toHaveCount(2);
});

it('limits the file size', function () {
    config(['patterns.max_file_kb' => 1]);

    Livewire::test(Inbox::class)
        ->set('newFiles', [UploadedFile::fake()->create('big.pdf', 2)])
        ->assertHasErrors(['newFiles.0' => 'max']);
    expect(InboxFile::count())->toBe(0);
});

it('warns about a file that is already in a pattern or in the inbox, with links', function () {
    $pattern = Pattern::factory()->create(['title' => 'Mantel Wilma']);
    $bytes = DummyPdf::make('Same');
    app(PatternFileStore::class)->store($pattern, UploadedFile::fake()->createWithContent('Wilma.pdf', $bytes), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));

    $component = Livewire::test(Inbox::class)
        ->set('newFiles', [UploadedFile::fake()->createWithContent('copy.pdf', $bytes)])
        ->assertSee(__('inbox.duplicate.title', ['name' => 'copy.pdf']))
        ->assertSee('Mantel Wilma')
        ->assertSeeHtml('href="'.route('patterns.show', $pattern).'"');

    $component->set('newFiles', [UploadedFile::fake()->createWithContent('copy again.pdf', $bytes)])
        ->assertSee(__('inbox.duplicate.title', ['name' => 'copy again.pdf']))
        ->assertSee(__('inbox.duplicate.in_inbox', ['name' => 'copy.pdf']));
});

it('does not warn about different files', function () {
    Livewire::test(Inbox::class)
        ->set('newFiles', [DummyPdf::upload('a.pdf'), DummyPdf::upload('b.pdf', title: 'B')])
        ->assertSet('warnings', []);
});

it('keeps or removes a duplicate from the warning', function () {
    $bytes = DummyPdf::make('Same');
    InboxFile::query()->delete();
    $component = Livewire::test(Inbox::class)
        ->set('newFiles', [UploadedFile::fake()->createWithContent('one.pdf', $bytes)])
        ->set('newFiles', [UploadedFile::fake()->createWithContent('two.pdf', $bytes)]);
    $two = InboxFile::firstWhere('original_name', 'two.pdf');

    $component->call('keep', $two->id)->assertSet('warnings', []);
    expect($two->fresh())->not->toBeNull();

    $component->set('newFiles', [UploadedFile::fake()->createWithContent('three.pdf', $bytes)]);
    $three = InboxFile::firstWhere('original_name', 'three.pdf');
    $component->call('delete', $three->id)->assertSet('warnings', []);
    expect($three->fresh())->toBeNull();
    Storage::disk(InboxFile::DISK)->assertMissing($three->storage_path);
});

it('deletes a file with confirmation', function () {
    Livewire::test(Inbox::class)->set('newFiles', [DummyPdf::upload('a.pdf')]);
    $file = InboxFile::sole();

    Livewire::test(Inbox::class)
        ->assertSeeHtml('wire:confirm="'.e(__('inbox.delete_confirm', ['name' => 'a.pdf'])).'"')
        ->call('delete', $file->id);

    expect(InboxFile::count())->toBe(0);
    Storage::disk(InboxFile::DISK)->assertMissing($file->storage_path);
    Livewire::test(Inbox::class)->call('delete', $file->id)->assertNotFound();
});

it('downloads and previews PDFs from the inbox', function () {
    Livewire::test(Inbox::class)->set('newFiles', [DummyPdf::upload('Anleitung.pdf'), UploadedFile::fake()->createWithContent('x.svg', '<svg/>')]);
    $pdf = InboxFile::firstWhere('original_name', 'Anleitung.pdf');
    $svg = InboxFile::firstWhere('original_name', 'x.svg');

    $this->get(route('inbox'))->assertSee(route('inbox-files.preview', $pdf), false)->assertDontSee(route('inbox-files.preview', $svg), false);
    $this->get(route('inbox-files.download', $pdf))->assertOk()->assertDownload('Anleitung.pdf');
    $this->get(route('inbox-files.inline', $pdf))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('inbox-files.preview', $pdf))->assertOk()->assertSee('data-pdf-viewer', false)->assertSee(route('inbox-files.inline', $pdf), false);
    $this->get(route('inbox-files.inline', $svg))->assertNotFound();
    $this->get(route('inbox-files.preview', $svg))->assertNotFound();
});

it('shows an empty state', function () {
    $this->get(route('inbox'))->assertOk()->assertSee(__('inbox.empty'));
});

it('uses the chunked drop zone', function () {
    $this->get(route('inbox'))->assertSee('data-chunked-upload="newFiles"', false);
});
