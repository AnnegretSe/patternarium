# 05: Automatische Sicherung

**What to build:** Die App legt auf Wunsch regelmäßig selbst einen Export an und hebt die letzten N auf (SPEC: „Daten exportieren, importieren und sichern“).

**Blocked by:** 01 (Datenexport und -import)

**Status:** ready-for-agent

- [ ] Einstellungen → „Daten“: „Automatisch sichern: aus · täglich · wöchentlich“ (Standard aus) und „Aufheben: letzte N“ (Standard 2); nur für die verwaltende Person
- [ ] Laravel Scheduler startet den Export aus Ticket 01 nach `storage/app/backups`; ältere Sicherungen über N werden gelöscht
- [ ] Liste der vorhandenen Sicherungen mit Datum, Größe und Download
- [ ] Hinweis in der Oberfläche: eine Sicherung auf derselben Platte schützt nicht vor einem Plattendefekt; Ordner zusätzlich woanders hin kopieren
- [ ] Docker Compose: Scheduler im Container (`schedule:work` o. Ä.), optional eigenes Volume für `storage/app/backups`; README ergänzen
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Tests (Zeitplan aus/täglich/wöchentlich, Aufräumen der ältesten, Zugriff nur verwaltende Person)

## Comments

**2026-12-12:** Split from ticket 01 while planning with the user: optional, off by default, weekly and 2 kept as suggested defaults.
