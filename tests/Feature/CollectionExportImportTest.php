<?php

use App\Collection\CollectionArchive;
use App\Collection\CollectionExporter;
use App\Collection\CollectionImporter;
use App\Collection\CollectionImportFailed;
use App\Collection\ExportFiles;
use App\Collection\TransferStatus;
use App\Enums\ContentType;
use App\Enums\Difficulty;
use App\Enums\PaperFormat;
use App\Enums\PatternStatus;
use App\Livewire\CollectionData;
use App\Models\Category;
use App\Models\InboxFile;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\Tag;
use App\Models\User;
use App\Support\Login;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/*
 * Release 3, ticket 01: the whole collection as one ZIP, imported into an empty
 * installation (SPEC: Daten exportieren, importieren und sichern).
 *
 * Export and import need a real SQLite file (VACUUM INTO, swapping the file), so these
 * tests switch the default connection to a temporary file database. A second call gives
 * a new, empty "installation".
 */

const COLLECTION_TEST_CONNECTION = 'collection_test';

function collectionInstallation(string $journalMode = 'delete'): string
{
    $path = storage_path('framework/testing/collection-'.Str::random(10).'.sqlite');
    @mkdir(dirname($path), recursive: true);

    // Migrating takes a while, so every installation starts as a copy of one migrated file.
    static $template = null;
    if ($template === null) {
        $template = tempnam(sys_get_temp_dir(), 'patternarium-collection-test-');
        collectionUseDatabase($template, 'delete');
        Artisan::call('migrate', ['--force' => true]);
        DB::purge(COLLECTION_TEST_CONNECTION);
        register_shutdown_function(fn () => @unlink($template));
    }
    copy($template, $path);
    collectionUseDatabase($path, $journalMode);

    // A new installation has empty file folders.
    Storage::fake(PatternFile::DISK);
    Storage::fake(InboxFile::DISK);

    return $path;
}

function collectionUseDatabase(string $path, string $journalMode): void
{
    DB::purge(COLLECTION_TEST_CONNECTION);
    config(['database.connections.'.COLLECTION_TEST_CONNECTION => array_merge(config('database.connections.sqlite'), [
        'database' => $path,
        'journal_mode' => $journalMode,
    ])]);
    config(['database.default' => COLLECTION_TEST_CONNECTION]);
    DB::setDefaultConnection(COLLECTION_TEST_CONNECTION);
}

/** Patterns with files, categories, tags, a manufacturer, comments, people and status. */
function collectionSeed(): Pattern
{
    $manager = Login::manager();
    Login::enable($manager, 'Anni', 'geheim123');
    $other = User::factory()->create(['name' => 'Kim', 'password' => 'passwort1']);

    $manufacturer = Manufacturer::create(['name' => 'Fadenwerk']);
    $coats = Category::create(['craft' => 'sewing', 'name_de' => 'Mäntel', 'name_en' => 'Coats']);
    $predefined = Category::query()->where('craft', 'sewing')->whereNotNull('key')->first();
    $winter = Tag::create(['name_de' => 'Winter', 'name_en' => 'Winter']);

    $pattern = Pattern::create([
        'craft' => 'sewing',
        'title' => 'Mantel Ostwind',
        'manufacturer_id' => $manufacturer->id,
        'difficulty' => Difficulty::Advanced,
    ]);
    $pattern->categories()->attach(array_filter([$coats->id, $predefined?->id]));
    $pattern->tags()->attach($winter);

    $pdf = DummyPdf::make('Mantel Ostwind', pages: 2);
    Storage::disk(PatternFile::DISK)->put("{$pattern->id}/files/Ostwind A4.pdf", $pdf);
    $pattern->files()->create([
        'storage_path' => "{$pattern->id}/files/Ostwind A4.pdf",
        'original_name' => 'Ostwind A4.pdf',
        'content_type' => ContentType::Combined,
        'paper_format' => PaperFormat::A4,
        'has_layers' => false,
        'size_bytes' => strlen($pdf),
        'checksum_sha256' => hash('sha256', $pdf),
        'guessed' => false,
    ]);
    $pattern->comments()->create(['body' => 'Ärmel 2 cm länger', 'user_id' => $other->id]);
    $pattern->setStatus(PatternStatus::InProgress, $manager);
    $pattern->setStatus(PatternStatus::Done, $other);

    $second = Pattern::create(['craft' => 'knitting', 'title' => 'Socken Nordlicht']);
    $second->tags()->attach($winter);

    $inboxPdf = DummyPdf::make('Lose Datei');
    Storage::disk(InboxFile::DISK)->put('Lose Datei.pdf', $inboxPdf);
    InboxFile::create([
        'storage_path' => 'Lose Datei.pdf',
        'original_name' => 'Lose Datei.pdf',
        'size_bytes' => strlen($inboxPdf),
        'checksum_sha256' => hash('sha256', $inboxPdf),
    ]);

    return $pattern;
}

