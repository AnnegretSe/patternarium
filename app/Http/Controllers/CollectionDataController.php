<?php

namespace App\Http\Controllers;

use App\Collection\Backups;
use App\Collection\ExportFiles;
use App\Collection\TransferStatus;
use App\Support\CurrentUser;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Settings → Data (SPEC: Daten exportieren, importieren und sichern). Only for the
 * managing person while the login is on.
 */
class CollectionDataController extends Controller
{
    /** The finished export; it never lies in the public folder. */
    public function download(string $file, ExportFiles $exports): BinaryFileResponse
    {
        abort_unless(CurrentUser::isManager(), 403);

        $path = $exports->path($file);
        abort_if($path === null, 404);

        return response()->download($path, $file, ['Content-Type' => 'application/zip']);
    }

    /** Ticket 05: one of the automatic backups in storage/app/backups/. */
    public function downloadBackup(string $file, Backups $backups): BinaryFileResponse
    {
        abort_unless(CurrentUser::isManager(), 403);

        $path = $backups->path($file);
        abort_if($path === null, 404);

        return response()->download($path, $file, ['Content-Type' => 'application/zip']);
    }

    /**
     * Polled by the page while an import runs. A plain GET without Livewire on purpose: the
     * import replaces the database and with it the session, so the page only needs to
     * know when to reload (a 401 after the swap means: sign in with the imported people).
     */
    public function importStatus(): JsonResponse
    {
        abort_unless(CurrentUser::isManager(), 403);

        $status = TransferStatus::import()->get();

        return response()->json(['state' => $status['state'] ?? null, 'percent' => $status['percent'] ?? 0]);
    }
}
