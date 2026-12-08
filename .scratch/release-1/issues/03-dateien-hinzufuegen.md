# 03: Dateien zu einem Muster hinzufügen

**What to build:** Beim Anlegen eines Musters ziehe ich Dateien in die Maske oder wähle sie über „Durchsuchen…“. Für jede Datei schlägt die App Inhalt, Format und Ebenen aus dem Dateinamen vor; ich kann das ändern. Nach dem Speichern kann ich jede Datei herunterladen.

**Blocked by:** 01 (Gerüst: Muster anlegen und als Kachel sehen)

**Status:** done

- [x] Pattern files mit content_type (instructions | pattern_sheet | combined | chart), paper_format (a4 | a0 | us_letter | projector), has_layers, size_bytes, checksum_sha256, guessed
- [x] Dateinamen-Regeln aus docs/SPEC.md als konfigurierbare Schlüsselwörter (config/import.php); Treffer als ganzes Wort oder getrennt durch _ - .; ohne Treffer: einzige PDF → combined/A4/guessed, mehrere → pattern_sheet/A4/guessed; Strick-/Häkel-Schlüsselwörter für chart
- [x] Bei Stricken/Häkeln sind Format und Ebenen ausgeblendet und gelten als A4 ohne Ebenen; chart nur dort wählbar
- [x] Dateien liegen unter storage/app/patterns/{pattern_id}/files/, nie öffentlich; Download nur über einen Controller
- [x] Upload nicht auf PDF beschränkt (Speicher und Validierung offen für weitere Formate)
- [x] Dummy-PDF-Generator für Tests (erzeugt PDFs mit wählbarem Titel/Seitenzahl); keine echten Muster im Repo
- [x] Unit-Tests für die Dateinamen-Regeln (Tabelle aus der Spezifikation), Feature-Tests für Upload und Download

## Comments

**2026-12-07 (implementation):**
- Filename rules revised with the user after looking at real example patterns (kept locally in examples/, git-ignored): umlaut normalisation, "schnittmuster"/"pattern" no longer keywords, rule order for content (see SPEC "Dateinamen-Regeln"). PDF-based detection of format and layers split off as ticket 24.
- Knitting/crochet without keywords → instructions (guessed); added to the spec.
- Suggestions are recomputed for the whole file set whenever files are added/removed or the library changes; rows the user changed are kept (and no longer "guessed"), except a chart that the new library does not offer.
- Files are stored on the private disk "patterns" (storage/app/patterns/{id}/files/), keeping the readable original name; duplicates get " (2)". Download via PatternFileDownloadController.
- A minimal pattern page (patterns.show) lists files with download links; tiles link to it. Ticket 04 extends it.
- Upload limit 256 MB per file (config/patterns.php); dev server needs docker/php/uploads.ini (composer run dev sets PHP_INI_SCAN_DIR). Chunked uploads: ticket 15.
