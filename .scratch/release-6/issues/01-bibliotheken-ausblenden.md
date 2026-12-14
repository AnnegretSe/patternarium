# 01: Bibliotheken ausblenden

**What to build:** Jede Person blendet in ihren Einstellungen Bibliotheken aus, die sie nicht braucht (z. B. Nähen, Stricken, Häkeln, Plotten, Sticken, später 3D-Druck), und jederzeit wieder ein. Anlass: Mit jeder neuen Bibliothek wird der Umschalter in der Kopfleiste voller, auch für Personen, die diese Bibliothek nie nutzen.

**Blocked by:** release-5 (Sticken kommt als weitere Bibliothek dazu)

**Status:** needs-triage

## Entschieden

- Ausblenden, nicht löschen: Bibliothek, Kategorien und Muster bleiben erhalten; einblenden geht jederzeit.
- Pro Person in den normalen Einstellungen (wie Design, Sprache): ohne Login für den Browser, mit Login für die Person; jede Person darf es, nicht nur die verwaltende.
- Gemeint sind die Bibliotheken (Handwerke), nicht einzelne Kategorien darin.
- Muster einer ausgeblendeten Bibliothek verschwinden für diese Person auch aus „Alle“ und aus der Suche.

## Offene Fragen (Triage)

- Mindestens eine Bibliothek muss sichtbar bleiben; ist „Alle“ bei nur einer sichtbaren Bibliothek noch nötig?
- Wo verschwindet sie überall: Umschalter in der Kopfleiste, Bibliothekswahl in Formular und Import, „+“-Menü, Filter, Kategorien verwalten?
- Ordner-Import: Ein Ordner „Häkeln“ unter der Wurzel bei ausgeblendetem Häkeln, und der Vorschlag Stricken/Häkeln pro Muster?
- Gemerkte letzte Bibliothek (Cookie `library`) zeigt auf eine ausgeblendete: auf welche wird umgeschaltet?
- Direkter Link auf ein Muster einer ausgeblendeten Bibliothek: normal öffnen?
- Neue Bibliotheken (z. B. 3D-Druck in Release 7) für bestehende Personen zuerst eingeblendet oder ausgeblendet?
- Export/Import der Sammlung nimmt die Einstellung pro Person mit (wie die anderen Einstellungen)?

## Comments

**2026-12-14:** Idea of the user for release 6, first phrased as "Kategorien ausschalten": with more libraries (3D printing) some will never be used, so they should be hideable in the settings. Clarified: per person in the normal user settings, reversible, and it is about the libraries (sewing, crochet, knitting, 3D printing), not the categories inside them.

**2026-12-14:** User: yes, patterns of a hidden library also disappear from "Alle" and the search.
