# 05: Bibliothek pro Muster (Stricken oder Häkeln)

**What to build:** Liegen Strick- und Häkelmuster gemischt in einem Ordner, schlägt der Import die Bibliothek pro Muster vor; in der Vorschau lässt sie sich je Muster umstellen (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** done

- [x] Wörter in `config/import.php` (`craft_keywords`): strick, knit, socke, sock → Stricken; häkel, haekel, crochet, amigurumi → Häkeln (Teilwort-Treffer, z. B. „Strickjacke“)
- [x] Nur zwischen Stricken und Häkeln: gilt, wenn die gewählte bzw. aus dem Ordner erkannte Bibliothek Stricken oder Häkeln ist; Nähen und Plotten werden nie automatisch erkannt
- [x] Ohne Treffer gilt die vor dem Import gewählte Bibliothek; bei Treffern für beide ebenfalls
- [x] Vorschau: kleine Bibliotheksauswahl je Muster (Stricken/Häkeln)
- [x] Wechselt ein Muster die Bibliothek, bekommt es keine Kategorien aus dem Ordnerbaum der anderen Bibliothek (Hinweis `no_category` greift)
- [x] Tests; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (mixed knitting/crochet): library suggested per pattern from words in file/folder names, switchable per pattern in the preview, only between knitting and crochet; categories of the other library's tree are dropped.

**2026-12-13:** Done. `craft_keywords` in config/import.php (new key at the end). `ImportPlanner::suggestCraft()` matches parts of words in the pattern's folder name and file names (umlauts folded, so "Haekel" finds häkel); only when the folder tree's library is knitting or crochet (`ImportPlanner::YARN_CRAFTS`); no match or matches for both → the folder tree's library. Pattern nodes carry `craft` (suggested), `folder_craft` and `craft_switch`; the file properties are suggested for the pattern's own library. The preview shows a knitting/crochet select under "Muster" (`edits.<id>.craft`, validated, defaults to the suggestion, survives re-planning via rebase). `ImportEdits::apply()` sets `categories_dropped` and empties `category_path` when a pattern's library differs from its folder tree, so preview (note "kommt nach …, ohne die Kategorien dieses Ordners"), hints (`no_category`) and `Importer` (no category attached) agree. Own decisions: the parent category folders' names are not searched (only the pattern's own folder and file names), so a category "Häkelsachen" does not switch everything below it; a loose PDF uses its file name only. Tests: tests/Feature/ImportCraftPerPatternTest.php (10), 889 tests green.

**2026-12-13:** Decision of the user: category folder names do not count towards the knitting/crochet suggestion; only the pattern folder and its file names do (a folder named exactly "Stricken"/"Häkeln" already assigns everything below).