/** Every row of every table that belongs to the collection, plus every stored file. */
function collectionSnapshot(): array
{
    $tables = collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
        ->pluck('name')
        ->diff([...CollectionArchive::TRANSIENT_TABLES, 'migrations']);

    $rows = $tables->mapWithKeys(fn (string $table) => [$table => DB::table($table)->get()
        ->map(fn ($row) => array_diff_key((array) $row, ['remember_token' => true]))
        ->sortBy(fn (array $row) => json_encode($row))->values()->all()]);

    $files = collect([PatternFile::DISK, InboxFile::DISK])->mapWithKeys(fn (string $disk) => [$disk => collect(Storage::disk($disk)->allFiles())
        ->sort()->values()->mapWithKeys(fn (string $file) => [$file => hash('sha256', Storage::disk($disk)->get($file))])->all()]);

    return ['rows' => $rows->all(), 'files' => $files->all()];
}

function collectionZipPath(): string
{
    return storage_path('framework/testing/collection-'.Str::random(10).'.zip');
}

/** A copy of $zip with one more entry. */
function collectionZipWith(string $zip, string $name, string $content = 'x'): string
{
    $copy = collectionZipPath();
    copy($zip, $copy);
    $archive = new ZipArchive;
    $archive->open($copy);
    $archive->addFromString($name, $content);
    $archive->close();

    return $copy;
}

function collectionImportFails(string $zip): string
{
    try {
        app(CollectionImporter::class)->import($zip);
    } catch (CollectionImportFailed $failure) {
        return $failure->reason;
    }

    throw new RuntimeException('The import did not fail.');
}

/** Nothing changed: same rows, same files, no leftovers next to the database file. */
function expectCollectionUnchanged(object $test): void
{
    expect(collectionSnapshot())->toBe($test->before)
        ->and(Pattern::count())->toBe(0)
        ->and(glob($test->target.'.*'))->toBe([]);
}

afterEach(function () {
    DB::purge(COLLECTION_TEST_CONNECTION);
    config(['database.default' => 'sqlite']);
    DB::setDefaultConnection('sqlite');
    foreach (glob(storage_path('framework/testing/collection-*')) as $file) {
        @unlink($file);
    }
});

