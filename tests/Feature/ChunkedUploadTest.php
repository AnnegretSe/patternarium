<?php

use App\Livewire\CreatePattern;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Uploads\ChunkedUploads;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake(FileUploadConfiguration::disk()); // Livewire's temporary upload disk in tests
    Storage::fake(PatternFile::DISK);
    config(['patterns.chunk_kb' => 1]); // 1 KB chunks keep the tests small
});

function startUpload(string $name, int $size): string
{
    return test()->postJson(route('uploads.store'), ['name' => $name, 'size' => $size])
        ->assertCreated()
        ->assertJsonPath('chunk_size', 1024)
        ->json('id');
}

function sendChunk(string $id, int $offset, string $bytes)
{
    return test()->call('POST', route('uploads.chunks', $id), [], [], [], [
        'HTTP_X_UPLOAD_OFFSET' => (string) $offset,
        'CONTENT_TYPE' => 'application/octet-stream',
        'HTTP_ACCEPT' => 'application/json',
    ], $bytes);
}

/** Uploads $bytes in 1 KB chunks and returns the "complete" response. */
function uploadInChunks(string $name, string $bytes)
{
    $id = startUpload($name, strlen($bytes));
    foreach (str_split($bytes, 1024) as $i => $chunk) {
        sendChunk($id, $i * 1024, $chunk)->assertOk()->assertJsonPath('received', min(strlen($bytes), ($i + 1) * 1024));
    }

    return test()->postJson(route('uploads.complete', $id));
}

it('assembles the chunks, checks the size and returns the checksum', function () {
    $bytes = DummyPdf::make('Big', pages: 3);

    $response = uploadInChunks('Wilma A0.pdf', $bytes)->assertOk()
        ->assertJsonPath('sha256', hash('sha256', $bytes));

    $path = TemporaryUploadedFile::extractPathFromSignedPath($response->json('path'));
    expect($path)->not->toBeFalse()
        ->and(Storage::disk(FileUploadConfiguration::disk())->get(FileUploadConfiguration::path($path)))->toBe($bytes)
        ->and(Storage::disk('local')->allFiles(ChunkedUploads::DIRECTORY))->toBe([]);
});

it('hands the assembled file to the form like a normal upload', function () {
    $path = uploadInChunks('Lotte Naehanleitung.pdf', DummyPdf::make('Lotte'))->json('path');

    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Lotte')
        ->call('_finishUpload', 'newFiles', [$path], true)
        ->assertSet('rows.0.name', 'Lotte Naehanleitung.pdf')
        ->assertSet('rows.0.content_type', 'instructions')
        ->call('save')
        ->assertHasNoErrors();

    expect(PatternFile::sole())->original_name->toBe('Lotte Naehanleitung.pdf');
});

it('works for gallery images too', function () {
    $jpeg = (function () {
        $image = new Imagick;
        $image->newImage(50, 50, new ImagickPixel('red'));
        $image->setImageFormat('jpeg');

        return $image->getImageBlob();
    })();
    $path = uploadInChunks('Foto.jpg', $jpeg)->json('path');
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('_finishUpload', 'newImages', [$path], true)
        ->assertHasNoErrors();

    expect($pattern->images()->count())->toBe(1);
});

it('refuses a chunk at the wrong offset and tells where to resume', function () {
    $id = startUpload('a.pdf', 3000);
    sendChunk($id, 0, str_repeat('a', 1024))->assertOk();

    sendChunk($id, 0, str_repeat('a', 1024))->assertStatus(409)->assertJsonPath('received', 1024);
    sendChunk($id, 2048, str_repeat('a', 952))->assertStatus(409)->assertJsonPath('received', 1024);
});

it('refuses chunks that are too large or go past the end', function () {
    $id = startUpload('a.pdf', 1500);

    sendChunk($id, 0, str_repeat('a', 1025))->assertStatus(422);
    sendChunk($id, 0, str_repeat('a', 1024))->assertOk();
    sendChunk($id, 1024, str_repeat('a', 600))->assertStatus(422);
});

it('refuses to complete an incomplete upload', function () {
    $id = startUpload('a.pdf', 2000);
    sendChunk($id, 0, str_repeat('a', 1024));

    test()->postJson(route('uploads.complete', $id))->assertStatus(422);
});

it('validates name and size when starting', function () {
    config(['patterns.max_file_kb' => 10]);

    test()->postJson(route('uploads.store'), ['name' => 'big.pdf', 'size' => 10 * 1024 + 1])->assertUnprocessable()->assertJsonValidationErrors('size');
    test()->postJson(route('uploads.store'), ['name' => '', 'size' => 10])->assertJsonValidationErrors('name');
    test()->postJson(route('uploads.store'), ['name' => 'empty.pdf', 'size' => 0])->assertJsonValidationErrors('size');
});

it('cancels an upload and removes its chunks', function () {
    $id = startUpload('a.pdf', 3000);
    sendChunk($id, 0, str_repeat('a', 1024));

    test()->deleteJson(route('uploads.destroy', $id))->assertNoContent();

    expect(Storage::disk('local')->allFiles(ChunkedUploads::DIRECTORY))->toBe([]);
    sendChunk($id, 1024, 'a')->assertNotFound();
});

it('answers 404 for unknown uploads and refuses non-uuid ids', function () {
    sendChunk('5b3c1f0e-0000-4000-8000-000000000000', 0, 'a')->assertNotFound();
    test()->postJson('/uploads/../../etc/complete')->assertNotFound();
});

it('cleans up abandoned uploads after a day', function () {
    $old = startUpload('old.pdf', 3000);
    $fresh = startUpload('fresh.pdf', 3000);
    $this->travel(25)->hours();
    touch(Storage::disk('local')->path(ChunkedUploads::DIRECTORY."/{$fresh}/meta.json"), now()->getTimestamp());

    app(ChunkedUploads::class)->cleanup();

    expect(Storage::disk('local')->exists(ChunkedUploads::DIRECTORY."/{$old}"))->toBeFalse()
        ->and(Storage::disk('local')->exists(ChunkedUploads::DIRECTORY."/{$fresh}"))->toBeTrue();
});

it('uses chunked uploads in every drop zone', function () {
    $pattern = Pattern::factory()->create();

    $this->get(route('patterns.create'))->assertSee('data-chunked-upload="newFiles"', false)->assertDontSee('wire:model="newFiles"', false);
    $this->get(route('patterns.edit', $pattern))->assertSee('data-chunked-upload="newFiles"', false);
    $this->get(route('patterns.show', $pattern))->assertSee('data-chunked-upload="newImages"', false);
    $this->get(route('library'))->assertSee('name="csrf-token"', false);
});
