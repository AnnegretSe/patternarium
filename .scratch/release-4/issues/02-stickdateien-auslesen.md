# 02: Stickdateien auslesen (Größe, Stichzahl, Farben)

**What to build:** Die App liest aus jeder Stickdatei Breite × Höhe, Stichzahl und Farbanzahl aus, lokal per Queue, und zeigt sie auf der Detailseite. Die Farbangabe lässt sich am Muster von Hand korrigieren (SPEC: „Release 4: Sticken“, Auslesen und Farben).

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Migration: `pattern_files.width_mm`, `height_mm`, `stitch_count`, `color_count` (nullable); `patterns.color_mode` (`auto` | `single` | `multi`, Standard `auto`)
- [ ] Leser hinter einer Schnittstelle, je Format eine Klasse: DST (Header `ST`, `CO`, `+X/-X/+Y/-Y` in 0,1 mm; bei fehlendem Header aus den Stichdaten), PES (PEC-Teil: Farbtabelle, Stiche, Ausdehnung), JEF (Header); weitere Formate liefern „unbekannt“, ohne Fehler
- [ ] Auslesen per Queue-Job nach dem Speichern einer Stickdatei; defekte Dateien halten nichts auf
- [ ] Rückfall: Größe aus Ordner- oder Dateinamen (`2.5/` = längere Seite in Zoll, `4.8 x 4.2` = Breite × Höhe in Zoll, `100x100mm`), wenn die Datei nichts liefert (Rückfall-Werte aus dem Import, Ticket 03, oder aus dem Originalnamen)
- [ ] Anzeige auf der Detailseite je Stickdatei: „122 × 107 mm (4.8 × 4.2″)“, Stichzahl, „einfarbig“ / „4 Farben“
- [ ] Muster ist mehrfarbig, wenn eine Stickdatei mehr als eine Farbe hat; `color_mode` im Formular „Bearbeiten“ (automatisch / einfarbig / mehrfarbig) überschreibt das
- [ ] Kommando `patterns:embroidery-info` liest alle Stickdateien neu (in CLAUDE.md und README aufnehmen)
- [ ] Tests mit im Test erzeugten DST-, PES- und JEF-Dateien (kleiner Generator, keine echten Dateien)
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments
