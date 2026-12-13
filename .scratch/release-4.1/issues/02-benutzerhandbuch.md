# 02: Kleine Benutzer-Doku

**What to build:** Eine kurze Anleitung für Nutzerinnen und Nutzer: wo man was findet und einstellt (Bibliotheken, Muster anlegen, Ordner-Import und seine Regeln, Eingang, Nacharbeiten, Filter und Suche, Einstellungen wie Design, Farbmodus, Sprache, Personen/Login, Kategorien, Tags, Hersteller, Datenexport/-import und automatische Sicherung). Mit Screenshots aus Ticket 01. Zwischenrelease 4.1.0.

**Blocked by:** 01 (Screenshots)

**Status:** needs-triage

- [ ] Beides: Markdown im Repo (`docs/user-guide.md` + `docs/user-guide.de.md`, verlinkt aus beiden READMEs) und eine Hilfe-Seite in der App (Link in der Kopfleiste oder in den Einstellungen)
- [ ] Eine Quelle für beides prüfen: die App rendert dieselben Markdown-Dateien (z. B. `Str::markdown`, Screenshots über einen Controller), statt den Text doppelt zu pflegen; mit CLAUDE.md-Regel „alle UI-Texte über Sprachdateien“ abstimmen (Hilfe-Text als eigene Sprach-Ressource je Sprache)
- [ ] Gliederung nach Aufgaben („Ein Muster anlegen“, „Einen Ordner importieren“, „Wo stelle ich … ein?“), kurz und mit Screenshots
- [ ] Deutsch und Englisch
- [ ] Import-Regeln verständlich erklären (Ordner, Dateinamen-Schlüsselwörter, was übersprungen wird) und auf `config/import.php` für Anpassungen verweisen
- [ ] Bei neuen Releases mitpflegen (Hinweis in CLAUDE.md: Benutzer-Doku zusammen mit der SPEC nachziehen)

## Comments

**2026-12-13:** Wish of the user: "passend dazu vielleicht eine Art kleine User-Doku, wo man welche Einstellungen findet" — together with the README screenshots in release 4.1.0.

**2026-12-13:** Decision of the user: both — Markdown in the repo and a help page in the app. Proposal to settle at triage: one source (the app renders the same Markdown files per language).
