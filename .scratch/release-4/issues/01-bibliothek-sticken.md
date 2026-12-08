# 01: Bibliothek „Sticken“ (Release 4, noch zu planen)

**What to build:** Eine eigene Bibliothek `embroidery` für Stickmuster, als eigenes Release, weil Stickdateien viele Eigenheiten haben. Dieses Ticket hält die bekannten Punkte fest; vor der Umsetzung wird Release 4 mit dem User eigens geplant und in mehrere Tickets zerlegt.

**Blocked by:** Release 3 (Dateiformat als Eigenschaft, Muster ohne PDF)

**Status:** needs-info

Bekannte Eigenheiten:
- Viele Maschinenformate je nach Hersteller der Stickmaschine (z. B. PES, DST, JEF, VP3, EXP, HUS, XXX); ein Motiv kommt oft in mehreren Formaten.
- Oft mehrere Rahmengrößen pro Motiv (z. B. 10×10 cm, 13×18 cm) → Feld für die Größenvariante in `pattern_files`.
- Häufig dabei: Farbtabelle bzw. Stichplan als PDF, Vorschaubild als JPG/PNG, manchmal eine Anleitung.
- Vorschaubilder aus Stickdateien brauchen eigene Konverter, die lokal laufen (keine externen Dienste); bis dahin dient ein mitgeliefertes Bild als Cover.
- Mögliche Filter: Format, Rahmengröße, evtl. Stichzahl und Farbanzahl.

- [ ] Release 4 mit dem User planen (eine Frage nach der anderen) und in Tickets zerlegen

## Comments

**2026-12-08:** Decision of the user: "lass uns die Stickmuster lieber als komplett eigenen Release bauen, es hat ja ein paar mehr Eigenheiten." Plotting stays in release 3.
