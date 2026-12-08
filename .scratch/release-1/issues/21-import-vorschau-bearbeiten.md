# 21: Import-Vorschau bearbeiten

**What to build:** In der Vorschau korrigiere ich vor dem Übernehmen: pro Ordner umschalten „ist ein Muster / ist eine Kategorie“ (Vorschau rechnet sofort neu), Titel, Hersteller und Datei-Eigenschaften direkt in der Zeile ändern, Hersteller für mehrere Zeilen auf einmal setzen, Zeilen abwählen oder in den Eingang schieben. Hinweise markieren Zeilen, blockieren aber nicht.

**Blocked by:** 20 (Ordner importieren (Grundlauf)), 17 (Eingang zusammenfassen), 18 (Hinweise und Nacharbeiten)

**Status:** done

- [x] Umschalter mit sofortiger Neuberechnung; unsichere Ordner hervorgehoben
- [x] Inline-Bearbeitung und Mehrfach-Setzen des Herstellers
- [x] Abwählen und „in den Eingang“
- [x] Hinweis-Regeln laufen auf der Vorschau und nach dem Übernehmen
- [x] Tests für Umschalten, Bearbeiten und Eingang

## Comments

**2026-12-08 (decision):** The pattern/category switch exists only for folders without subfolders (agreed with the user); folders with subfolders always stay categories.

**2026-12-08 (implementation):**
- ImportPlanner::plan() takes `$decisions` (folder path => pattern | category); nodes carry `toggle`. Every node, file and image has an `id` (prefix + hash of the path), stable across re-planning. Checksums are cached in staging (`{id}/checksums.json`), so a switch does not hash large files again.
- App\Import\ImportEdits: corrections keyed by id (action import | skip | inbox; title, manufacturer; content_type, paper_format, has_layers). `defaults()`, `rebase()` (after a switch: hand-changed fields stay, the rest follows the new suggestions), `apply()` (effective plan; skip wins over everything below, inbox is passed down unless a row is left out; a pattern with nothing left is left out as "empty"; a content type chosen by hand clears "guessed").
- Importer::run($staging, $plan, $edits = []) applies the corrections itself; files/images set to inbox go into the inbox after the transaction; manufacturers via findOrCreateByName.
- Hint rules now read relations (`$pattern->files`, `->categories`, `->manufacturer`, `->coverImage`) instead of queries; HintChecker::findings() checks without storing. App\Import\ImportHints builds an unsaved draft per pattern and runs the same rules.
- Preview: action select per row (inherited rows show "like the folder above"), title/manufacturer inputs, file property selects, switch button, bulk manufacturer for ticked patterns and ticked folders (applies to every pattern inside).
- Duplicates stay skipped and cannot be selected.
