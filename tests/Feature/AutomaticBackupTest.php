<?php

use App\Collection\Backups;
use App\Collection\BackupSettings;
use App\Collection\CollectionExporter;
use App\Collection\TransferStatus;
use App\Enums\BackupFrequency;
use App\Jobs\ExportCollection;
use App\Jobs\ImportCollection;
use App\Livewire\CollectionData;
use App\Models\User;
use App\Support\Login;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
 * Release 3, ticket 05: the app backs up the collection by itself, daily or weekly, and
 * keeps the newest N (SPEC: Daten exportieren, importieren und sichern).
 *
 * The real exporter is covered by CollectionExportImportTest (it needs a file database);
 * here a stand-in writes a small dummy ZIP, or fails on request.
 */

/** Replaces the exporter; it writes a dummy ZIP the way the real one does (complete or not at all). */
function backupFakeExporter(bool $fails = false): object
{
    $exporter = new class extends CollectionExporter
    {
        public bool $fails = false;

        public int $calls = 0;

        public function exportTo(string $path, ?callable $progress = null): array
        {
            $this->calls++;
            if ($this->fails) {
                // The real exporter leaves nothing behind when it fails.
                throw new RuntimeException('disk full');
            }
            @mkdir(dirname($path), recursive: true);
            file_put_contents($path, 'PK dummy backup '.Str::random(20));

            return ['patterns' => 0, 'files' => 0];
        }
    };
    $exporter->fails = $fails;
    app()->instance(CollectionExporter::class, $exporter);

    return $exporter;
}

/** A complete backup taken at $time (Y-m-d H:i:s). */
function backupFile(string $time): string
{
    $name = 'patternarium-backup-'.Carbon::parse($time)->format('Y-m-d-His').'.zip';
    Storage::disk(Backups::DISK)->put($name, 'PK old backup');

    return $name;
}

/** @return list<string> names of the files in the backup folder, sorted */
function backupFolder(): array
{
    $files = Storage::disk(Backups::DISK)->files();
    sort($files);

    return $files;
}

function backupEvent(): Event
{
    return collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'collection:backup'));
}

/** Whether `schedule:run` would start the backup right now. */
function backupScheduledNow(): bool
{
    $event = backupEvent();

    return $event->isDue(app()) && $event->filtersPass(app());
}

describe('settings', function () {
    it('is off by default and keeps 2', function () {
        expect(BackupSettings::frequency())->toBe(BackupFrequency::Off)
            ->and(BackupSettings::keep())->toBe(2);
    });

    it('is stored for the whole installation, not per person', function () {
        $this->actingAs(Login::manager());

        Livewire::test(CollectionData::class)
            ->assertSet('backupFrequency', 'off')
            ->assertSet('backupKeep', 2)
            ->set('backupFrequency', 'weekly')
            ->set('backupKeep', 5)
            ->call('saveBackup')
            ->assertHasNoErrors()
            ->assertSee(__('data.backup.saved'));

        expect(DB::table('app_settings')->where('key', 'backup_frequency')->value('value'))->toBe('weekly')
            ->and(DB::table('app_settings')->where('key', 'backup_keep')->value('value'))->toBe('5')
            ->and(BackupSettings::frequency())->toBe(BackupFrequency::Weekly)
            ->and(BackupSettings::keep())->toBe(5);
    });

    it('refuses invalid values', function (string $frequency, int $keep, string $field) {
        $this->actingAs(Login::manager());

        Livewire::test(CollectionData::class)
            ->set('backupFrequency', $frequency)
            ->set('backupKeep', $keep)
            ->call('saveBackup')
            ->assertHasErrors($field);

        expect(BackupSettings::frequency())->toBe(BackupFrequency::Off);
    })->with([
        'unknown frequency' => ['hourly', 2, 'backupFrequency'],
        'keep none' => ['daily', 0, 'backupKeep'],
        'keep too many' => ['daily', 100, 'backupKeep'],
    ]);
});

describe('schedule', function () {
    it('never backs up while switched off', function () {
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));

        expect(backupScheduledNow())->toBeFalse();
    });

    it('backs up daily', function () {
        BackupSettings::store(BackupFrequency::Daily, 2);

        // The first backup comes with the next full hour.
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));
        expect(backupScheduledNow())->toBeTrue();
        backupFile('2026-12-14 03:00:04');

        $this->travelTo(Carbon::parse('2026-12-14 04:00:00'));
        expect(backupScheduledNow())->toBeFalse();
        $this->travelTo(Carbon::parse('2026-12-15 02:00:00'));
        expect(backupScheduledNow())->toBeFalse();
        // A day later, at the same hour (it does not slip by an hour each day).
        $this->travelTo(Carbon::parse('2026-12-15 03:00:00'));
        expect(backupScheduledNow())->toBeTrue();
        // Only at full hours.
        $this->travelTo(Carbon::parse('2026-12-15 03:30:00'));
        expect(backupScheduledNow())->toBeFalse();
    });

    it('backs up weekly', function () {
        BackupSettings::store(BackupFrequency::Weekly, 2);
        backupFile('2026-12-14 03:00:04');

        $this->travelTo(Carbon::parse('2026-12-15 03:00:00'));
        expect(backupScheduledNow())->toBeFalse();
        $this->travelTo(Carbon::parse('2026-12-21 02:00:00'));
        expect(backupScheduledNow())->toBeFalse();
        $this->travelTo(Carbon::parse('2026-12-21 03:00:00'));
        expect(backupScheduledNow())->toBeTrue();
    });

    it('catches up on a missed backup as soon as the computer runs again', function () {
        BackupSettings::store(BackupFrequency::Daily, 2);
        backupFile('2026-12-01 03:00:00');

        $this->travelTo(Carbon::parse('2026-12-14 18:00:00'));

        expect(backupScheduledNow())->toBeTrue();
    });

    it('runs the backup command', function () {
        expect((string) backupEvent()->command)->toContain('collection:backup');
    });
});

describe('backing up', function () {
    it('writes an export into storage/app/backups with a sortable name', function () {
        $exporter = backupFakeExporter();
        $this->travelTo(Carbon::parse('2026-12-14 03:00:04'));

        $this->artisan('collection:backup')->assertSuccessful();

        expect($exporter->calls)->toBe(1)
            ->and(backupFolder())->toBe(['patternarium-backup-2026-12-14-030004.zip'])
            ->and(TransferStatus::backup()->state())->toBe(TransferStatus::DONE);
    });

    it('keeps exactly the newest N', function (int $keep) {
        backupFakeExporter();
        BackupSettings::store(BackupFrequency::Daily, $keep);
        backupFile('2026-12-10 03:00:00');
        backupFile('2026-12-11 03:00:00');
        backupFile('2026-12-12 03:00:00');
        backupFile('2026-12-13 03:00:00');
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));

        app(Backups::class)->run();

        $expected = array_slice([
            'patternarium-backup-2026-12-14-030000.zip',
            'patternarium-backup-2026-12-13-030000.zip',
            'patternarium-backup-2026-12-12-030000.zip',
            'patternarium-backup-2026-12-11-030000.zip',
            'patternarium-backup-2026-12-10-030000.zip',
        ], 0, $keep);
        sort($expected);
        expect(backupFolder())->toBe($expected);
    })->with([1, 2, 3]);

    it('leaves the existing backups untouched when the export fails', function () {
        backupFakeExporter(fails: true);
        BackupSettings::store(BackupFrequency::Daily, 1);
        $old = [backupFile('2026-12-12 03:00:00'), backupFile('2026-12-13 03:00:00')];
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));

        expect(fn () => app(Backups::class)->run())->toThrow(RuntimeException::class);

        expect(backupFolder())->toBe($old)
            ->and(TransferStatus::backup()->get())->toMatchArray(['state' => TransferStatus::FAILED, 'reason' => 'failed']);

        // The failed backup does not count: the next hour tries again.
        $this->travelTo(Carbon::parse('2026-12-14 04:00:00'));
        expect(backupScheduledNow())->toBeTrue();
    });

    it('ignores pieces of an aborted backup and other files', function () {
        backupFakeExporter();
        BackupSettings::store(BackupFrequency::Daily, 1);
        $good = backupFile('2026-12-13 03:00:00');
        Storage::disk(Backups::DISK)->put('patternarium-backup-2026-12-13-040000.zip.Ab12Cd34.part', 'half');
        Storage::disk(Backups::DISK)->put('notes.txt', 'my own file');
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));

        expect(collect(app(Backups::class)->all())->pluck('name')->all())->toBe([$good]);

        app(Backups::class)->run();

        expect(backupFolder())->toBe(['notes.txt', 'patternarium-backup-2026-12-14-030000.zip']);
    });

    it('waits while an export or import runs', function (string $kind) {
        $exporter = backupFakeExporter();
        $kind === 'export' ? TransferStatus::export()->running(40) : TransferStatus::import()->queued();

        $this->artisan('collection:backup')->assertFailed();

        expect($exporter->calls)->toBe(0)
            ->and(backupFolder())->toBe([])
            ->and(TransferStatus::backup()->get())->toBeNull();
    })->with(['export', 'import']);

    it('keeps an export or import from starting while it runs', function () {
        Queue::fake();
        TransferStatus::backup()->running(10);
        $this->actingAs(Login::manager());

        Livewire::test(CollectionData::class)
            ->call('export')
            ->assertHasErrors('export')
            ->assertSee(__('data.busy.backup'));

        Queue::assertNotPushed(ExportCollection::class);
        Queue::assertNotPushed(ImportCollection::class);
        expect(TransferStatus::export()->get())->toBeNull();
    });

    it('runs again once a dead backup counts as aborted', function () {
        backupFakeExporter();
        $this->travelTo(Carbon::parse('2026-12-14 03:00:00'));
        TransferStatus::backup()->running(30);

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        expect(app(Backups::class)->run())->toBe('patternarium-backup-2026-12-14-100000.zip');
    });
});

