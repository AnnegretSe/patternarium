# 06: Bilder und Cover

**What to build:** Ich lade Bilder zu einem Muster hoch (Drag & Drop oder Durchsuchen), sehe sie als Galerie auf der Detailseite und lege eines als Cover fest. Die Kachel zeigt Cover vor Vorschaubild vor Platzhalter.

**Blocked by:** 04 (Detailseite mit PDF-Vorschau)

**Status:** done

- [x] Mehrere Bilder pro Muster unter storage/app/patterns/{pattern_id}/images/
- [x] Cover auswählbar und wechselbar; beim Löschen des Covers fällt die Kachel auf das Vorschaubild zurück
- [x] Kachelbild-Reihenfolge Cover > Vorschaubild > Platzhalter
- [x] Tests für Upload, Cover-Wahl und Kachelbild

## Comments

**2026-12-07 (implementation):**
- Images can be added in the create form (image extensions are separated from pattern files automatically, cover selectable per radio button) and in the gallery on the pattern page (edit form comes with ticket 08).
- Automatic cover when a pattern has none: name containing cover/titel/title (English added; config/import.php), else the first image. Deleting the cover leaves none, so the tile falls back to the thumbnail.
- Only JPG, PNG, WebP; checked by extension, MIME type and actual content (getimagesize).
- Previews "tile" (800 px) and "large" (2000 px) are created on first request, upright via EXIF orientation, cached under images/previews/; "original" downloads the file.
- Pattern page shows the cover (or the thumbnail) large; gallery with enlarge overlay, "Als Cover", delete with confirmation.
