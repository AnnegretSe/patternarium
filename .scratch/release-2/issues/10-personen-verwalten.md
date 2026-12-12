# 10: Personen verwalten

**What to build:** Als verwaltende Person lege ich unter Einstellungen → Personen weitere Personen an, benenne sie um, setze ihr Passwort zurück, entferne sie oder übertrage die Verwaltung an eine andere Person. Jede Person ändert dort selbst ihren Namen und ihr Passwort (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** done

- [x] Verwaltende Person: Person anlegen (Name, Startpasswort), umbenennen, Passwort zurücksetzen
- [x] Person entfernen mit Rückfrage: ihre Statuswerte werden gelöscht, ihre Kommentare bleiben (Autor „ehemalige Person“, siehe Ticket 11)
- [x] Die verwaltende Person kann sich nicht selbst entfernen; erst die Verwaltung übertragen (mit Rückfrage), danach gilt sie als normale Person
- [x] Jede Person: eigenen Namen ändern, eigenes Passwort ändern (altes Passwort zur Bestätigung)
- [x] Andere Personen sehen die Verwaltungsfunktionen nicht und können sie auch direkt nicht ausführen (Prüfung serverseitig)
- [x] Neue Personen erscheinen als Kachel auf der Anmeldeseite
- [x] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests (Rechte, Entfernen mit Status und Kommentaren, Übertragen, eigenes Passwort)

## Comments

**2026-12-12:** Decided in the login interview: one managing person, no finer roles.

**2026-12-12 (implemented):** Two Livewire components embedded in Settings → People: `People\ManagePeople` (only for the managing person: add with start password, rename, reset password, hand over, remove; every action checks `Login::enabled()` and `is_manager` on the server, 403 otherwise) and `People\OwnAccount` (everyone: own name, own password with the current one). Non-managing people still see the plain list from ticket 09. Removing deletes the person (statuses cascade) and, with database sessions, their sessions; comments are untouched (author column comes with ticket 11). The managing person has no remove/hand-over buttons for themselves and the server refuses it. Remove and hand-over ask first (inline alertdialog). Tests in tests/Feature/ManagePeopleTest.php.
