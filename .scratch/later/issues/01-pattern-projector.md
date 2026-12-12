# 01: Beamer- und A0-Dateien mit Pattern Projector öffnen

**What to build:** Auf der Detailseite steht bei Beamer- und A0-Dateien ein Link „Mit Pattern Projector öffnen“. Pattern Projector (https://www.patternprojector.com, MIT-Lizenz, läuft im Browser) projiziert PDF-Schnittbögen maßstabsgetreu mit dem Beamer.

**Blocked by:** –

**Status:** needs-info (später vielleicht; erst ansehen, wie die angekündigte neue Version von Pattern Projector aussieht)

- [ ] Prüfen, ob die neue Version von Pattern Projector eine Datei per Link öffnen kann (Datei-Adresse als Parameter, CORS)
- [ ] Mit dem User den Weg wählen (siehe unten)
- [ ] Adresse von Pattern Projector einstellbar (öffentlich oder eigene Installation); Link nur bei Beamer- und A0-PDFs
- [ ] Keine externen Anfragen durch die App selbst: nur ein Link, den der User anklickt

Mögliche Wege:
1. **Nur ein Link:** öffnet Pattern Projector in einem neuen Tab; der User lädt die Datei herunter und wählt sie dort aus. Schnell gebaut.
2. **Direkt mit der Datei:** nur wenn Pattern Projector eine Datei-Adresse im Link annimmt; unser Server müsste die Datei dafür per CORS freigeben.
3. **Selbst mitbetreiben:** Pattern Projector als eigener Dienst im Docker Compose (braucht einen Node-Server); alles bleibt im eigenen Netz, aber fremder Code muss mitgepflegt werden.

## Comments

**2026-12-08:** Idea of the user: open projector and A0 files with Pattern Projector, or add a link on the detail page. Planned as "maybe later" because the project announced a complete rewrite (public repo is in maintenance mode, new version in a private repo).

Findings 2026-12-08 (project website and GitHub README; the loading code itself was not read): files are loaded via "Open file" only; no documented way to open the app with a file preloaded; PDF only; MIT license; Next.js app that needs a Node server; the package list includes Vercel analytics packages, so a self-hosted copy would need checking against the "no external requests" rule.
