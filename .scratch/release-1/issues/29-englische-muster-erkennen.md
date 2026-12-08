# 29: Englische Muster besser erkennen

**What to build:** Muster und Ordner mit englischen Namen werden beim Hochladen, im Eingang und beim Ordner-Import genauso gut erkannt wie deutsche. Die Regeln bleiben in `config/import.php` (Schlüsselwörter, Synonyme), damit man sie ohne Code erweitern kann.

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Schnittbogen auch an englischen Wörtern erkannt (z. B. „pieces“, „sheets“); „pattern“ bleibt bewusst kein Schlüsselwort
- [ ] Schlüsselwörter aus mehreren Wörtern möglich (z. B. „copy shop“, „large format“, „pattern pieces“, „print at home“); Treffer nur auf ganze, aufeinanderfolgende Wörter
- [ ] Titelvorschlag lässt Handwerks-Wörter weg („sewing“, „knitting“, „crochet“ und die deutschen „Nähen“, „Stricken“, „Häkeln“)
- [ ] Englische Synonyme für Ordnernamen beim Import (z. B. Ladies/Womens → Women, Mens → Men, Children → Kids); Apostroph in „Women's“ stört nicht
- [ ] Spec (DE + EN, Abschnitt Dateinamen-Regeln) nachgezogen
- [ ] Tests mit englischen Dateinamen und Ordnern grün; nur erfundene Namen

## Comments

**2026-12-08:** Found while checking the English interface (ticket 26): the analysis already knows several English keywords (instructions, tutorial, chart, print, copyshop, plotter, letter, projector, layers, cover, title), English category names when importing, English size names in PDF layers and English cryptic titles. Gaps: the list above.

Not part of this ticket (later, needs a decision): new categories created by the import get their name in the interface language, not in the language of the folder name. Doing this right would need language detection or a choice in the preview.

Before implementing: confirm the exact keyword lists with the user (one question at a time).
