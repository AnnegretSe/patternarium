# 03: Download-Ordner und Hüllordner

**What to build:** Ein heruntergeladener Muster-Ordner wird beim Stricken und Häkeln ein Muster statt einer Kategorie, und ein Hüllordner um einen gleichnamigen oder Download-Ordner wird in allen Bibliotheken zusammengelegt statt zur Kategorie in der Kategorie zu werden (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** 02

**Status:** done

- [x] Stricken und Häkeln: Ordner ohne Unterordner ist ein Muster, wenn (a) genau eine PDF darin liegt (Shop-Beiblätter nicht mitgezählt) oder (c) sein Name wie ein Download aussieht (Wort + Bestellnummer, z. B. `wollshop_12345`; Regex in `config/import.php`, `download_folder_pattern`); sonst wie heute „Kategorie mit Einzel-PDFs (unsicher)“, umschaltbar
- [x] Kein Muster über gemeinsamen Namensanfang (Gegenbeispiel: „Nordlicht - Cardigan“ und „Nordlicht - Sweater“ sind zwei Muster)
- [x] Nähen unverändert (`Damen/Oberteile/` mit einer PDF bleibt Kategorie)
- [x] Alle Bibliotheken: Ordner mit genau einem Unterordner und sonst nichts wird mit diesem zusammengelegt, wenn (a) sein Name wie ein Download aussieht oder (b) beide Namen ohne Groß-/Kleinschreibung, Leerzeichen und `_ - .` gleich sind; Titel vom schöneren Namen (nicht der Download-Name, lieber mit Leerzeichen); bekannte Kategorien bleiben unangetastet
- [x] Ein Download-Name wird nie Titel, wenn ein anderer Name da ist (Unterordner oder einzige PDF)
- [x] Tests mit erfundenen Strukturen: Download-Ordner mit 3 Sprachfassungen + Beiblatt → 1 Muster; Download-Ordner mit Hüllordner → 1 Muster; Ordner mit einer PDF → Muster; `Stricken/Socken/a.pdf, b.pdf` → Kategorie (unsicher); Nähen unverändert
- [x] SPEC (DE + EN) bei Abweichungen nachziehen (Ordner-Regeln)

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (download folders, knitting and crochet only; sewing unchanged): pattern if exactly one PDF (supplements not counted) or the name looks like a download folder; a common name prefix is deliberately not a rule.

**2026-12-13:** Decision of the user (wrapper folders, all libraries): merge only if the wrapper name looks like a download folder or both names are equal ignoring case, spaces and `_ - .`; title from the nicer name; known categories untouched. Replaces the wrapper rule planned in release-5 ticket 03.

**2026-12-13:** Done (branch feature/r4-03-download-folders, based on ticket 02). `download_folder_pattern` in config/import.php (`/^\p{L}[\p{L}\p{N}.\-]*_\d{4,}$/u`: word, underscore, order number of at least four digits; "Winter 2024" or "shop_12" do not match). ImportPlanner: in knitting and crochet a folder without subfolders is a pattern when it holds exactly one PDF (`ShopSupplements::countPdfs`) or has a download name; forced decisions from the preview still win. Wrapper folders are merged in `tree()` (all libraries, also a top folder), keeping the subfolder's path so file paths and preview ids stay valid. Own decisions: a download-named pattern folder takes the name of its first PDF (not only when there is exactly one), so language versions get "Musterwort deutsch" instead of "wollshop_22193" (ticket 04 cleans it further); when both names are equal ignoring separators, the outer name is taken only if it has spaces and the inner has none. No UI or lang changes were needed. SPEC (DE + EN) "Ordner-Regeln" table and the release 4 section updated. Tests: tests/Feature/DownloadFolderTest.php (21), 927 tests green.

**2026-12-13:** Integrated with tickets 01, 04 and 02 (merge d117983). Decision of the user after the combined test run: a folder named like a known category (predefined, existing or synonym) is never a pattern by the one-PDF rule; a folder that is a pattern only because of its one PDF takes the title from that PDF (avoids patterns called "Jacken" or "Root").
