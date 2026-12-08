# 14: Tags und Hersteller zusammenführen

**What to build:** In den Einstellungen führe ich zwei Tags oder zwei Hersteller zu einem zusammen (z. B. „Nadelwerk“ und „nadelwerk“); alle Muster hängen danach am verbleibenden Eintrag.

**Blocked by:** 07 (Hersteller), 11 (Tags)

**Status:** done

- [x] Auswahl von Quelle und Ziel, Rückfrage mit Anzahl betroffener Muster
- [x] Zuordnungen werden übertragen, Doppelzuordnungen vermieden, Quelle gelöscht
- [x] Tests für beide Fälle

## Comments

**2026-12-07 (implementation):**
- Settings → Sammlung → "Tags und Hersteller zusammenführen" (/settings/merge): one form per kind, source (deleted) → target (stays), entries listed with pattern counts; tags show both language names to tell them apart.
- The confirmation (wire:confirm on the form) is rendered server-side as soon as two different entries are chosen and names the number of patterns that move.
- App\Merging\Merger: manufacturers move by one UPDATE; tags via syncWithoutDetaching (no double assignment). The target tag takes over a missing name_de/name_en and the key of a predefined source tag.
- Deliberately narrow as in the ticket: no list for renaming/deleting tags and manufacturers (unused manufacturers still stay for suggestions). The user may want that page later.
