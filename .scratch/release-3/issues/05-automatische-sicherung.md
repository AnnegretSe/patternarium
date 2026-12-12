# 05: Automatische Sicherung

**What to build:** Die App legt auf Wunsch regelmäßig selbst einen Export an und hebt die letzten N auf (SPEC: „Daten exportieren, importieren und sichern“).

**Blocked by:** 01 (Datenexport und -import)

**Status:** done

- [x] Einstellungen → „Daten“: „Automatisch sichern: aus · täglich · wöchentlich“ (Standard aus) und „Aufheben: letzte N“ (Standard 2); nur für die verwaltende Person
- [x] Laravel Scheduler startet den Export aus Ticket 01 nach `storage/app/backups`; ältere Sicherungen über N werden gelöscht
- [x] Liste der vorhandenen Sicherungen mit Datum, Größe und Download
- [x] Hinweis in der Oberfläche: eine Sicherung auf derselben Platte schützt nicht vor einem Plattendefekt; Ordner zusätzlich woanders hin kopieren
- [x] Docker Compose: Scheduler im Container (`schedule:work` o. Ä.), optional eigenes Volume für `storage/app/backups`; README ergänzen
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (Zeitplan aus/täglich/wöchentlich, Aufräumen der ältesten, Zugriff nur verwaltende Person)

## Comments

**2026-12-12:** Split from ticket 01 while planning with the user: optional, off by default, weekly and 2 kept as suggested defaults.

**2026-12-12:** Implemented. Decisions made while building:
- **Settings** in `app_settings` (`backup_frequency` = off/daily/weekly, `backup_keep` = 1–99), read and written by `App\Collection\BackupSettings`; enum `App\Enums\BackupFrequency`. Form with a save button on the Data page; page, Livewire action and download check `CurrentUser::isManager()`.
- **Schedule:** `routes/console.php` registers `collection:backup` **hourly** with a `when()` filter `Backups::isDue()`: due when switched on and the newest complete backup is at least the interval old (minus one hour, so a daily backup keeps its hour instead of slipping by one every day). No fixed time of day: a PC that is off at night catches up as soon as it runs, and a failed backup is retried the next hour.
- **Backups** (`App\Collection\Backups`, disk `backups` = `storage/app/backups`): calls `CollectionExporter::exportTo()` (no duplicated export logic); name `patternarium-backup-YYYY-MM-DD-HHMMSS.zip` (start time, app time zone). Only files with exactly that name count; the exporter puts the ZIP in place only when it is complete, so a failed or half-written backup never counts. Pruning to N runs only after success. Leftover `*.part` pieces of a killed backup are removed before the next one; other files in the folder are left alone.
- **No overlap:** a third status file `TransferStatus::backup()` (`storage/app/private/collection/backup.json`) and `TransferStatus::busy()`. A backup is skipped while an export or import is queued or running (the command says so and exits non-zero; the scheduler tries again within the hour); Export and Import refuse with a message while a backup runs. A backup that stops reporting for 6 h counts as failed (same rule as ticket 01), so a killed scheduler does not block forever.
- **Runs in the scheduler process**, not as a queue job (avoids the queue's `retry_after` with long jobs). `php artisan collection:backup` backs up right away (also when the setting is off).
- **Data page:** settings, the same-disk warning, a scheduler hint, running/failed state of the last backup, list with date, size and download (`CollectionDataController::downloadBackup`, route `settings.data.backups.download`).
- **Docker:** entrypoint command `scheduler` (`php artisan schedule:work`) as an extra service in `compose.yaml`; the entrypoint creates `storage/app/backups`. By default the backups lie in the `patterns` volume; a commented bind mount for `storage/app/backups` (another disk) in the services `app` and `scheduler`. README (EN and DE) and the CLAUDE.md commands updated.
- `CollectionExporter` is no longer `final`, so tests can put a stand-in in its place.

Open points: times (file names and list) are in the app time zone, which is UTC. During a backup N+1 backups exist briefly, and there is no free-space check beforehand. Not tried in a real Docker run (compose and entrypoint are covered by the guard tests only).
