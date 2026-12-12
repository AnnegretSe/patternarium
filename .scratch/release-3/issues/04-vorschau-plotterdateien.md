# 04: Vorschaubilder und Motiv-Raster für Plotterdateien

**What to build:** Motive (SVG, PNG) bekommen Vorschaubilder; das Kachelbild nutzt Cover > Mockup > erstes Motiv; die Detailseite zeigt die Motive als Raster zum Vergrößern (SPEC: Datenmodell, „Release 3: Plotten“).

**Blocked by:** 03 (Bibliothek „Plotten“)

**Status:** ready-for-agent

- [ ] Vorschaubilder aus SVG und PNG per Queue (Imagick); SVG sicher rendern: externe Verweise (`href`/`xlink:href` auf http(s), `file:`), Skripte und `foreignObject` vorher entfernen, nichts nachladen
- [ ] Kachelbild: Cover > Bild mit Mockup-Schlüsselwort > Vorschau des ersten Motivs > Platzhalter
- [ ] Detailseite Plotten: Motive als Raster mit Vorschaubildern über der Dateiliste, auf hellem Schachbrett-Grund (auch im Dunkelmodus); Klick vergrößert wie die Bildergalerie, dort SVG und PNG einzeln herunterladen
- [ ] Bestehendes `patterns:thumbnails` berücksichtigt Motive
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Tests mit erzeugten Dummy-Dateien (inkl. SVG mit externem Verweis und Skript: nichts wird geladen oder ausgeführt)

## Comments

**2026-12-08:** Split from the plotting library so that the library can ship before every format has a preview.

**2026-12-12:** Planned with the user: tile image cover > mockup > first motif; motif grid with checkerboard; only SVG and PNG need previews (Cricut).
