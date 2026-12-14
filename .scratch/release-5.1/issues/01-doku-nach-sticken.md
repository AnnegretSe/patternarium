# 01: Doku, READMEs und Screenshots nach Release 5

**What to build:** Zwischenrelease 5.1.0 nach Release 5 (Sticken), wie 4.1 nach Release 4: Benutzer-Doku (`docs/user-guide.md` + `docs/user-guide.de.md`), beide READMEs und die Screenshots auf den Stand nach Release 5 bringen. Alles zweisprachig (Deutsch und Englisch).

**Blocked by:** release-5 (alle Tickets in `.scratch/release-5/issues/`)

**Status:** needs-triage

- [ ] Demo-Sammlung (`database/seeders/DemoSeeder.php`): Bibliothek Sticken mit erfundenen Stickmustern (lustige Titel wie bisher), Stickdateien aus einem Generator (keine echten Dateien), mehrere Formate, Größen und Varianten, „Meine Stickformate“ und „Meine Stickrahmen“ gesetzt
- [ ] Screenshots (`npm run screenshots`): Motive für Sticken ergänzen (Bibliothek Sticken, Detailseite mit Formatfilter und Rahmen-Markierung, Einstellungen mit Stickformaten und Stickrahmen; mit dem User klären, was in die README kommt), alle Bilder neu erzeugen
- [ ] Benutzer-Doku DE + EN: Sticken in den passenden Kapiteln (Anlegen, Import, Finden, Detailseite, Einstellungen), plus was sich sonst in Release 5 geändert hat (z. B. Plotten ohne Schwierigkeit)
- [ ] README.md + README.de.md: Stand, Funktionen, ggf. Screenshot-Auswahl
- [ ] Prüfen, ob Doku und READMEs noch zu App und SPEC passen (Menünamen aus `lang/`, Befehle, Konfiguration)
- [ ] Tests grün (u. a. Hilfe-Seite rendert beide Sprachen, alle Screenshots der Doku existieren)

## Comments

**2026-12-14:** Wish of the user: plan an interim release 5.1 for updating the documentation after release 5, like release 4.1 after release 4.
