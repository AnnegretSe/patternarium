# 01: Titelvorschlag aus der Anleitungs-PDF

**What to build:** Die App schlägt einen Titel vor, den sie aus der Anleitung liest: PDF-Titel aus den Metadaten und Text der ersten Seite der Datei, die als Anleitung (oder kombiniert) erkannt ist. Der Vorschlag wird mit einem Klick übernommen, nie automatisch (SPEC: Nacharbeiten, „Phase 2 – Titelvorschlag“).

**Blocked by:** –

**Status:** needs-triage

- [ ] Vorschlag aus der Anleitungs-PDF ermitteln (Metadaten-Titel, sonst erste Seite); ohne Anleitung kein Vorschlag
- [ ] „Nacharbeiten“: beim Hinweis `cryptic_title` den Vorschlag mit „Übernehmen“ zeigen
- [ ] Formular „Bearbeiten“: bei jedem Muster „Titel laut Anleitung: …“ mit „Übernehmen“, wenn der Vorschlag vom Titel abweicht
- [ ] Kacheln zeigen weiterhin nur den Titel
- [ ] Mit echten Dateien prüfen, wie gut die Vorschläge sind (nur lokal, nie committen)
- [ ] Tests mit Dummy-PDFs (Metadaten-Titel, Text auf Seite 1)

## Comments

**2026-12-08:** Idea of the user while testing ticket 28: take the title from the PDF once it is clear which file is the instructions. Already planned for release 2 as "Titelvorschläge aus PDF-Inhalt"; the user added where it shows: in "Nacharbeiten" and in the edit form ("bei den Hinweisen bzw. dem Bearbeiten"), but tiles show only the title. SPEC (DE + EN) updated accordingly.
