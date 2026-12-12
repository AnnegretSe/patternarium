# 07: Filter nach Status und Schwierigkeit

**What to build:** Im Filterbereich der Bibliothek grenze ich nach Status und Schwierigkeit ein, z. B. „will ich machen oder in Arbeit“ über alle Bibliotheken hinweg, oder „Anfänger“ beim Nähen (SPEC: Oberfläche, „Filter und Suche“).

**Blocked by:** 04 (Status), 05 (Schwierigkeit)

**Status:** done

- [x] Filter Status: *will ich machen*, *in Arbeit*, *fertig*, *ohne Status*; mehrere gleichzeitig (ODER)
- [x] Filter Schwierigkeit: *Anfänger*, *Fortgeschritten*, *Profi*, *ohne Angabe*; mehrere gleichzeitig (ODER)
- [x] Beide Filter auch in der Ansicht „Alle“ (anders als Format und Ebenen)
- [x] Aktive Filter als Chips, wie die bestehenden Filter; kombinierbar mit Suche und übrigen Filtern (UND)
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (Mehrfachauswahl, „ohne …“, „Alle“, Kombination mit anderen Filtern)

## Comments

**2026-12-12:** Decided in the metadata interview.

**2026-12-12 (implemented):** Filter logic in `App\Support\MetadataFilter` (enum with the cases status and difficulty). Each filter is a comma-separated URL value such as `?status=want_to_make,none` in a fixed order. Unknown values are dropped, and "none" means no value. The status filter uses the current person's status via `CurrentUser`. The filter panel shows a fieldset of checkboxes per filter, which call `Library::toggleFilterValue()`. Each filter gets one chip, e.g. "Status: will ich machen, in Arbeit". Removing that chip clears the whole filter, and "Alle Filter entfernen" clears both. Tests: tests/Feature/StatusDifficultyFilterTest.php.
