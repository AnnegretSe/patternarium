# 11: Tags

**What to build:** Im Formular vergebe ich Tags (mit Vorschlägen); über „+ → Tag“ lege ich neue an. Tags erscheinen auf der Detailseite und lassen sich als Filter wählen.

**Blocked by:** 08 (Muster bearbeiten und löschen)

**Status:** done

- [x] Tags bibliotheksübergreifend, zweisprachig, vordefinierte per Seeder (Unisex, Webware, Dehnbare Stoffe)
- [x] n:m-Zuordnung mit Autovervollständigung
- [x] Filter nach Tag im Raster
- [x] Tests für Zuordnung, Seeder und Filter

## Comments

**2026-12-07 (implementation):**
- Tables tags (key unique nullable, name_de, name_en) and pattern_tag. The three predefined tags are inserted by the create_tags_table migration (once, like the categories; no seeder).
- Shared trait HasBilingualName (name accessor with fallback, hasName, cleanName, normalizeName) now used by Category and Tag.
- Tag names are matched in PHP against both languages, ignoring case and spacing (SQLite lower() knows no umlauts); no unique index on names, duplicates are merged in ticket 14.
- Form: chips with ✕, input with native datalist suggestions (both languages, starts-with first, chosen ones excluded), Enter or "Hinzufügen" adds. A known tag is added under its display name; a new one is created on save with the name in the current UI language. Library switch keeps tags.
- "+ → Tag": /tags/create, one name required, an existing name is refused; redirects to the grid filtered by the new tag.
- Filter: ?tag={id}, combinable with ?category; chips above the grid list every tag used in the current view (library + category), the active one toggles off. Sidebar category links reset the tag; the full filter bar is ticket 13.
- Pattern page lists tags, linked to the filter.
