# 03: Download-Ordner und Hüllordner

**What to build:** Ein heruntergeladener Muster-Ordner wird beim Stricken und Häkeln ein Muster statt einer Kategorie, und ein Hüllordner um einen gleichnamigen oder Download-Ordner wird in allen Bibliotheken zusammengelegt statt zur Kategorie in der Kategorie zu werden (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Stricken und Häkeln: Ordner ohne Unterordner ist ein Muster, wenn (a) genau eine PDF darin liegt (Shop-Beiblätter nicht mitgezählt) oder (c) sein Name wie ein Download aussieht (Wort + Bestellnummer, z. B. `wollshop_12345`; Regex in `config/import.php`, `download_folder_pattern`); sonst wie heute „Kategorie mit Einzel-PDFs (unsicher)“, umschaltbar
- [ ] Kein Muster über gemeinsamen Namensanfang (Gegenbeispiel: „Nordlicht - Cardigan“ und „Nordlicht - Sweater“ sind zwei Muster)
- [ ] Nähen unverändert (`Damen/Oberteile/` mit einer PDF bleibt Kategorie)
- [ ] Alle Bibliotheken: Ordner mit genau einem Unterordner und sonst nichts wird mit diesem zusammengelegt, wenn (a) sein Name wie ein Download aussieht oder (b) beide Namen ohne Groß-/Kleinschreibung, Leerzeichen und `_ - .` gleich sind; Titel vom schöneren Namen (nicht der Download-Name, lieber mit Leerzeichen); bekannte Kategorien bleiben unangetastet
- [ ] Ein Download-Name wird nie Titel, wenn ein anderer Name da ist (Unterordner oder einzige PDF)
- [ ] Tests mit erfundenen Strukturen: Download-Ordner mit 3 Sprachfassungen + Beiblatt → 1 Muster; Download-Ordner mit Hüllordner → 1 Muster; Ordner mit einer PDF → Muster; `Stricken/Socken/a.pdf, b.pdf` → Kategorie (unsicher); Nähen unverändert
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen (Ordner-Regeln)

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (download folders, knitting and crochet only; sewing unchanged): pattern if exactly one PDF (supplements not counted) or the name looks like a download folder; a common name prefix is deliberately not a rule.

**2026-12-13:** Decision of the user (wrapper folders, all libraries): merge only if the wrapper name looks like a download folder or both names are equal ignoring case, spaces and `_ - .`; title from the nicer name; known categories untouched. Replaces the wrapper rule planned in release-5 ticket 03.
