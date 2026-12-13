# 02: Shop-Beiblätter überspringen

**What to build:** Shops legen Pflicht-Beiblätter bei (z. B. EU-Produktsicherheit „GPSR“). Diese werden beim Import erkannt und standardmäßig übersprungen statt zu einem eigenen Muster zu werden (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** done

- [x] Schlüsselwörter in `config/import.php` (`shop_supplements`): gpsr, produktsicherheit, product safety, produktinformation, product information, widerrufsbelehrung, agb, terms and conditions; Rechnungen (rechnung, invoice) bewusst nicht
- [x] Alle Bibliotheken: Datei mit Schlüsselwort → in der Vorschau „übersprungen (Shop-Beiblatt)“, pro Datei doch übernehmbar (dann als Anleitung)
- [x] Ein Shop-Beiblatt allein macht keinen Ordner zum Muster und zählt bei „nur eine PDF im Ordner“ (Ticket 03) nicht mit (Hilfsfunktion, die Ticket 03 nutzt)
- [x] Gilt nur für den Ordner-Import; Eingang und Formular nehmen jede Datei wie bisher
- [x] Tests mit erzeugten Dummy-PDFs; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (shop supplements): skipped by default, shown as "skipped (shop supplement)", can be taken over per file; do not count for "only one PDF in the folder". Invoices are kept.

**2026-12-13:** Done. `App\Import\ShopSupplements` (`is()`, `countPdfs()` for ticket 03) matches the `shop_supplements` keywords from config/import.php as whole words or consecutive words, case and umlauts folded. `ImportPlanner`: a supplement becomes a skipped node with reason `shop_supplement` (in pattern folders and as a loose file), in every library, and never makes a folder a pattern via a keyword in its name. The preview shows "übersprungen (Shop-Beiblatt)" with a button "Doch übernehmen"; `ImportFolder::toggleSupplement` records it in `$kinds` (path => `file` | `skip`), and the file is then taken over with content type instructions (a loose one becomes a pattern of its own), with a button "Wieder überspringen". Own decision: the folder rules in the inbox and form are untouched (they take every file). Tests: tests/Feature/ShopSupplementTest.php, 906 tests green.
