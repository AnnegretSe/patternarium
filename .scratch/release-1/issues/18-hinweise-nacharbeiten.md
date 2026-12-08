# 18: Hinweise und Nacharbeiten

**What to build:** Muster, die noch aufgeräumt werden sollten, tragen eine Stecknadel auf der Kachel. Unter „Nacharbeiten“ (Seitenleiste mit Anzahl) sehe ich sie alle mit ihren Hinweisen und kann sie direkt bearbeiten oder einen Hinweis bewusst ausblenden.

**Blocked by:** 06 (Bilder und Cover), 07 (Hersteller), 09 (Kategorien zuordnen und durchblättern)

**Status:** done

- [x] Regeln als einzelne Klassen hinter einem gemeinsamen Interface: cryptic_title, missing_manufacturer, missing_cover, guessed_file_properties, no_category, no_files
- [x] Neuberechnung nach jedem Speichern eines Musters
- [x] Hinweise verschwinden, sobald die Ursache behoben ist; ein ausgeblendeter Hinweis gilt nur, solange die Ursache besteht
- [x] Filter „Ausgeblendete zeigen“ in Nacharbeiten, Ausblenden rückgängig machbar
- [x] Filter „hat offene Hinweise“ in der Bibliothek
- [x] Hinweisfarbe amber, Symbol Stecknadel
- [x] Unit-Tests pro Regel, Feature-Tests für Ausblenden und Wiederauftreten

## Comments

**2026-12-07 (implementation):**
- Interface App\Hints\HintRule (key(), check() → [] | [null] | related pattern ids, ready for possible_duplicate in ticket 19); SimpleRule base; six rules in app/Hints/Rules; registered in AppServiceProvider (HintChecker singleton). New rule = class + registration + texts in lang/*/hints.php.
- HintChecker::refresh() syncs pattern_hints: gone cause → row deleted (dismissal gone too); still there → dismissal kept; new → visible row. Called after create/edit save, file delete, image upload/delete, cover change. The migration computes hints for existing patterns; `php artisan patterns:hints` rebuilds all. Folder import (ticket 20) must call it too.
- cryptic_title: digits only, or scan/img/dsc/download/document/datei/file/unbenannt/untitled/schnittmuster/pattern with an optional number ("Schnittmuster Lotte" is fine).
- /todo ("Nacharbeiten"): patterns of the selected library with open hints, edit button, Ausblenden / Wieder einblenden, filter "Ausgeblendete zeigen" (?dismissed=1). Sidebar entry with count, pin on tiles, library filter "nur mit offenen Hinweisen" (?hints=1), open hints with Ausblenden on the detail page.
