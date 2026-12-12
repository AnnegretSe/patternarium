# 03: Bibliothek „Plotten“

**What to build:** Eine vierte Bibliothek `plotting` für Cricut-Plotterdateien. Ein gekauftes Paket ist ein Muster mit vielen Motiven (SVG/PNG) und optional einer Anleitung (PDF). Anlegen, hochladen, importieren, suchen und filtern wie in den anderen Bibliotheken (SPEC: Datenmodell, „Release 3: Plotten“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] `craft` um `plotting` erweitern: Umschalter, Icon Schneidmesser, Sprachdateien DE + EN
- [ ] Vordefinierte Kategorien Plotten (Anlässe, Motive mit Unterkategorien laut SPEC) und vordefinierte Material-Tags (Flex & Flock, Vinyl & Aufkleber, Papier & Karten, Holz) im Seeder, mit festen Keys
- [ ] `content_type` um `motif` erweitern; in Plotten nur Motiv und Anleitung wählbar; Papierformat und Ebenen ausgeblendet
- [ ] Dateiformat aus der Endung (SVG, PNG, PDF) als Badge, kein neues Feld
- [ ] Motive gruppieren: gleicher Dateiname, andere Endung = ein Motiv mit mehreren Formaten (Anzeige in der Dateiliste, bis Ticket 04 das Raster bringt)
- [ ] Upload, Eingang und Ordner-Import nehmen SVG und PNG an (`config/import.php`, `supported_extensions`); Bild-Schlüsselwörter (mockup, preview, vorschau, cover, beispiel …) in `config/import.php`: PNG mit Schlüsselwort → Bild, sonst Motiv; JPG immer Bild; in der Vorschau umstellbar; mehrere Bilder pro Muster
- [ ] Dateinamen-Regeln für Plotten (Inhalt Motiv/Anleitung) in `config/import.php`
- [ ] Volltextsuche durchsucht in Plotten zusätzlich die Dateinamen der Motive
- [ ] Filter „hat SVG“ / „hat PNG“ in der Bibliothek Plotten
- [ ] Steckbrief Plotten: Maße (`sizes`, Bezeichnung „Maße“), Zubehör, neu Nutzung / Lizenz (`usage_license`, Migration; auch beim Nähen)
- [ ] Hinweis-Regeln prüfen (z. B. „keine Datei“ gilt; PDF-spezifische Regeln nicht für Motive)
- [ ] SVG wird nur als Download bzw. mit `Content-Security-Policy: sandbox` / `Content-Disposition` ausgeliefert, sodass keine Skripte laufen
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen; Tests nur mit erzeugten Dummy-Dateien (SVG/PNG im Test erzeugen)

## Comments

**2026-12-08:** Wish of the user: plotting and embroidery as separate issues; plotter files look different from sewing patterns, mostly images rather than PDFs. Embroidery moves to a release of its own (release 4).

**2026-12-12:** Planned with the user: Cricut, so SVG and PNG only (plus PDF instructions); bundle = one pattern; motif grouping by filename; occasions and motifs as categories, material as tags; usage licence field also for sewing.
