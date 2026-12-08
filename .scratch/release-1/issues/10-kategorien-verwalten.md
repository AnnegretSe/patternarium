# 10: Kategorien verwalten

**What to build:** Über „+ → Kategorie“ lege ich eigene Kategorien an. In den Einstellungen benenne ich Kategorien um, verschiebe sie im Baum und lösche leere.

**Blocked by:** 09 (Kategorien zuordnen und durchblättern)

**Status:** done

- [x] Eigene Kategorie mit einem Namen genügt
- [x] Umbenennen (de/en) und Verschieben innerhalb derselben Bibliothek; keine Zyklen
- [x] Löschen nur, wenn weder Muster noch Unterkategorien darin sind; sonst verständliche Meldung
- [x] Tests für Anlegen, Verschieben, Zyklenschutz und Löschschutz

## Comments

**2026-12-07 (implementation):**
- Predefined categories now come from a one-time migration (seed_predefined_categories) instead of db:seed: running the seeder at every container start would have brought back predefined categories the user deleted. DatabaseSeeder no longer calls CategorySeeder.
- App\Categories\CategoryService holds the rules: create (appended to its siblings), update (rename; a new parent appends it there), move up/down among siblings, delete only when empty (message names patterns count and/or subcategories). CategoryService::parentRule() refuses a parent of another library, the category itself and anything below it.
- "+ → Kategorie" opens /categories/create: library (preset from the header), parent ("Liegt in", top level by default), name_de and name_en, one of them required. "Unterkategorie" links on the management page preset the parent.
- Settings → Sammlung → "Kategorien verwalten" (/settings/categories?craft=…): one tree per library tab with pattern counts, ↑/↓, Unterkategorie, Bearbeiten (inline: both names and parent), Löschen with confirmation.
- No uniqueness of names among siblings (not in the spec); revisit if duplicates bother.
