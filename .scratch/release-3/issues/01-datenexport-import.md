# 01: Datenexport und -import

**What to build:** Die ganze Sammlung lässt sich bequem aus einer Installation exportieren und in eine andere importieren, z. B. vom Testsystem in die echte selbst gehostete Installation (Docker). Ein Export enthält Muster mit allen Dateien, Bildern, Kategorien, Tags, Herstellern, Kommentaren und Hinweisen.

**Blocked by:** –

**Status:** needs-triage

- [ ] Vor der Umsetzung mit dem User klären: Format (z. B. ein ZIP), Bedienung (Einstellungen oder Kommando), Verhalten beim Import in eine Installation, die schon Muster hat (ersetzen, ergänzen, Dubletten)
- [ ] Export und Import
- [ ] SPEC (DE + EN) und README ergänzen

## Comments

**2026-12-08:** Wish of the user while working on ticket 28 (release 1): "eine Möglichkeit für einen schönen Datenexport/-import, damit ich z. B. meine jetzt beim Testen gepflegten Daten in der echten selbst gehosteten Variante nutzen kann." Planned for release 3.

Note: Until then the README's "Your data" section already describes a manual move: copy the SQLite database and the storage/app/patterns folder (with Docker: the two volumes) together.