describe('settings → data page', function () {
    it('lists the backups with date, size and download, and warns about the same disk', function () {
        $this->actingAs(Login::manager());
        $name = backupFile('2026-12-13 03:00:00');

        $this->get(route('settings.data'))
            ->assertOk()
            ->assertSee(__('data.backup.title'))
            ->assertSee(__('data.backup.disk_warning'))
            ->assertSee(route('settings.data.backups.download', $name))
            ->assertSee(Carbon::parse('2026-12-13 03:00:00')->isoFormat('LLL'))
            ->assertSee(Number::fileSize(strlen('PK old backup'), 1));
    });

    it('says when there is no backup yet and when the last one failed', function () {
        $this->actingAs(Login::manager());
        TransferStatus::backup()->failed('failed');

        $this->get(route('settings.data'))
            ->assertSee(__('data.backup.none'))
            ->assertSee('data-backup-failed', false);
    });

    it('downloads a backup through the controller', function () {
        $this->actingAs(Login::manager());
        $name = backupFile('2026-12-13 03:00:00');

        $response = $this->get(route('settings.data.backups.download', $name))->assertOk();

        expect($response->headers->get('content-disposition'))->toContain($name)
            ->and(file_get_contents($response->getFile()->getPathname()))->toBe('PK old backup');
    });

    it('downloads nothing but backups', function (string $file) {
        $this->actingAs(Login::manager());
        Storage::disk(Backups::DISK)->put('notes.txt', 'my own file');

        $this->get(route('settings.data.backups.download', $file))->assertNotFound();
    })->with([
        'missing' => 'patternarium-backup-2026-12-13-030000.zip',
        'other file' => 'notes.txt',
        'piece' => 'patternarium-backup-2026-12-13-030000.zip.Ab12Cd34.part',
        'path' => '../.env',
    ]);
});

describe('access with the login on', function () {
    beforeEach(function () {
        $this->manager = Login::manager();
        Login::enable($this->manager, 'Anni', 'geheim123');
        $this->manager->refresh();
        $this->other = User::factory()->create(['name' => 'Kim', 'password' => 'passwort1']);
        $this->backup = backupFile('2026-12-13 03:00:00');
    });

    it('is open to the managing person', function () {
        $this->actingAs($this->manager);

        $this->get(route('settings.data'))->assertOk()->assertSee(__('data.backup.title'));
        $this->get(route('settings.data.backups.download', $this->backup))->assertOk();
    });

    it('is closed to other people', function () {
        $this->actingAs($this->other);

        $this->get(route('settings.data.backups.download', $this->backup))->assertForbidden();
    });

    it('lets no one else change the settings', function () {
        $this->actingAs($this->manager);
        $component = Livewire::test(CollectionData::class);

        $this->actingAs($this->other);
        $component->set('backupFrequency', 'daily')->call('saveBackup')->assertForbidden();

        expect(BackupSettings::frequency())->toBe(BackupFrequency::Off);
    });

    it('is closed to visitors who are not signed in', function () {
        $this->get(route('settings.data.backups.download', $this->backup))->assertRedirect(route('login'));
    });
});
