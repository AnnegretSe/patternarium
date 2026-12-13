# 03: Bibliothek „Plotten“

**What to build:** Eine vierte Bibliothek `plotting` für Cricut-Plotterdateien. Ein gekauftes Paket ist ein Muster mit vielen Motiven (SVG/PNG) und optional einer Anleitung (PDF). Anlegen, hochladen, importieren, suchen und filtern wie in den anderen Bibliotheken (SPEC: Datenmodell, „Release 3: Plotten“).

**Blocked by:** –

**Status:** done

- [x] `craft` um `plotting` erweitern: Umschalter, Icon Schneidmesser, Sprachdateien DE + EN
- [x] Vordefinierte Kategorien Plotten (Anlässe, Motive mit Unterkategorien laut SPEC) und vordefinierte Material-Tags (Flex & Flock, Vinyl & Aufkleber, Papier & Karten, Holz) im Seeder, mit festen Keys
- [x] `content_type` um `motif` erweitern; in Plotten nur Motiv und Anleitung wählbar; Papierformat und Ebenen ausgeblendet
- [x] Dateiformat aus der Endung (SVG, PNG, PDF) als Badge, kein neues Feld
- [x] Motive gruppieren: gleicher Dateiname, andere Endung = ein Motiv mit mehreren Formaten (Anzeige in der Dateiliste, bis Ticket 04 das Raster bringt)
- [x] Upload, Eingang und Ordner-Import nehmen SVG und PNG an (`config/import.php`, `supported_extensions`); Bild-Schlüsselwörter (mockup, preview, vorschau, cover, beispiel …) in `config/import.php`: PNG mit Schlüsselwort → Bild, sonst Motiv; JPG immer Bild; in der Vorschau umstellbar; mehrere Bilder pro Muster
- [x] Dateinamen-Regeln für Plotten (Inhalt Motiv/Anleitung) in `config/import.php`
- [x] Volltextsuche durchsucht in Plotten zusätzlich die Dateinamen der Motive
- [x] Filter „hat SVG“ / „hat PNG“ in der Bibliothek Plotten
- [x] Steckbrief Plotten: Maße (`sizes`, Bezeichnung „Maße“), Zubehör, neu Nutzung / Lizenz (`usage_license`, Migration; auch beim Nähen)
- [x] Hinweis-Regeln prüfen (z. B. „keine Datei“ gilt; PDF-spezifische Regeln nicht für Motive)
- [x] SVG wird nur als Download bzw. mit `Content-Security-Policy: sandbox` / `Content-Disposition` ausgeliefert, sodass keine Skripte laufen
- [x] SPEC (DE + EN) bei Abweichungen nachziehen; Tests nur mit erzeugten Dummy-Dateien (SVG/PNG im Test erzeugen)

## Comments

**2026-12-08:** Wish of the user: plotting and embroidery as separate issues; plotter files look different from sewing patterns, mostly images rather than PDFs. Embroidery moves to a release of its own (release 4).

**2026-12-12:** Planned with the user: Cricut, so SVG and PNG only (plus PDF instructions); bundle = one pattern; motif grouping by filename; occasions and motifs as categories, material as tags; usage licence field also for sewing.

**2026-12-12:** Done. `Craft::Plotting` with cutting-blade icon, `ContentType::Motif` (plotting offers motif + instructions only), `usage_license` migration, plotting category tree and material tags (keys `htv`, `vinyl`, `paper`, `wood`) via a new migration. `supported_extensions` is now per library (SVG/PNG only in plotting, so sewing still skips SVG); `motif_extensions` and `keywords.image` in config/import.php. PNG ⇄ image switch in the import preview and in the create/edit form; download of every file with `Content-Security-Policy: sandbox` + nosniff. Search over motif filenames, filter `filetype=svg|png`. Motifs grouped by base name in the file list. Own decisions: a PDF without keyword in plotting is guessed as instructions (hint `guessed_file_properties`); a custom tag named like a material tag is adopted instead of duplicated; the motif search ignores instructions files. Left for ticket 04: SVG/PNG thumbnails (tile fallback cover → mockup → first motif; today cover → PDF thumbnail → placeholder) and the motif grid. Tests: tests/Feature/PlottingTest.php, 780 tests green.
