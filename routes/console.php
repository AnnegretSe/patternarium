<?php

use App\Collection\Backups;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Release 3, ticket 05: automatic backup (Settings → Data). Checked every hour rather
// than at a fixed time, so a computer that is off at night still gets its backup; the
// backup runs once the newest one is a day or a week old.
Schedule::command('collection:backup')
    ->hourly()
    ->when(fn () => app(Backups::class)->isDue())
    ->description('Automatic backup of the collection');
