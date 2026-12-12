# 06: Steckbrief (Größen, Stoff, Garn, Zubehör)

**What to build:** Ich trage zu jedem Muster die Angaben ein, die ich beim Planen eines Projekts nachschlage: Größen und Zubehör, beim Nähen dazu Stoffempfehlung und Stoffverbrauch, beim Stricken und Häkeln Garn, Garnmenge, Nadelstärke und Maschenprobe. Alles ist Freitext, so wie es in der Anleitung steht. Auf der Detailseite stehen die Angaben als kompakter Steckbrief neben dem Cover, und die Volltextsuche findet sie (SPEC: Datenmodell, „Release 2: Metadaten“).

**Blocked by:** –

**Status:** done

- [x] Migration: Spalten `sizes`, `fabric_recommendation`, `fabric_requirement`, `yarn`, `yarn_amount`, `needle_size`, `gauge`, `notions` (alle nullable, Text)
- [x] Welche Felder zu welcher Bibliothek gehören, an genau einer Stelle festlegen (z. B. am `craft`-Enum), damit Plotten und Sticken später eigene Felder bekommen können
- [x] Formular „Bearbeiten“ (und „Anlegen“): nur die Felder der gewählten Bibliothek; beim Wechsel der Bibliothek bleiben ausgeblendete Werte gespeichert
- [x] Beim Häkeln heißt „Nadelstärke“ „Häkelnadel“
- [x] Detailseite: Steckbrief rechts neben dem Cover unter den Tags, zweispaltig (Bezeichnung, Wert); nur gefüllte Felder der Bibliothek; alle leer = kein Steckbrief; Größen, Stoffverbrauch, Garnmenge, Nadelstärke und Maschenprobe in der Mono-Schrift
- [x] Volltextsuche durchsucht alle Steckbrief-Felder außer `sizes`
- [x] Bezeichnungen in lang/de und lang/en
- [x] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests (Felder je Bibliothek, Werte bleiben beim Bibliothekswechsel, leere Felder ausgeblendet, Suche findet z. B. „Jersey“ in der Stoffempfehlung, aber nicht „44“ in den Größen)

## Comments

**2026-12-12:** Decided in the metadata interview: sizes stay free text and are not filterable (too many size systems); new field "Zubehör" (notions) for all libraries; free-text fields are searchable except sizes, to avoid random number hits.

**2026-12-12 (implemented):** Field list per library lives in `Craft::factSheetFields()`; fields are the enum `App\Enums\FactSheetField` (label with "Häkelnadel" for crochet, `isMeasurement()` for the mono font, `searchable()` = all but sizes). Migration `2026_12_12_120000_add_fact_sheet_to_patterns_table` adds eight nullable text columns. Form: `<x-pattern-form.fact-sheet>` between tags and files; fabric recommendation and notions are text areas, the rest single lines; max 2000 characters; blank → null. The form holds all eight fields, so values of a hidden library are saved back unchanged (also when typed before switching the library while creating). Detail page: `<x-fact-sheet>` as a `<dl>` under the tags, before the hints; line breaks kept. Labels in `lang/*/fact_sheet.php`. Tests: tests/Feature/FactSheetTest.php.
