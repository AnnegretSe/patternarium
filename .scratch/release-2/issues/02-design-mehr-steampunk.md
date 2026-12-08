# 02: Design-Update: etwas mehr Steampunk

**What to build:** Die Oberfläche bekommt einen deutlicheren Steampunk-Charakter. Wie genau, wird zu Beginn der Umsetzung mit dem User geklärt (eine Frage nach der anderen), z. B. Farben, Schriften, Motive (Zahnräder, Nieten, Messingbeschläge, Etiketten), Kopfleiste, Kacheln, Detailseite, Dunkelmodus.

**Blocked by:** –

**Status:** needs-info

- [ ] Vor der Umsetzung: Richtung und Umfang mit dem User klären; evtl. erst ein Wegwerf-Prototyp zum Vergleichen
- [ ] SPEC (DE + EN), Abschnitt „Gestaltung“ angepasst
- [ ] Umsetzung nur über Theme-Tokens, Schriften lokal über @fontsource, keine externen Ressourcen
- [ ] Hell und dunkel, WCAG AA (Kontrast-Test in tests/Feature/LibraryDisplayTest.php bleibt grün)
- [ ] Bedienbarkeit bleibt gleich gut: Tastatur, Screenreader, große Sammlungen

## Comments

**2026-12-08:** Wish of the user after finishing release 1: "für Release 2 bitte Design-Update mit einplanen, ich hätte es gerne ein bisschen steampunkiger."

Note: the SPEC (section "Gestaltung") currently says the steampunk element stays "ein Hauch" and usability always comes first. This ticket turns the steampunk up; the usability part still applies. Settle with the user how far to go.
