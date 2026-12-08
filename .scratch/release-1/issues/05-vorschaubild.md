# 05: Vorschaubild aus der PDF (Foto aus der Anleitung oder erste Seite)

**What to build:** Nach dem Speichern eines Musters mit PDF erscheint auf der Kachel kurz darauf ein Bild aus der maßgeblichen PDF (Anleitung bevorzugt, sonst Kombi-PDF, sonst erste PDF): das Foto des fertigen Stücks, wenn die ersten Seiten eines enthalten, sonst ein Bild der ersten Seite. Funktioniert unabhängig von der Sprache der Anleitung.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen)

**Status:** done

- [x] Job in der Laravel Queue (database driver) rendert mit Imagick + Ghostscript
- [x] Größtes eingebettetes Bild der Seiten 1–2 als Foto; zu kleine (Logos, Symbole) und sehr schmale Bilder (Banner) zählen nicht; ohne passendes Foto die gerenderte erste Seite
- [x] Ablage als storage/app/patterns/{pattern_id}/thumbnail.jpg, Auslieferung über Controller
- [x] Neu erzeugt, wenn sich die maßgebliche Datei ändert oder gelöscht wird
- [x] Kachel zeigt Vorschaubild, sonst Platzhalter; Ladezustand als Zahnrad
- [x] Test mit Dummy-PDF prüft, dass ein Bild entsteht und die Auswahlreihenfolge stimmt (Dummy-PDF kann ein Foto einbetten)
- [x] Kaputte PDF: kein Endlos-Zahnrad, sondern Platzhalter

## Comments

**2026-12-07 (implementation):**
- Extended with the user's idea: the product photo from the instructions is preferred over the rendered first page. Tried on real examples: nadelwerk GRETA and Stichwerk Wilma give the garment photo; Fadenmaß 100200 (vector only) falls back to the rendered page.
- Photo = largest embedded image on pages 1–2 (pdfparser, also inside form XObjects), short side ≥ 400 px, aspect ≤ 3:1. Decodes JPEG, JPEG 2000 and plain 8-bit Flate images (gray/RGB/CMYK/ICCBased); other encodings are skipped.
- First page is rendered with Ghostscript directly (resolution from the page size, so huge projector pages stay fast). Not via a Ghostscript-rewritten PDF: pdfparser could not read that output.
- Thumbnail stored as thumbnail.jpg (not .png as the spec said before; spec updated): ~30–80 KB instead of several hundred.
- Status on the pattern: thumbnail_status (null | pending | ready | failed), thumbnail_updated_at for cache busting. Library polls every 3 s while a thumbnail is pending; failed shows the placeholder.
- `php artisan patterns:thumbnails` queues all patterns again. A queue worker must run (composer run dev, or php artisan queue:work).
- Regeneration on file changes/deletion: ThumbnailGenerator::queue() is ready; ticket 08 calls it.
