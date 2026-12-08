# 07: Hersteller

**What to build:** Beim Anlegen/Bearbeiten tippe ich einen Hersteller ein, bekomme bestehende vorgeschlagen oder lege einen neuen an. Der Hersteller steht auf Kachel und Detailseite.

**Blocked by:** 01 (Gerüst: Muster anlegen und als Kachel sehen)

**Status:** done

- [x] Hersteller sind eindeutig nach Name (ohne Rücksicht auf Groß-/Kleinschreibung) und bibliotheksübergreifend
- [x] Autovervollständigung in der Maske
- [x] Optional: ein Muster ohne Hersteller ist gültig
- [x] Tests für Vorschlag, Neuanlage und Eindeutigkeit

## Comments

**2026-12-07 (implementation):**
- Table manufacturers with name and normalized_name (lower case, Unicode, unique index), because SQLite's NOCASE only folds ASCII (ä, ö, ß). Spaces are trimmed and collapsed; the first spelling wins ("nadelwerk" stays "nadelwerk" when "NadelWerk" is typed).
- patterns.manufacturer_id nullable, nullOnDelete (ticket 14 merges and deletes manufacturers).
- Autocomplete via native <datalist>, fed by Livewire (contains the typed text, matches at the start first, max 8, % and _ taken literally). A hint says when a new manufacturer will be created on save.
- Removing the manufacturer from a pattern keeps the manufacturer for later suggestions; cleanup of unused ones belongs to ticket 14 if wanted.
- Shown under the title on tile and pattern page.
