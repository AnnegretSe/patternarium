# 26: Veröffentlichung auf GitHub vorbereiten

**What to build:** Das Repo kann öffentlich auf GitHub stehen: Die Oberfläche gibt es vollständig auf Englisch und lässt sich umschalten, die README liegt auf Englisch und Deutsch vor, und eine Lizenz regelt die Nutzung. Es sind keine echten Schnittmuster und keine privaten Daten im Repo.

**Blocked by:** 21 (Import-Vorschau bearbeiten), 23 (Betrieb mit Docker Compose)

**Status:** needs-triage

- [ ] Englische Oberfläche vollständig (alle Sprachdateien in lang/en, keine fehlenden Schlüssel; Test vergleicht die Schlüssel von de und en)
- [ ] Sprache umschaltbar (Einstellungen), gemerkt wie das Theme
- [ ] README.md (englisch) aktuell, README.de.md (deutsch) neu
- [x] Lizenz gewählt und als LICENSE-Datei abgelegt
- [ ] Prüfung vor dem Veröffentlichen: keine echten Muster (examples/ bleibt ignoriert), keine .env, keine persönlichen Daten in Git-Historie, Seeds und Testdaten

## Comments

**2026-12-07:** Moved from release 2 to release 1 at the user's request (SPEC: Phasen, phase 5). Optional login stays in release 2. Which licence is a decision for the user (needs-triage).

**2026-12-07:** The user removed a protected third-party product name from the spec (no trademarks in the repo). Older commits of docs/SPEC.md and docs/SPEC.en.md still contain it: before publishing, rewrite the history or publish a fresh history (decision for the user).

**2026-12-08 (decisions):** Licence: MIT, copyright holder "AnnegretSe" (GitHub name). Real brand and pattern names are replaced by invented ones everywhere (Nadelwerk, Stichwerk, Fadenmaß, Wilma, Frieda, GRETA; shop file numbers made up). Do not use real brand or pattern names in code, tests, docs or tickets.

**2026-12-08 (check of all 28 commits):** never committed: PDFs, images, databases, .env, examples/, .claude files. No real name, private e-mail, home paths or IPs; all commits by AnnegretSe with the GitHub noreply address; only e-mail in code is hello@example.com. Remaining issue: the old commits still contain real brand, shop and pattern names (in old SPEC versions, tests, tickets) → history must be rewritten or replaced before going public.