describe('export and import', function () {
    it('brings the same collection into an empty installation', function () {
        collectionInstallation();
        collectionSeed();
        $before = collectionSnapshot();
        $zip = collectionZipPath();

        $manifest = app(CollectionExporter::class)->exportTo($zip);

        expect($manifest)->toMatchArray([
            'format' => CollectionArchive::FORMAT,
            'format_version' => CollectionArchive::FORMAT_VERSION,
            'app_version' => config('app.version'),
            'patterns' => 2,
            'files' => 2,
        ])->and($manifest['migrations'])->toContain('2026_12_12_150000_add_title_suggestions_to_pattern_files_table')
            ->and($manifest['exported_at'])->not->toBeEmpty();

        collectionInstallation('wal');
        expect(Pattern::count())->toBe(0);

        $imported = app(CollectionImporter::class)->import($zip);

        expect($imported['patterns'])->toBe(2)
            ->and(collectionSnapshot())->toBe($before);

        $pattern = Pattern::query()->where('title', 'Mantel Ostwind')->firstOrFail();
        $anni = User::query()->where('name', 'Anni')->firstOrFail();
        $kim = User::query()->where('name', 'Kim')->firstOrFail();
        expect($pattern->manufacturer->name)->toBe('Fadenwerk')
            ->and($pattern->categories->pluck('name_de'))->toContain('Mäntel')
            ->and($pattern->tags->pluck('name_de')->all())->toBe(['Winter'])
            ->and($pattern->comments->first()->body)->toBe('Ärmel 2 cm länger')
            ->and($pattern->statusFor($anni))->toBe(PatternStatus::InProgress)
            ->and($pattern->statusFor($kim))->toBe(PatternStatus::Done)
            ->and(Login::enabled())->toBeTrue()
            ->and($anni->is_manager)->toBeTrue()
            ->and(Storage::disk(PatternFile::DISK)->get($pattern->files->first()->storage_path))->toStartWith('%PDF')
            ->and(InboxFile::count())->toBe(1);
    });

    it('leaves no sessions, queued jobs or remember tokens of the old installation', function () {
        collectionInstallation();
        collectionSeed();
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => 1, 'payload' => '', 'last_activity' => time()]);
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => time(), 'created_at' => time()]);
        User::query()->update(['remember_token' => 'remember-me']);
        $zip = collectionZipPath();
        app(CollectionExporter::class)->exportTo($zip);

        $archive = new ZipArchive;
        $archive->open($zip);
        $exported = storage_path('framework/testing/collection-exported.sqlite');
        file_put_contents($exported, $archive->getFromName(CollectionArchive::DATABASE));
        $archive->close();
        $copy = new PDO('sqlite:'.$exported);
        expect($copy->query('SELECT COUNT(*) FROM sessions')->fetchColumn())->toBe(0)
            ->and($copy->query('SELECT COUNT(*) FROM jobs')->fetchColumn())->toBe(0);
        $copy = null;

        collectionInstallation();
        app(CollectionImporter::class)->import($zip);

        expect(DB::table('sessions')->count())->toBe(0)
            ->and(DB::table('jobs')->count())->toBe(0)
            ->and(User::query()->whereNotNull('remember_token')->count())->toBe(0);
    });

    it('migrates an export of an older version', function () {
        collectionInstallation();
        collectionSeed();
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        $zip = collectionZipPath();
        $manifest = app(CollectionExporter::class)->exportTo($zip);
        expect($manifest['migrations'])->not->toContain('2026_12_12_150000_add_title_suggestions_to_pattern_files_table');

        collectionInstallation();
        app(CollectionImporter::class)->import($zip);

        expect(DB::table('migrations')->pluck('migration'))->toContain('2026_12_12_150000_add_title_suggestions_to_pattern_files_table')
            ->and(DB::getSchemaBuilder()->hasColumn('pattern_files', 'title_suggestions'))->toBeTrue()
            ->and(Pattern::count())->toBe(2);
    });
});

