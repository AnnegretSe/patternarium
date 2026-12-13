# 01: Sprache als Datei-Eigenschaft

**What to build:** Muster kommen oft in mehreren Sprachfassungen (z. B. Deutsch, Englisch, Finnisch). Jede Datei bekommt die optionale Eigenschaft „Sprache“, die aus dem Dateinamen vorgeschlagen wird, als Badge erscheint und die Sortierung bestimmt (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Migration: `pattern_files.language` (nullable, Sprachcode wie `de`, `en`, `fi`); `inbox_files` bzw. Import-Vorschau tragen den Vorschlag mit
- [ ] Schlüsselwörter in `config/import.php` (`languages`): deutsch, german, DE → de; english, englisch, EN → en; suomeksi, finnish, finnisch → fi; français, francais, french, französisch → fr; nederlands, dutch, niederländisch → nl; erweiterbar. Kurze Codes (DE, EN …) nur als ganzes Wort
- [ ] Vorschlag in Import-Vorschau, Eingang und Formular „Anlegen“/„Bearbeiten“; änderbar (Auswahl der bekannten Sprachen + leer); ohne Treffer leer
- [ ] Alle Bibliotheken
- [ ] Detailseite: Badge mit dem Sprachcode an der Datei; innerhalb einer Gruppe Dateien in der Oberflächensprache zuerst
- [ ] Kein Filter, keine Einstellung „Meine Sprachen“
- [ ] Datenexport/-import (Release 3) nimmt das Feld mit
- [ ] Tests; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (language versions): new optional file property `language` in all libraries, suggested from filename keywords, editable, badge on the detail page, files in the UI language first within a group. No filter and no "my languages" setting for now.
