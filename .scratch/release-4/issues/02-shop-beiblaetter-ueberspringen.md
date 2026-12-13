# 02: Shop-Beiblätter überspringen

**What to build:** Shops legen Pflicht-Beiblätter bei (z. B. EU-Produktsicherheit „GPSR“). Diese werden beim Import erkannt und standardmäßig übersprungen statt zu einem eigenen Muster zu werden (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Schlüsselwörter in `config/import.php` (`shop_supplements`): gpsr, produktsicherheit, product safety, produktinformation, product information, widerrufsbelehrung, agb, terms and conditions; Rechnungen (rechnung, invoice) bewusst nicht
- [ ] Alle Bibliotheken: Datei mit Schlüsselwort → in der Vorschau „übersprungen (Shop-Beiblatt)“, pro Datei doch übernehmbar (dann als Anleitung)
- [ ] Ein Shop-Beiblatt allein macht keinen Ordner zum Muster und zählt bei „nur eine PDF im Ordner“ (Ticket 03) nicht mit (Hilfsfunktion, die Ticket 03 nutzt)
- [ ] Gilt nur für den Ordner-Import; Eingang und Formular nehmen jede Datei wie bisher
- [ ] Tests mit erzeugten Dummy-PDFs; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (shop supplements): skipped by default, shown as "skipped (shop supplement)", can be taken over per file; do not count for "only one PDF in the folder". Invoices are kept.