describe('a refused import leaves the installation unchanged', function () {
    beforeEach(function () {
        collectionInstallation();
        collectionSeed();
        $this->zip = collectionZipPath();
        app(CollectionExporter::class)->exportTo($this->zip);

        $this->target = collectionInstallation();
        $this->before = collectionSnapshot();
    });

    it('refuses an installation that is not empty', function () {
        Manufacturer::create(['name' => 'Garnhaus']);
        $this->before = collectionSnapshot();

        expect(collectionImportFails($this->zip))->toBe('not_empty');

        expectCollectionUnchanged($this);
    });

    it('refuses an installation with own categories or tags', function () {
        Tag::create(['name_de' => 'Eigen', 'name_en' => 'Own']);
        $this->before = collectionSnapshot();

        expect(collectionImportFails($this->zip))->toBe('not_empty');

        expectCollectionUnchanged($this);
    });

    it('refuses entries that leave their folder', function (string $name) {
        expect(collectionImportFails(collectionZipWith($this->zip, $name)))->toBe('unexpected_entry')
            ->and(file_exists(storage_path('framework/testing/evil.txt')))->toBeFalse();

        expectCollectionUnchanged($this);
    })->with([
        'parent folder' => 'files/patterns/../../evil.txt',
        'parent folder inside' => 'files/patterns/1/../../../evil.txt',
        'absolute path' => '/tmp/evil.txt',
        'backslashes' => 'files\\patterns\\..\\evil.txt',
        'unknown folder' => 'public/evil.txt',
        'unknown file' => 'evil.php',
        'dot segment' => 'files/inbox/./evil.txt',
    ]);

    it('refuses a symbolic link', function () {
        $zip = collectionZipWith($this->zip, 'files/patterns/link', '/etc/passwd');
        $archive = new ZipArchive;
        $archive->open($zip);
        $archive->setExternalAttributesName('files/patterns/link', ZipArchive::OPSYS_UNIX, (0120777 << 16));
        $archive->close();

        expect(collectionImportFails($zip))->toBe('unexpected_entry');

        expectCollectionUnchanged($this);
    });

    it('refuses an export of a newer version', function () {
        $zip = collectionZipPath();
        copy($this->zip, $zip);
        $archive = new ZipArchive;
        $archive->open($zip);
        $manifest = json_decode($archive->getFromName(CollectionArchive::MANIFEST), true);
        $manifest['migrations'][] = '2099_01_01_000000_from_the_future';
        $manifest['app_version'] = '9.0';
        $archive->addFromString(CollectionArchive::MANIFEST, json_encode($manifest));
        $archive->close();

        expect(collectionImportFails($zip))->toBe('newer_version');

        expectCollectionUnchanged($this);
    });

    it('refuses a ZIP without info file', function () {
        $zip = collectionZipPath();
        copy($this->zip, $zip);
        $archive = new ZipArchive;
        $archive->open($zip);
        $archive->deleteName(CollectionArchive::MANIFEST);
        $archive->close();

        expect(collectionImportFails($zip))->toBe('not_an_export');

        expectCollectionUnchanged($this);
    });

    it('refuses something that is no ZIP', function () {
        $file = collectionZipPath();
        file_put_contents($file, DummyPdf::make('Kein Export'));

        expect(collectionImportFails($file))->toBe('not_a_zip');

        expectCollectionUnchanged($this);
    });

    it('refuses a damaged database', function () {
        $zip = collectionZipPath();
        copy($this->zip, $zip);
        $archive = new ZipArchive;
        $archive->open($zip);
        $archive->addFromString(CollectionArchive::DATABASE, str_repeat('kaputt', 1000));
        $archive->close();

        expect(collectionImportFails($zip))->toBe('broken_database');

        expectCollectionUnchanged($this);
    });

    it('puts leftover files and the database back when unpacking fails', function () {
        Storage::disk(PatternFile::DISK)->put('99/leftover.txt', 'left over');
        $this->before = collectionSnapshot();
        // Two entries for the same file: the second cannot be written.
        $zip = collectionZipWith($this->zip, 'files/inbox/Lose Datei.pdf/', '');
        $archive = new ZipArchive;
        $archive->open($zip);
        $archive->addFromString('files/inbox/Lose Datei.pdf/inside.txt', 'x');
        $archive->close();

        expect(collectionImportFails($zip))->toBeIn(['broken_archive', 'unexpected']);

        expectCollectionUnchanged($this);
    });
});

