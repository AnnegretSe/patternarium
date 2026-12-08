# 09: Kategorien zuordnen und durchblättern

**What to build:** Die Seitenleiste zeigt den Kategorienbaum der gewählten Bibliothek (bei „Alle“ drei Bäume untereinander unter Bibliotheks-Überschriften). Ein Klick filtert das Raster. Im Formular ordne ich ein Muster einer oder mehreren Kategorien seiner Bibliothek zu.

**Blocked by:** 02 (Umschalter für die Bibliothek und „Alle“), 08 (Muster bearbeiten und löschen)

**Status:** done

- [x] Kategorien verschachtelt (parent_id), pro Bibliothek getrennt, zweisprachig (name_de, name_en, Fallback auf vorhandenen Namen), vordefinierte mit festem key
- [x] Seeder legt die Grundstruktur aus docs/SPEC.md für jede Bibliothek an (idempotent)
- [x] n:m-Zuordnung; nur Kategorien der eigenen Bibliothek wählbar
- [x] Klick auf eine Kategorie filtert inkl. Unterkategorien
- [x] Bibliothekswechsel: Rückfrage, dann werden die Kategorien der alten Bibliothek entfernt
- [x] Tests für Seeder, Zuordnung, Filter und Bibliothekswechsel

## Comments

**2026-12-07 (implementation):**
- Tables categories (craft, parent_id restrictOnDelete, key unique per craft, name_de, name_en, sort_order) and category_pattern. Predefined keys are dotted paths: "women", "women.tops", "bags_home.toys".
- CategorySeeder (called by DatabaseSeeder) uses firstOrCreate by (craft, key): running it again adds nothing and leaves renamed or moved predefined categories alone. A deleted predefined category would come back on the next run; fine for "beim ersten Start", revisit in ticket 10 if it bothers.
- App\Categories\CategoryTree loads all categories of a library once and walks them in memory (roots, children, subtree ids, path, flatten); guards against cycles in broken data.
- Form: checkboxes of the selected library, one box per base category, indented by depth. Switching the library in the form parks the choice per library, so switching back restores it.
- Edit: after a library switch the form warns how many categories will be removed, and saving asks for confirmation (wire:confirm on the form).
- Sidebar on the library page (collapsible tree, Alpine), "all" shows three trees under library headings. Filter is ?category={id} incl. subcategories; a category of another library or an unknown id is ignored. Active category is marked (aria-current) with its path above the grid and "Alle Muster zeigen".
- Pattern page lists category paths, each linked to the filter.
- Inbox and Nacharbeiten in the sidebar follow with tickets 16 and 18.
