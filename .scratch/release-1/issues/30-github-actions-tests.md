# 30: GitHub Actions: Tests vor dem Merge

**What to build:** Bei jedem Pull Request und jedem Push auf `main` laufen auf GitHub automatisch der Code-Stil-Check und die Tests. In `main` lässt sich nur noch über einen Pull Request mergen, dessen Prüfung grün ist.

**Blocked by:** –

**Priority:** next (vor 27, 28 und 29 umsetzen, Wunsch des Users vom 2026-12-08)

**Status:** ready-for-agent

- [x] Workflow `.github/workflows/tests.yml`: läuft bei `pull_request` und `push` auf `main`
- [x] PHP 8.4 mit den Erweiterungen aus der README (pdo_sqlite, mbstring, xml, intl, fileinfo, imagick) und Ghostscript, damit auch die Thumbnail-Tests laufen
- [x] Schritte: `composer install`, `./vendor/bin/pint --test`, `php artisan test`, `npm ci && npm run build` (fängt einen kaputten Frontend-Build ab)
- [x] Composer- und npm-Cache, damit ein Lauf schnell bleibt
- [x] Ein klar benannter Job, der als Pflicht-Check gewählt werden kann
- [x] README (EN + DE), Abschnitt Entwicklung: kurzer Hinweis auf die Prüfung und den Ablauf über Pull Requests
- [x] Anleitung für den User: Ruleset für `main` auf GitHub einrichten (Pull Request nötig, Status-Check muss grün sein, kein Force-Push). Das stellt der User selbst ein.
- [x] Erster Pull Request mit grünem Lauf

## Comments

**2026-12-08:** Idea of the user: "github action pipelines die einen merge erst erlauben wenn die tests grün sind".

Notes:
- With GitHub Free, rulesets and branch protection only take effect in public repos. While the repo is private the workflow runs and reports, but does not block merges.
- Tests need no Vite build (TestCase calls withoutVite()), but Imagick and Ghostscript are needed for the thumbnail and PDF tests.
- The rule "no external requests" applies to the running app, not to CI.
- Never put real patterns or secrets into the workflow; the tests generate dummy PDFs.

**2026-12-08:** First CI run failed: composer.lock (Symfony 8.2, Pest 5, PHPUnit 13) needs PHP >= 8.4.1, but the workflow used 8.3. User decision: raise the minimum to PHP 8.4 everywhere (composer.json, workflow, README, CLAUDE.md, SPEC).
