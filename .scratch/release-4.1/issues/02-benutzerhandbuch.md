# 02: Kleine Benutzer-Doku

**What to build:** Eine kurze Anleitung für Nutzerinnen und Nutzer: wo man was findet und einstellt (Bibliotheken, Muster anlegen, Ordner-Import und seine Regeln, Eingang, Nacharbeiten, Filter und Suche, Einstellungen wie Design, Farbmodus, Sprache, Personen/Login, Kategorien, Tags, Hersteller, Datenexport/-import und automatische Sicherung). Mit Screenshots aus Ticket 01. Zwischenrelease 4.1.0.

**Blocked by:** 01 (Screenshots)

**Status:** ready-for-agent

- [x] Beides: Markdown im Repo (`docs/user-guide.md` + `docs/user-guide.de.md`, verlinkt aus beiden READMEs) und eine Hilfe-Seite in der App (Link in der Kopfleiste oder in den Einstellungen)
- [x] Eine Quelle für beides prüfen: die App rendert dieselben Markdown-Dateien (z. B. `Str::markdown`, Screenshots über einen Controller), statt den Text doppelt zu pflegen; mit CLAUDE.md-Regel „alle UI-Texte über Sprachdateien“ abstimmen (Hilfe-Text als eigene Sprach-Ressource je Sprache)
- [x] Gliederung nach Aufgaben („Ein Muster anlegen“, „Einen Ordner importieren“, „Wo stelle ich … ein?“), kurz und mit Screenshots
- [x] Deutsch und Englisch
- [x] Import-Regeln verständlich erklären (Ordner, Dateinamen-Schlüsselwörter, was übersprungen wird) und auf `config/import.php` für Anpassungen verweisen
- [x] Bei neuen Releases mitpflegen (Hinweis in CLAUDE.md: Benutzer-Doku zusammen mit der SPEC nachziehen)

## Comments

**2026-12-13:** Wish of the user: "passend dazu vielleicht eine Art kleine User-Doku, wo man welche Einstellungen findet" — together with the README screenshots in release 4.1.0.

**2026-12-13:** Decision of the user: both — Markdown in the repo and a help page in the app. Proposal to settle at triage: one source (the app renders the same Markdown files per language).

**2026-12-14:** Decision of the user: one source. docs/user-guide.md (English) and docs/user-guide.de.md (German), linked from both READMEs; the app renders the same files on a help page in the UI language and serves the screenshots from docs/screenshots through a controller. The guide counts as per-language content, an exception to "all UI strings via language files" (note in CLAUDE.md); buttons and headings around it stay in lang/.

**2026-12-14:** Decision of the user: a question mark icon in the header (next to the settings gear) plus a link in the settings.

**2026-12-14:** Decision of the user: outline by task, with the ticket 01 screenshots: 1 overview (library), 2 create a pattern (pattern-edit), 3 import a folder incl. rules and config/import.php (import-preview), 4 inbox, 5 to tidy up (hints), 6 finding: search, filters, list, multi-select, shortcuts (library-list), 7 detail page (pattern-detail), 8 where do I set … (settings): design, colour mode, language, texture, categories, merging, people and login, data. Plotting has no chapter of its own; a table of contents with anchors on top. Triage done.

**2026-12-14:** Implemented on feature/r4.1-02-user-guide: docs/user-guide.md + docs/user-guide.de.md (same chapters and screenshots, checked by a test), App\Help\UserGuide renders them (CommonMark, raw HTML escaped, GitHub-style heading anchors, screenshot and language links pointed at the app), Livewire Help at /help (?language= for the other one), HelpScreenshotController serves docs/screenshots/{en,de}/*.png only. Question mark in the header, help section in the settings; SPEC (DE + EN) and CLAUDE.md updated. Screenshots regenerated (they now show the question mark).
