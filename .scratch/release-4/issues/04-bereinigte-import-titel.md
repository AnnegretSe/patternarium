# 04: Bereinigte Import-Titel

**What to build:** Beim Import wird der Titel aus Datei- oder Ordnernamen gleich bereinigt (Artikelnummern, Sprachwörter, Kopie-Zusätze weg), und zusammengeschriebene Wörter werden vor der Schlüsselwort-Erkennung getrennt. Der Originalname bleibt sichtbar und wählbar (SPEC: „Release 4: Import Stricken und Häkeln“).

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] CamelCase trennen vor dem Schlüsselwort-Vergleich und für den Titel: an Wechseln klein → groß und Buchstabe → Ziffer (`AnleitungSockenwunder1` → „Anleitung Sockenwunder 1“; Umlaute beachten)
- [ ] Import-Titel bereinigen wie die Titelvorschläge (Release 2: Großbuchstaben-Wörter normal, Füllwörter/Schlüsselwörter weg), dazu neu: Artikelnummer-Block am Anfang (Ziffern und Bindestriche, z. B. `1000-ABCD-465-D__`), `_` → Leerzeichen, Sprachwörter aus Ticket 01 samt vorangehendem „in“, `-min`, `last version`, `final`, `v2`, Kopie-Zusatz `(1)`; Zahlen im Titel bleiben
- [ ] Wortlisten in `config/import.php` (`title_stopwords`)
- [ ] Vorschau: Originalname sichtbar und als Titel wählbar
- [ ] Beispiele (als Tests mit erfundenen Namen): `1000-ABCD-465-D__Wiesental_Strickjacke_mit_Kapuze` → „Wiesental Strickjacke mit Kapuze“; `Musterwort deutsch.-min` → „Musterwort“; `MUSTERWORT-in-english-last-version(1)` → „Musterwort“; `Nordlicht - Cardigan (1)` → „Nordlicht - Cardigan“; `AnleitungSockenwunder1` → „Sockenwunder 1“
- [ ] Wird der Titel leer, bleibt der Originalname
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments

**2026-12-13:** Planned with the user after running real knitting/crochet downloads (local only, `examples/haekeln_stricken`, never committed) through the import planner: 4 downloads became 7 patterns in 5 categories. Release 4 = these import fixes; embroidery moved to release 5. In tickets and tests use invented shop and pattern names only.

**2026-12-13:** Decision of the user (titles): clean the import title right away, original name visible and selectable; CamelCase split before keyword matching.
