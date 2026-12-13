# 04: Bereinigte Import-Titel

**What to build:** Beim Import wird der Titel aus Datei- oder Ordnernamen gleich bereinigt (Artikelnummern, Sprachwörter, Kopie-Zusätze weg), und zusammengeschriebene Wörter werden vor der Schlüsselwort-Erkennung getrennt. Der Originalname bleibt sichtbar und wählbar (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** 01

**Status:** done

- [x] CamelCase trennen vor dem Schlüsselwort-Vergleich und für den Titel: an Wechseln klein → groß und Buchstabe → Ziffer (`AnleitungSockenwunder1` → „Anleitung Sockenwunder 1“; Umlaute beachten)
- [x] Import-Titel bereinigen wie die Titelvorschläge (Release 2: Großbuchstaben-Wörter normal, Füllwörter/Schlüsselwörter weg), dazu neu: Artikelnummer-Block am Anfang (Ziffern und Bindestriche, z. B. `1000-ABCD-465-D__`), `_` → Leerzeichen, Sprachwörter aus Ticket 01 samt vorangehendem „in“, `-min`, `last version`, `final`, `v2`, Kopie-Zusatz `(1)`; Zahlen im Titel bleiben
- [x] Wortlisten in `config/import.php` (`title_stopwords`)
- [x] Vorschau: Originalname sichtbar und als Titel wählbar
- [x] Beispiele (als Tests mit erfundenen Namen): `1000-ABCD-465-D__Wiesental_Strickjacke_mit_Kapuze` → „Wiesental Strickjacke mit Kapuze“; `Musterwort deutsch.-min` → „Musterwort“; `MUSTERWORT-in-english-last-version(1)` → „Musterwort“; `Nordlicht - Cardigan (1)` → „Nordlicht - Cardigan“; `AnleitungSockenwunder1` → „Sockenwunder 1“
- [x] Wird der Titel leer, bleibt der Originalname
- [x] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (titles): clean the import title right away, original name visible and selectable; CamelCase split before keyword matching.

**2026-12-13:** Done. New `App\Files\NameWords` splits names for the filename rules (non-alphanumerics, lower → upper case after at least two lower-case letters so "eBook" stays one word, letter ↔ digit); keywords are split the same way ("a0" still matches "A0"; "v2" matches "final_v2"); FilePropertySuggester (matching and the release-2 filename title) and LanguageSuggester use it. New `App\Import\ImportTitle` cleans the import title of folder and loose-file patterns in ImportPlanner: copy suffix `(1)`, leading article-number block (upper-case letters/digits joined by hyphens, at least two digits), all filename keywords and `title_stopwords` (new: min, final, last version, v2), language words with a preceding "in" (short codes only in capitals); numbers and single letters stay; `_` → space, " - " and "Lisa-Marie" hyphens stay; capital words normalised; empty → original. Preview: original name below the title plus a "Originalnamen als Titel" button (`useOriginalTitle`). Own decisions: no forced capital first letter (a file "a.pdf" stays "a"); single PDFs of one folder can now get the same title ("Mantel A0.pdf", "Mantel Anleitung.pdf" → "Mantel", ImportTest adjusted); language words are not added to the release-2 title suggestion. SPEC (DE + EN) got the "eBook" exception and the button name. Tests: tests/Unit/ImportTitleTest.php, tests/Feature/ImportTitleTest.php; 930 tests green.

**2026-12-13:** Decision of the user: identical cleaned titles in one folder (e.g. "Mantel A0.pdf" and "Mantel Anleitung.pdf" → both "Mantel") stay as they are; the preview shows the original name with "Originalnamen als Titel".
