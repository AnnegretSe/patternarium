# 04: Vorschaubilder und Ansicht für Plotterdateien

**What to build:** Plotterdateien bekommen ein Kachelbild und eine Ansicht auf der Detailseite, so wie PDFs heute die erste Seite als Vorschaubild und die pdf.js-Vorschau haben.

**Blocked by:** 03 (Bibliothek „Plotten“)

**Status:** needs-info

- [ ] Vor der Umsetzung mit dem User klären: welche Formate eine Vorschau brauchen (SVG und PNG sicher; DXF und Silhouette nur, wenn es lokal ohne Aufwand geht)
- [ ] Kachelbild aus SVG und PNG per Queue (Imagick); SVG sicher rendern, ohne externe Verweise nachzuladen
- [ ] Ansicht auf der Detailseite: Bild bzw. SVG groß anzeigen, ohne externe Ressourcen
- [ ] Ohne Vorschau: wie heute Cover-Bild oder Platzhalter
- [ ] Tests mit erzeugten Dummy-Dateien

## Comments

**2026-12-08:** Split from the plotting library so that the library can ship before every format has a preview.

Note: SVG can reference external files or contain scripts; rendering and serving must never fetch anything from outside (hard rule: no external requests at runtime) and should be served so that scripts do not run.
