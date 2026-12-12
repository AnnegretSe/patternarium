# 01: Datenexport und -import

**What to build:** Die ganze Sammlung lässt sich als eine ZIP-Datei exportieren und in eine leere Installation importieren, z. B. vom Testsystem in die echte Docker-Installation oder als Backup (SPEC: „Daten exportieren, importieren und sichern“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Export als ZIP: SQLite-Datenbank (konsistente Kopie, z. B. `VACUUM INTO`), `storage/app/patterns/**`, Info-Datei (`manifest.json`: App-Version, Migrationsstand, Datum, Anzahl Muster). Läuft als Queue-Job; die ZIP landet in einem nicht öffentlichen Ordner und wird nur über einen Controller ausgeliefert
- [ ] Import nur in eine leere Installation (keine Muster, keine eigenen Kategorien/Tags/Hersteller); prüft die Info-Datei, spielt Datenbank und Dateien ein, führt danach die Migrationen aus (älterer Export → neuere Version). Läuft als Queue-Job; bei Fehler bleibt die Installation leer und unverändert
- [ ] Einstellungen → Bereich „Daten“: „Exportieren“ (Fortschritt, danach Download-Link), „Importieren“ nur sichtbar, wenn die Installation leer ist (stückweiser Upload wie beim Muster-Upload, Rückfrage)
- [ ] Kommandos `php artisan collection:export {path?}` und `php artisan collection:import {path}` (ohne Browser, für große Sammlungen und Docker-Volumes)
- [ ] Bei aktivem Login nur für die verwaltende Person (Einstellungsbereich und Routen)
- [ ] Alte Export-ZIPs aufräumen (z. B. nach dem Download bzw. nach 24 h)
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] README „Deine Daten“: Umzug per Export/Import beschreiben (manueller Weg bleibt als Alternative)
- [ ] Tests mit Dummy-PDFs: Export → Import in leere DB ergibt dieselben Muster, Dateien, Kategorien, Tags, Hersteller, Kommentare, Personen, Status; Import in nicht leere Installation wird abgelehnt; Zugriff nur für die verwaltende Person

## Comments

**2026-12-08:** Wish of the user while working on ticket 28 (release 1): "eine Möglichkeit für einen schönen Datenexport/-import, damit ich z. B. meine jetzt beim Testen gepflegten Daten in der echten selbst gehosteten Variante nutzen kann." Planned for release 3.

**2026-12-12:** Planned with the user: purpose is moving and backup (always the whole collection, import only into an empty installation; merging is out of scope). Settings section "Daten" plus artisan commands. Automatic backup is ticket 05.
