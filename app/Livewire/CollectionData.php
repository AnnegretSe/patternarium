<?php

namespace App\Livewire;

use App\Collection\Backups;
use App\Collection\BackupSettings;
use App\Collection\CollectionState;
use App\Collection\ExportFiles;
use App\Collection\TransferStatus;
use App\Enums\BackupFrequency;
use App\Jobs\ExportCollection;
use App\Jobs\ImportCollection;
use App\Support\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Settings → Data (SPEC: Daten exportieren, importieren und sichern): export the whole
 * collection as one ZIP, or import one into an empty installation. Both run as queue
 * jobs; with the login on only the managing person gets here. Ticket 05 adds the
 * automatic backup: its settings and the list of backups.
 */
class CollectionData extends Component
{
    use WithFileUploads;

    /** An uploaded export waiting for the question "import?". */
    public ?TemporaryUploadedFile $archive = null;

    /** Ticket 05: automatic backup (off, daily, weekly) and how many to keep. */
    public string $backupFrequency = 'off';

    public int $backupKeep = BackupSettings::DEFAULT_KEEP;

    public bool $backupSaved = false;

    /** Results older than this are no longer shown. */
    private const SHOW_RESULT_HOURS = 24;

    public function mount(ExportFiles $exports): void
    {
        $this->authorizeManaging();

        $exports->cleanup();

        $this->backupFrequency = BackupSettings::frequency()->value;
        $this->backupKeep = BackupSettings::keep();
    }

    public function saveBackup(): void
    {
        $this->authorizeManaging();

        $this->validate([
            'backupFrequency' => ['required', Rule::enum(BackupFrequency::class)],
            'backupKeep' => ['required', 'integer', 'min:1', 'max:'.BackupSettings::MAX_KEEP],
        ]);

        BackupSettings::store(BackupFrequency::from($this->backupFrequency), $this->backupKeep);
        $this->backupSaved = true;
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'backup')) {
            $this->backupSaved = false;
        }
    }

    /** Export, import and backup never run at the same time. */
    private function refuseWhileBusy(string $field, string $kind): bool
    {
        $busy = TransferStatus::busy($kind);
        if ($busy !== null) {
            $this->addError($field, __('data.busy.'.$busy));

            return true;
        }

        return false;
    }

    public function export(): void
    {
        $this->authorizeManaging();

        $status = TransferStatus::export();
        if ($status->isBusy() || $this->refuseWhileBusy('export', 'export')) {
            return;
        }

        $status->queued();
        ExportCollection::dispatch();
    }

    public function updatedArchive(): void
    {
        $this->authorizeManaging();

        $this->validateArchive();
    }

    public function cancelImport(): void
    {
        $this->archive?->delete();
        $this->reset('archive');
    }

    public function import(): void
    {
        $this->authorizeManaging();
        $this->validateArchive();

        $status = TransferStatus::import();
        if ($status->isBusy() || $this->refuseWhileBusy('archive', 'import')) {
            return;
        }
        if (! CollectionState::isEmpty()) {
            $this->cancelImport();
            $this->addError('archive', __('data.import.errors.not_empty'));

            return;
        }

        $upload = 'collection/upload-'.Str::uuid().'.zip';
        Storage::disk('local')->makeDirectory('collection');
        rename($this->archive->getRealPath(), Storage::disk('local')->path($upload));
        $this->reset('archive');

        $status->queued();
        ImportCollection::dispatch($upload);

        // Without a queue worker (sync queue) the import is already done: this session
        // belongs to the replaced database, so it ends here. With the login on, everyone
        // signs in again as one of the imported people.
        if ($status->state() === TransferStatus::DONE) {
            Auth::guard()->logoutCurrentDevice();
            session()->invalidate();
            $this->redirectRoute('settings.data');
        }
    }

    private function validateArchive(): void
    {
        $this->validate(
            ['archive' => ['required', 'file', 'extensions:zip']],
            ['archive.extensions' => __('data.import.not_zip')],
        );
    }

    private function authorizeManaging(): void
    {
        abort_unless(CurrentUser::isManager(), 403);
    }

    /** @return array<string, mixed>|null the status, unless it is an old result */
    private static function recent(TransferStatus $status): ?array
    {
        $current = $status->get();
        if ($current === null) {
            return null;
        }
        $finished = in_array($current['state'], [TransferStatus::DONE, TransferStatus::FAILED], true);
        if ($finished && $current['updated_at'] < now()->subHours(self::SHOW_RESULT_HOURS)->getTimestamp()) {
            return null;
        }

        return $current;
    }

    public function render(ExportFiles $exports, Backups $backups): View
    {
        $export = self::recent(TransferStatus::export());
        $exportPath = ($export['state'] ?? null) === TransferStatus::DONE ? $exports->path((string) ($export['file'] ?? '')) : null;

        return view('livewire.collection-data', [
            'export' => $export,
            'exportFile' => $exportPath === null ? null : [
                'name' => basename($exportPath),
                'size' => (int) filesize($exportPath),
                'until' => now()->setTimestamp((int) filemtime($exportPath))->addHours(ExportFiles::KEEP_HOURS),
            ],
            'import' => self::recent(TransferStatus::import()),
            'empty' => CollectionState::isEmpty(),
            'backup' => self::recent(TransferStatus::backup()),
            'backups' => $backups->all(),
            'frequencies' => BackupFrequency::cases(),
        ])->title(__('data.title'));
    }
}
