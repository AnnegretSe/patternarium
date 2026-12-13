# 01: Datenexport und -import

**What to build:** Die ganze Sammlung lässt sich als eine ZIP-Datei exportieren und in eine leere Installation importieren, z. B. vom Testsystem in die echte Docker-Installation oder als Backup (SPEC: „Daten exportieren, importieren und sichern“).

**Blocked by:** –

**Status:** done

- [x] Export als ZIP: SQLite-Datenbank (konsistente Kopie, z. B. `VACUUM INTO`), `storage/app/patterns/**`, Info-Datei (`manifest.json`: App-Version, Migrationsstand, Datum, Anzahl Muster). Läuft als Queue-Job; die ZIP landet in einem nicht öffentlichen Ordner und wird nur über einen Controller ausgeliefert
- [x] Import nur in eine leere Installation (keine Muster, keine eigenen Kategorien/Tags/Hersteller); prüft die Info-Datei, spielt Datenbank und Dateien ein, führt danach die Migrationen aus (älterer Export → neuere Version). Läuft als Queue-Job; bei Fehler bleibt die Installation leer und unverändert
- [x] Einstellungen → Bereich „Daten“: „Exportieren“ (Fortschritt, danach Download-Link), „Importieren“ nur sichtbar, wenn die Installation leer ist (stückweiser Upload wie beim Muster-Upload, Rückfrage)
- [x] Kommandos `php artisan collection:export {path?}` und `php artisan collection:import {path}` (ohne Browser, für große Sammlungen und Docker-Volumes)
- [x] Bei aktivem Login nur für die verwaltende Person (Einstellungsbereich und Routen)
- [x] Alte Export-ZIPs aufräumen (z. B. nach dem Download bzw. nach 24 h)
- [x] Bezeichnungen in lang/de und lang/en
- [x] README „Deine Daten“: Umzug per Export/Import beschreiben (manueller Weg bleibt als Alternative)
- [x] Tests mit Dummy-PDFs: Export → Import in leere DB ergibt dieselben Muster, Dateien, Kategorien, Tags, Hersteller, Kommentare, Personen, Status; Import in nicht leere Installation wird abgelehnt; Zugriff nur für die verwaltende Person

## Comments

**2026-12-08:** Wish of the user while working on ticket 28 (release 1): "eine Möglichkeit für einen schönen Datenexport/-import, damit ich z. B. meine jetzt beim Testen gepflegten Daten in der echten selbst gehosteten Variante nutzen kann." Planned for release 3.

**2026-12-12:** Planned with the user: purpose is moving and backup (always the whole collection, import only into an empty installation; merging is out of scope). Settings section "Daten" plus artisan commands. Automatic backup is ticket 05.

**2026-12-12:** Implemented. Decisions made while building:
- **Service classes** in `app/Collection/`: `CollectionExporter::exportTo($path, ?$progress)` returns the manifest (ticket 05 can call it with a path in `storage/app/backups`), `CollectionImporter::import($zip, ?$progress)` throws `CollectionImportFailed` with a reason key (`lang/*/data.php`). Jobs `ExportCollection` / `ImportCollection` and the commands `collection:export {path?}` / `collection:import {path} {--force}` only wrap them.
- **ZIP layout:** `manifest.json` (format, format_version, app_version from `config('app.version')`, list of migrations, exported_at, pattern and file counts), `database.sqlite`, `files/patterns/**`, `files/inbox/**`. The inbox is included because its rows are in the database. PDFs and images are stored uncompressed (they hardly shrink), the database deflated.
- **Safe import:** every ZIP entry must fit that layout (no `..`, `.`, empty segments, absolute paths, backslashes, colons, control characters, symlinks or encrypted entries; anything else is refused before anything is written). The manifest must name this format and only migrations this app knows (else "newer version"). The database is unpacked into a work folder, checked (`PRAGMA integrity_check`, required tables, known migrations) and migrated **as a copy** on a temporary connection. Only then are the files unpacked (leftover files in the file folders are set aside first) and the database file swapped by rename next to the live one (WAL is checkpointed first). Any failure puts files and database back; the tests check rows, files and that no `.before-import` / `.importing` files remain.
- **"Empty"** = no patterns, no inbox files, no manufacturers, no categories or tags without a fixed key. People do not count (the export brings its own).
- **Sessions and queue:** sessions, cache, jobs, failed jobs, batches and password reset tokens are emptied in the export and again on import; all `remember_token`s are cleared. So after an import nobody stays signed in: with the imported login on, everyone signs in again with the imported people. The import job itself sits in the old jobs table; after the swap the worker's delete hits the new, empty table, which is harmless. Export and import status live in JSON files (`storage/app/private/collection/`), not in the database, so the page learns the result across the swap. While an import runs the page polls a plain JSON route (no Livewire, whose session/CSRF disappear with the swap) and reloads when it ends or when the request is no longer authorised (→ sign-in page). With a sync queue the Livewire action ends the session itself.
- **Settings:** a "Data" section on the settings page links to its own page `/settings/data` (like People), visible only to the managing person; page, download, status route, Livewire actions and the `purpose=collection` chunked upload all check `CurrentUser::isManager()` (new helper: login off, or the managing person).
- **Upload size:** the chunked upload accepts `purpose=collection` with its own limit `patterns.max_collection_kb` (default 100 GB, env `PATTERNS_MAX_COLLECTION_KB`); larger collections use the command.
- **Cleanup:** exports made in the browser live in `storage/app/private/exports/`; a finished export removes the older ones, and anything older than 24 h is removed when the Data page is opened. Not deleted right after the download, so an interrupted download can be repeated.
- **Jobs:** `tries = 1`, `timeout = 6 h` (the worker's 300 s is for tile images). A status that has not changed for 6 h counts as failed ("is the worker running?"). Tile images still pending in the export are queued again after the import.

Open points: with the database queue driver and `retry_after = 90`, a second queue worker could pick up a long export/import again; the Docker setup runs only one worker, so this is not an issue today. Ticket 05 (scheduler, backups) may want to reuse `ExportFiles`-style cleanup for `storage/app/backups`.
