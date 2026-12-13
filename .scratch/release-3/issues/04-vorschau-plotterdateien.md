# 04: Vorschaubilder und Motiv-Raster für Plotterdateien

**What to build:** Motive (SVG, PNG) bekommen Vorschaubilder; das Kachelbild nutzt Cover > Mockup > erstes Motiv; die Detailseite zeigt die Motive als Raster zum Vergrößern (SPEC: Datenmodell, „Release 3: Plotten“).

**Blocked by:** 03 (Bibliothek „Plotten“)

**Status:** done

- [x] Vorschaubilder aus SVG und PNG per Queue (Imagick); SVG sicher rendern: externe Verweise (`href`/`xlink:href` auf http(s), `file:`), Skripte und `foreignObject` vorher entfernen, nichts nachladen
- [x] Kachelbild: Cover > Bild mit Mockup-Schlüsselwort > Vorschau des ersten Motivs > Platzhalter
- [x] Detailseite Plotten: Motive als Raster mit Vorschaubildern über der Dateiliste, auf hellem Schachbrett-Grund (auch im Dunkelmodus); Klick vergrößert wie die Bildergalerie, dort SVG und PNG einzeln herunterladen
- [x] Bestehendes `patterns:thumbnails` berücksichtigt Motive
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests mit erzeugten Dummy-Dateien (inkl. SVG mit externem Verweis und Skript: nichts wird geladen oder ausgeführt)

## Comments

**2026-12-08:** Split from the plotting library so that the library can ship before every format has a preview.

**2026-12-12:** Planned with the user: tile image cover > mockup > first motif; motif grid with checkerboard; only SVG and PNG need previews (Cricut).

**2026-12-12:** Done. `SvgSanitizer` renders only a cleaned copy of an SVG (no DOCTYPE/entities, processing instructions, script, foreignObject, animations, event handlers; links only as `#fragment` or a byte-checked `data:` PNG/JPEG/GIF/WebP; CSS `url()` only as fragment, no `@import`); `MotifRenderer` checks the PNG signature; the Docker image additionally blocks URL/HTTP(S)/FTP/MSL/TEXT/EPHEMERAL in the ImageMagick policy (the local policy already blocks URL/HTTP/HTTPS; the renderer here is ImageMagick's internal MSVG). The thumbnail job also renders per-motif previews (grid 400 px, large 1600 px, PNG with transparency) to `storage/app/patterns/{id}/motifs/{file_id}-{size}.png`, served by `pattern-files.motif` (nosniff, sandbox). Tile in plotting: cover > first image with an image keyword > first motif > PDF thumbnail > placeholder; other libraries unchanged. Detail page: motif grid above the file list on a light checkerboard (`.motif-checker`, surface/brass mixed with white), click enlarges in the existing lightbox with one download per format. Own decisions: a motif's preview comes from its PNG if there is one, else from the SVG; plotting without motifs keeps the PDF thumbnail as fallback; existing previews are only re-rendered by `patterns:thumbnails` (fresh) or when missing; an edit re-queues when a motif has no preview yet; a motif that cannot be rendered shows "No preview" and does not stop the others, but a broken first motif marks the tile as failed; PDFs with content motif get no motif preview; the motif rows stay in the file list below the grid. Tests: tests/Feature/PlottingPreviewTest.php (incl. an SVG pointing at a local red PNG, `file://`, `http://` to a listening socket, and a script: blue result, no connection, nothing run), 801 tests green.
