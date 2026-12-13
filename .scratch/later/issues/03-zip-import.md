# 03: ZIP-Import

**What to build:** Beim Ordner-Import und beim Hochladen werden ZIP-Dateien entpackt und wie ein Ordner behandelt (Ordner- und Dateinamen-Regeln gelten auch im ZIP), für alle Bibliotheken. Liegt derselbe Inhalt schon entpackt daneben (typisch bei Stickmustern, z. B. `rose-monochrome.zip` neben `rose-monochrome/`), wird die ZIP erkannt und übersprungen.

**Blocked by:** release-4 (bis dahin werden ZIPs beim Import übersprungen und in der Vorschau als „übersprungen (ZIP)“ gezeigt)

**Status:** needs-info (später vielleicht)

- [ ] Mit dem User klären: Originale ZIP zusätzlich als Archiv am Muster behalten oder nicht
- [ ] Grenzen festlegen (Größe, Anzahl Dateien, verschachtelte ZIPs, Pfade außerhalb des Ziels abweisen)

## Comments

**2026-12-13:** Decision of the user while planning release 4: "ZIPs erstmal überspringen, ZIP-Import kommt später."
