# 01: Sprache als Datei-Eigenschaft

**What to build:** Muster kommen oft in mehreren Sprachfassungen (z. B. Deutsch, Englisch, Finnisch). Jede Datei bekommt die optionale Eigenschaft „Sprache“, die aus dem Dateinamen vorgeschlagen wird, als Badge erscheint und die Sortierung bestimmt (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** done

- [x] Migration: `pattern_files.language` (nullable, Sprachcode wie `de`, `en`, `fi`); `inbox_files` bzw. Import-Vorschau tragen den Vorschlag mit
- [x] Schlüsselwörter in `config/import.php` (`languages`): deutsch, german, DE → de; english, englisch, EN → en; suomeksi, finnish, finnisch → fi; français, francais, french, französisch → fr; nederlands, dutch, niederländisch → nl; erweiterbar. Kurze Codes (DE, EN …) nur als ganzes Wort
- [x] Vorschlag in Import-Vorschau, Eingang und Formular „Anlegen“/„Bearbeiten“; änderbar (Auswahl der bekannten Sprachen + leer); ohne Treffer leer
- [x] Alle Bibliotheken
- [x] Detailseite: Badge mit dem Sprachcode an der Datei; innerhalb einer Gruppe Dateien in der Oberflächensprache zuerst
- [x] Kein Filter, keine Einstellung „Meine Sprachen“
- [x] Datenexport/-import (Release 3) nimmt das Feld mit
- [x] Tests; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (language versions): new optional file property `language` in all libraries, suggested from filename keywords, editable, badge on the detail page, files in the UI language first within a group. No filter and no "my languages" setting for now.

**2026-12-13:** Done. `pattern_files.language` (migration 2026_12_13_100000), `App\Files\LanguageSuggester` (config `import.languages`, last top-level key) feeds `FileProperties::$language` via `FilePropertySuggester`; create/edit form (new "Sprache" column; inbox files go through the same form), import preview (select per file, carried through `ImportEdits`/`Importer`), detail page badge (code, full name for screen readers) and UI-language-first ordering within a group. Data export/import copies the whole database, so the field travels without extra code. Own decisions: short codes (DE, EN, FI, FR, NL) match only in upper case ("de"/"en" are ordinary words); letters and digits are split (`suomeksi1`); a name naming two languages gets no suggestion; changing only the language never clears "guessed"; a language picked by hand survives re-suggestion; a stored code removed from the config stays valid in the edit form; added `suomi`, `finnisch` and the short codes FI/FR/NL to the list. Tests: tests/Unit/LanguageSuggesterTest.php, tests/Feature/FileLanguageTest.php; 912 tests green.
