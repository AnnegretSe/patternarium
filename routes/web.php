<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChunkedUploadController;
use App\Http\Controllers\CollectionDataController;
use App\Http\Controllers\HelpScreenshotController;
use App\Http\Controllers\InboxFileController;
use App\Http\Controllers\PatternFileController;
use App\Http\Controllers\PatternImageController;
use App\Http\Controllers\ThumbnailController;
use App\Livewire\CollectionData;
use App\Livewire\CreateCategory;
use App\Livewire\CreatePattern;
use App\Livewire\CreateTag;
use App\Livewire\EditPattern;
use App\Livewire\Help;
use App\Livewire\Hints;
use App\Livewire\ImportFolder;
use App\Livewire\Inbox;
use App\Livewire\Library;
use App\Livewire\ManageCategories;
use App\Livewire\MergeEntries;
use App\Livewire\People;
use App\Livewire\PreviewInboxFile;
use App\Livewire\PreviewPatternFile;
use App\Livewire\Settings;
use App\Livewire\ShowPattern;
use Illuminate\Support\Facades\Route;

Route::get('/', Library::class)->name('library');
Route::get('/patterns/create', CreatePattern::class)->name('patterns.create');
Route::get('/patterns/{pattern}', ShowPattern::class)->name('patterns.show');
Route::get('/patterns/{pattern}/edit', EditPattern::class)->name('patterns.edit');
Route::get('/patterns/{pattern}/thumbnail', ThumbnailController::class)->name('patterns.thumbnail');

Route::get('/images/{image}/{size}', PatternImageController::class)->name('images.show');

Route::get('/files/{patternFile}/download', [PatternFileController::class, 'download'])->name('pattern-files.download');
Route::get('/files/{patternFile}/inline', [PatternFileController::class, 'inline'])->name('pattern-files.inline');
Route::get('/files/{patternFile}/preview', PreviewPatternFile::class)->name('pattern-files.preview');
Route::get('/files/{patternFile}/motif/{size}', [PatternFileController::class, 'motifPreview'])->name('pattern-files.motif');

Route::get('/inbox', Inbox::class)->name('inbox');
Route::get('/import', ImportFolder::class)->name('import');
Route::get('/todo', Hints::class)->name('hints');
Route::get('/inbox/{inboxFile}/download', [InboxFileController::class, 'download'])->name('inbox-files.download');
Route::get('/inbox/{inboxFile}/inline', [InboxFileController::class, 'inline'])->name('inbox-files.inline');
Route::get('/inbox/{inboxFile}/preview', PreviewInboxFile::class)->name('inbox-files.preview');

// Optional login (release 2, SPEC: Login und Personen); App\Http\Middleware\RequireLogin guards the rest.
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Release 4.1, ticket 02: the user guide from docs/, with its screenshots.
Route::get('/help', Help::class)->name('help');
Route::get('/help/screenshots/{language}/{file}', HelpScreenshotController::class)->name('help.screenshot');

Route::get('/settings', Settings::class)->name('settings');
Route::get('/settings/people', People::class)->name('settings.people');
Route::get('/settings/categories', ManageCategories::class)->name('categories.index');
Route::get('/settings/merge', MergeEntries::class)->name('settings.merge');
// Release 3, ticket 01: export and import the whole collection.
Route::get('/settings/data', CollectionData::class)->name('settings.data');
Route::get('/settings/data/exports/{file}', [CollectionDataController::class, 'download'])->name('settings.data.download');
// Release 3, ticket 05: download an automatic backup.
Route::get('/settings/data/backups/{file}', [CollectionDataController::class, 'downloadBackup'])->name('settings.data.backups.download');
Route::get('/settings/data/import-status', [CollectionDataController::class, 'importStatus'])->name('settings.data.import-status');
Route::get('/categories/create', CreateCategory::class)->name('categories.create');
Route::get('/tags/create', CreateTag::class)->name('tags.create');

// Chunked uploads for large files (App\Uploads\ChunkedUploads).
Route::post('/uploads', [ChunkedUploadController::class, 'store'])->name('uploads.store');
Route::post('/uploads/{upload}/chunks', [ChunkedUploadController::class, 'chunk'])->whereUuid('upload')->name('uploads.chunks');
Route::post('/uploads/{upload}/complete', [ChunkedUploadController::class, 'complete'])->whereUuid('upload')->name('uploads.complete');
Route::delete('/uploads/{upload}', [ChunkedUploadController::class, 'destroy'])->whereUuid('upload')->name('uploads.destroy');
