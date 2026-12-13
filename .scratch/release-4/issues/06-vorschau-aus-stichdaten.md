# 06: Vorschau aus Stichdaten

**What to build:** Wo kein Bild mitgeliefert wurde, rendert die App aus den Stichdaten eine Vorschau, als Kachelbild und als Bild je Variante (SPEC: „Release 4: Sticken“, Kachelbild und Vorschau).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Stiche (aus den Lesern von Ticket 02) als Linien zeichnen, lokal mit Imagick, transparenter Hintergrund, Raster- (400 px) und Großansicht (1600 px) wie bei Plotten
- [ ] Zuerst DST, PES, JEF; je Variante die Datei mit den meisten Informationen (PES vor JEF vor DST) und die größte Größe
- [ ] Farben: PES/JEF aus der Datei; DST mit Standardfarben je Farbwechsel oder aus `.INF`/PES desselben Motivs
- [ ] Nur, wenn für die Variante bzw. das Muster kein Bild mitgeliefert wurde; Kachelbild: Cover → mitgeliefertes Bild → PDF-Vorschau → gerenderte Vorschau → Platzhalter
- [ ] Derselbe Queue-Job wie das Kachelbild; `patterns:thumbnails` rendert neu; Vorschauen entfernter Dateien werden gelöscht; nicht renderbar → „Keine Vorschau“, hält nichts auf
- [ ] Auslieferung nur über den Controller als PNG (`nosniff`, `sandbox`)
- [ ] Tests mit erzeugten Dummy-Stickdateien
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments
