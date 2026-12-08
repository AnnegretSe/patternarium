# 20: Ordner importieren (Grundlauf)

**What to build:** Über „+ → Ordner importieren“ wähle ich die Zielbibliothek und lade einen Ordner hoch (Drag & Drop oder Auswahl). Die App zeigt eine Vorschau-Tabelle, was daraus wird: Kategorien, Muster, Dateien, übersprungene Einträge und Dubletten. „Übernehmen“ legt alles an, „Abbrechen“ verwirft es.

**Blocked by:** 05 (Vorschaubild der ersten PDF-Seite), 06 (Bilder und Cover), 09 (Kategorien zuordnen und durchblättern), 15 (Große Dateien hochladen)

**Status:** done

- [x] Upload mit relativen Pfaden ins Staging (storage/app/staging/{upload_id}/)
- [x] Entscheidungsbaum aus docs/SPEC.md; Wurzelordner wird keine Kategorie; Ordner Nähen/Stricken/Häkeln direkt unter der Wurzel bestimmen die Bibliothek
- [x] Bestehende Kategorien mit gleichem Pfad werden wiederverwendet, inkl. Synonymen aus config/import.php (Damen → Frauen, Herren → Männer)
- [x] Dateinamen-Regeln setzen Eigenschaften; Bilder werden Bilder, cover/titel bevorzugt Cover
- [x] Dubletten markiert und übersprungen, nicht unterstützte Dateien als „übersprungen“ gelistet
- [x] Vorschau-Tabelle als Baum (nur lesend)
- [x] Übernehmen in einer Transaktion, danach Vorschaubilder per Queue; Staging wird gelöscht
- [x] Tests mit Dummy-Ordnerstrukturen für jeden Zweig des Entscheidungsbaums

## Comments

**2026-12-07:** From ticket 15: upload through <x-drop-zone> (chunked, tape measure, cancel). For a folder upload, the chunk endpoints can be reused directly (one upload per file).

**2026-12-07 (from 18):** After creating patterns, call app(App\Hints\HintChecker::class)->refresh($pattern) (SPEC: hints recomputed after the import); the import preview should mark findings with the same rules.

**2026-12-07 (implementation):**
- /import (App\Livewire\ImportFolder), plus menu entry. Browser: folderUpload in resources/js/chunked-upload.js (webkitdirectory input; drop via webkitGetAsEntry with readEntries loop), $wire.startStaging() → staging id, each file through the chunk endpoints with completeWith {staging, path}, then $wire.stagingComplete().
- App\Import\ImportStaging: disk 'staging' (storage/app/staging/{id}/files/…), path cleaning (no '..', absolute, empty segments), stale areas removed after 24 h. ChunkedUploads::completeIntoStaging; the complete endpoint takes optional staging + path.
- App\Import\ImportPlanner → plain-array plan {roots, inbox}; node kinds root/category/pattern/skipped. Decisions:
  - every top-level folder of the upload is a root (no category); top-level files → inbox (SPEC "einzelne lose Dateien");
  - a root that is a pattern folder by the rules becomes that pattern (dropping a single pattern folder works);
  - library folders (crafts.* in de/en) directly under a root become roots of that library;
  - keyword check only counts files that are taken over ("plotter.svg" alone makes no pattern);
  - PDFs directly in a root become patterns without category;
  - config/import.php: supported_extensions ['pdf'], ignored_files, category_synonyms (damen → frauen, herren → männer); hidden files and __MACOSX left out;
  - sort: Collator('de') with numeric collation;
  - duplicates: against PatternFile checksums and earlier files of the same import; a pattern folder whose files are all duplicates is skipped as a whole.
- App\Import\Importer: one DB transaction; on failure the copied pattern folders are deleted. Categories with nothing to import below them are not created; new category names go into the current locale's column. Afterwards thumbnails queued, HintChecker refresh, inbox files stored, staging deleted.
- App\Import\ImportPreview: rows + totals for the read-only table.
- For ticket 21: the plan is #[Locked] in ImportFolder; editing needs overrides (per path) re-applied after re-planning, or unlocking with validation. ImportPlanner::folder()/root() decide via decide(); a forced decision per path would plug in there.
