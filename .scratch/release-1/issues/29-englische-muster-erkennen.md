# 29: Englische Muster besser erkennen

**What to build:** Muster und Ordner mit englischen Namen werden beim Hochladen, im Eingang und beim Ordner-Import genauso gut erkannt wie deutsche. Die Regeln bleiben in `config/import.php` (Schlüsselwörter, Synonyme), damit man sie ohne Code erweitern kann.

**Blocked by:** –

**Status:** ready-for-agent

- [x] Schnittbogen auch an englischen Wörtern erkannt (z. B. „pieces“, „sheets“); „pattern“ bleibt bewusst kein Schlüsselwort
- [x] Schlüsselwörter aus mehreren Wörtern möglich (z. B. „copy shop“, „large format“, „pattern pieces“, „print at home“); Treffer nur auf ganze, aufeinanderfolgende Wörter
- [x] Titelvorschlag lässt Handwerks-Wörter weg („sewing“, „knitting“, „crochet“ und die deutschen „Nähen“, „Stricken“, „Häkeln“)
- [x] Englische Synonyme für Ordnernamen beim Import (z. B. Ladies/Womens → Women, Mens → Men, Children → Kids); Apostroph in „Women's“ stört nicht
- [x] Spec (DE + EN, Abschnitt Dateinamen-Regeln) nachgezogen
- [x] Tests mit englischen Dateinamen und Ordnern grün; nur erfundene Namen

## Comments

**2026-12-08:** Found while checking the English interface (ticket 26): the analysis already knows several English keywords (instructions, tutorial, chart, print, copyshop, plotter, letter, projector, layers, cover, title), English category names when importing, English size names in PDF layers and English cryptic titles. Gaps: the list above.

Not part of this ticket (later, needs a decision): new categories created by the import get their name in the interface language, not in the language of the folder name. Doing this right would need language detection or a choice in the preview.

Before implementing: confirm the exact keyword lists with the user (one question at a time).

**2026-12-08 (decision, content keywords):** instructions += guide, manual, booklet; pattern_sheet += pieces, sheets. No multi-word variants here ("sewing instructions", "pattern pieces" are already matched by their single words).

**2026-12-08 (decision, paper format):** a0 += "copy shop", "large format", "wide format" (multi-word keywords); projector += projection; a4 and us_letter unchanged. Order: the specific formats (projector, a0, us_letter) win over the generic "print"/"druck" (today "A0 print.pdf" becomes A4).

**2026-12-08 (decision, title words):** the title suggestion also leaves out sewing, knitting, crochet, nähen, stricken, häkeln, ebook, freebook.

**2026-12-08 (decision, folder synonyms):** ladies, womens, woman → Frauen; mens, man → Männer; children, childrens, child → Kinder; babies → Baby; pants → Hosen; jackets, coats, jacken, mäntel → Jacken & Mäntel. Apostrophes are removed before comparing ("Women's" → womens).

**2026-12-08 (implemented):** Keywords, format order, `title_stopwords` (new config key, replaces the hard-coded schnittmuster/pattern) and synonyms in config/import.php. Multi-word keywords match consecutive words and are also removed from the title suggestion. ImportPlanner drops apostrophes (' and ’) before comparing folder and category names. Tests: tests/Unit/FilePropertySuggesterTest.php ("English names"), tests/Feature/ImportTest.php (synonyms).