describe('settings → data', function () {
    it('exports in the background and offers the ZIP for download', function () {
        collectionInstallation();
        collectionSeed();
        $this->actingAs(Login::manager());

        Livewire::test(CollectionData::class)
            ->call('export')
            ->assertSee(__('data.export.ready'))
            ->assertSee(__('data.export.download'));

        $status = TransferStatus::export()->get();
        expect($status['state'])->toBe(TransferStatus::DONE);

        $response = $this->get(route('settings.data.download', $status['file']))->assertOk();
        expect($response->headers->get('content-disposition'))->toContain($status['file']);

        $archive = new ZipArchive;
        expect($archive->open($response->getFile()->getPathname()))->toBeTrue()
            ->and($archive->locateName(CollectionArchive::MANIFEST))->not->toBeFalse();
        $archive->close();
    });

    it('keeps only the newest export and removes it after a day', function () {
        Storage::disk('local')->put('exports/patternarium-export-2026-12-01-100000.zip', 'old');
        Storage::disk('local')->put('exports/patternarium-export-2026-12-12-100000.zip', 'new');
        touch(Storage::disk('local')->path('exports/patternarium-export-2026-12-01-100000.zip'), now()->subHours(25)->getTimestamp());

        app(ExportFiles::class)->cleanup();
        expect(Storage::disk('local')->files('exports'))->toBe(['exports/patternarium-export-2026-12-12-100000.zip']);

        app(ExportFiles::class)->keepOnly('patternarium-export-2026-12-12-110000.zip');
        expect(Storage::disk('local')->files('exports'))->toBe([]);
    });

    it('serves only finished exports by their name', function () {
        Storage::disk('local')->put('collection/import.json', '{}');

        $this->get(route('settings.data.download', '..%2Fcollection%2Fimport.json'))->assertNotFound();
        $this->get(route('settings.data.download', 'patternarium-export-2026-12-12-100000.zip'))->assertNotFound();
    });

    it('imports an uploaded export after asking, and everyone signs in again', function () {
        collectionInstallation();
        collectionSeed();
        $zip = collectionZipPath();
        app(CollectionExporter::class)->exportTo($zip);
        collectionInstallation();

        $component = Livewire::test(CollectionData::class)
            ->set('archive', UploadedFile::fake()->createWithContent('Sammlung.zip', file_get_contents($zip)))
            ->assertHasNoErrors()
            ->assertSee(__('data.import.question', ['name' => 'Sammlung.zip']));

        expect(Pattern::count())->toBe(0);

        $component->call('import')->assertRedirect(route('settings.data'));

        expect(Pattern::count())->toBe(2)
            ->and(TransferStatus::import()->state())->toBe(TransferStatus::DONE)
            ->and(Storage::disk('local')->files('collection'))->toBe(['collection/import.json']);

        // The imported login is on: the page asks to sign in with an imported person.
        $this->get(route('settings.data'))->assertRedirect(route('login'));
    });

    it('shows why an import failed', function () {
        collectionInstallation();
        $zip = collectionZipPath();
        file_put_contents($zip, 'not a zip');

        Livewire::test(CollectionData::class)
            ->set('archive', UploadedFile::fake()->createWithContent('Sammlung.zip', file_get_contents($zip)))
            ->call('import')
            ->assertSee(__('data.import.errors.not_a_zip'))
            ->assertSee(__('data.import.unchanged'));
    });

    it('offers the import only in an empty installation', function () {
        Livewire::test(CollectionData::class)
            ->assertSee(__('data.import.drop'))
            ->assertDontSee(__('data.import.not_empty'));

        Pattern::factory()->create();

        Livewire::test(CollectionData::class)
            ->assertDontSee(__('data.import.drop'))
            ->assertSee(__('data.import.not_empty'))
            ->set('archive', UploadedFile::fake()->createWithContent('Sammlung.zip', 'PK'))
            ->call('import')
            ->assertHasErrors('archive');
    });

    it('accepts only ZIP files for the import', function () {
        Livewire::test(CollectionData::class)
            ->set('archive', UploadedFile::fake()->createWithContent('Sammlung.pdf', DummyPdf::make()))
            ->assertHasErrors('archive')
            ->assertDontSee(__('data.import.question', ['name' => 'Sammlung.pdf']));
    });

    it('takes a large export through the chunked upload', function () {
        config(['patterns.max_file_kb' => 1, 'patterns.max_collection_kb' => 10]);

        $this->postJson(route('uploads.store'), ['name' => 'Sammlung.zip', 'size' => 5000])->assertUnprocessable();
        $this->postJson(route('uploads.store'), ['name' => 'Sammlung.zip', 'size' => 5000, 'purpose' => 'collection'])->assertCreated();
        $this->postJson(route('uploads.store'), ['name' => 'Sammlung.zip', 'size' => 50000, 'purpose' => 'collection'])->assertUnprocessable();
    });
});

