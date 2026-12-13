# 03: Import Sticken

**What to build:** Der Ordner-Import erkennt Stickmuster so, wie sie typischerweise heruntergeladen werden: Größen- und Formatordner gehören zum Muster, Hüllordner werden übersprungen, Dateiarten und Varianten werden vorgeschlagen (SPEC: „Release 5: Sticken“, Import Sticken).

**Blocked by:** 01, release-4/03 (Hüllordner allgemein)

**Status:** ready-for-agent

- [ ] Unterordner, die wie eine Größe (`2.5`, `4x4`, `10x10`, `100x100mm`, `5x7 inch`) oder wie ein Maschinenformat (`DST`, `PES` …) heißen, machen den Ordner darüber zu einem Muster statt zu einer Kategorie; Muster der Größenordner: Pfad im Originalnamen behalten
- [ ] Hüllordner: kommt allgemein mit release-4 (Fixes Stricken/Häkeln); hier nur prüfen, dass Skull-artige Ordner (gleicher Name mit/ohne Leerzeichen) zusammengelegt werden
- [ ] Ordner mit Stickdateien = ein Muster; einzelne Stickdatei direkt im Kategorie-Ordner = Muster mit einer Datei
- [ ] Dateiarten: Maschinenformat → Stickdatei (nie „geraten“); PDF → Anleitung (Schlüsselwörter werkblatt, arbeitsblatt, worksheet, farbtabelle, color chart in `config/import.php`); PNG, JPG, BMP → Bild; `.INF` → Farbinfo; SVG → Sonstiges; unbekannte Endungen und ZIP → „übersprungen“ (ZIP mit eigenem Grund „übersprungen (ZIP)“)
- [ ] Variante aus dem Dateinamen vorschlagen (Teil nach dem gemeinsamen Motivnamen, z. B. `_nurKonturen`, `_50P`; eine Größe im Namen zählt nicht), in der Vorschau änderbar
- [ ] Größe aus Ordner- bzw. Dateinamen als Rückfall für Ticket 02 mitgeben
- [ ] Ordner „Sticken“/„Embroidery“ direkt unter der Wurzel ordnet der Bibliothek Sticken zu (wie Nähen, Plotten …)
- [ ] Tests mit Ordnerstrukturen wie Rosen (Größenordner), Skull (Hüllordner, Größe im Namen) und Katze (Varianten, Werkblatt), nur mit erzeugten Dummy-Dateien
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments
