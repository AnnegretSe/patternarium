# 05: Bibliothek pro Muster (Stricken oder Häkeln)

**What to build:** Liegen Strick- und Häkelmuster gemischt in einem Ordner, schlägt der Import die Bibliothek pro Muster vor; in der Vorschau lässt sie sich je Muster umstellen (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Wörter in `config/import.php` (`craft_keywords`): strick, knit, socke, sock → Stricken; häkel, haekel, crochet, amigurumi → Häkeln (Teilwort-Treffer, z. B. „Strickjacke“)
- [ ] Nur zwischen Stricken und Häkeln: gilt, wenn die gewählte bzw. aus dem Ordner erkannte Bibliothek Stricken oder Häkeln ist; Nähen und Plotten werden nie automatisch erkannt
- [ ] Ohne Treffer gilt die vor dem Import gewählte Bibliothek; bei Treffern für beide ebenfalls
- [ ] Vorschau: kleine Bibliotheksauswahl je Muster (Stricken/Häkeln)
- [ ] Wechselt ein Muster die Bibliothek, bekommt es keine Kategorien aus dem Ordnerbaum der anderen Bibliothek (Hinweis `no_category` greift)
- [ ] Tests; SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (mixed knitting/crochet): library suggested per pattern from words in file/folder names, switchable per pattern in the preview, only between knitting and crochet; categories of the other library's tree are dropped.