describe('access with the login on', function () {
    beforeEach(function () {
        $this->manager = Login::manager();
        Login::enable($this->manager, 'Anni', 'geheim123');
        $this->manager->refresh();
        $this->other = User::factory()->create(['name' => 'Kim', 'password' => 'passwort1']);
        Storage::disk('local')->put('exports/patternarium-export-2026-12-12-100000.zip', 'zip');
    });

    it('is open to the managing person', function () {
        $this->actingAs($this->manager);

        $this->get(route('settings'))->assertSee(route('settings.data'));
        $this->get(route('settings.data'))->assertOk()->assertSee(__('data.export.button'));
        $this->get(route('settings.data.download', 'patternarium-export-2026-12-12-100000.zip'))->assertOk();
        $this->getJson(route('settings.data.import-status'))->assertOk();
    });

    it('is closed to other people', function () {
        $this->actingAs($this->other);

        $this->get(route('settings'))->assertOk()->assertDontSee(route('settings.data'));
        $this->get(route('settings.data'))->assertForbidden();
        $this->get(route('settings.data.download', 'patternarium-export-2026-12-12-100000.zip'))->assertForbidden();
        $this->getJson(route('settings.data.import-status'))->assertForbidden();
        $this->postJson(route('uploads.store'), ['name' => 'Sammlung.zip', 'size' => 5000, 'purpose' => 'collection'])->assertForbidden();
    });

    it('lets no one else start an export or import', function (string $action) {
        $this->actingAs($this->manager);
        $component = Livewire::test(CollectionData::class);

        $this->actingAs($this->other);
        $component->call($action)->assertForbidden();

        expect(TransferStatus::export()->get())->toBeNull()
            ->and(TransferStatus::import()->get())->toBeNull();
    })->with(['export', 'import']);

    it('is closed to visitors who are not signed in', function () {
        $this->get(route('settings.data'))->assertRedirect(route('login'));
        $this->getJson(route('settings.data.import-status'))->assertUnauthorized();
    });
});

describe('artisan commands', function () {
    it('exports and imports without a browser', function () {
        collectionInstallation();
        collectionSeed();
        $before = collectionSnapshot();
        $zip = collectionZipPath();

        $this->artisan('collection:export', ['path' => $zip])->assertSuccessful();
        expect(file_exists($zip))->toBeTrue();

        collectionInstallation();
        $this->artisan('collection:import', ['path' => $zip, '--force' => true])->assertSuccessful();

        expect(collectionSnapshot())->toBe($before);
    });

    it('writes into a folder under a dated name', function () {
        collectionInstallation();
        $folder = storage_path('framework/testing/collection-folder');
        @mkdir($folder);

        $this->artisan('collection:export', ['path' => $folder])->assertSuccessful();

        expect(glob("{$folder}/patternarium-export-*.zip"))->toHaveCount(1);
        array_map('unlink', glob("{$folder}/*"));
        rmdir($folder);
    });

    it('refuses to import into a collection that is not empty', function () {
        collectionInstallation();
        collectionSeed();
        $zip = collectionZipPath();
        app(CollectionExporter::class)->exportTo($zip);

        $this->artisan('collection:import', ['path' => $zip, '--force' => true])
            ->expectsOutputToContain(__('data.import.errors.not_empty'))
            ->assertFailed();
    });
});
