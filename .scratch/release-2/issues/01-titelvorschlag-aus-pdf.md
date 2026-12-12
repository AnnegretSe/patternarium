# 01: Titelvorschläge aus der Anleitungs-PDF

**What to build:** Die App liest aus der Anleitung mehrere Titelvorschläge und zeigt sie als Auswahlknöpfe unter dem Titelfeld. Ein Klick hängt einen Vorschlag an den Titel an. So entsteht z. B. mit zwei Klicks „Raglanshirt Lindgard“ (SPEC: Nacharbeiten, „Phase 2 – Titelvorschlag“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Quelle: erste Datei mit Inhalt Anleitung, sonst erste Kombi-PDF; Schnittbögen und Strickschriften nie; keine Anleitung = keine Vorschläge
- [ ] Kandidaten (höchstens 4, ohne Doppelte, Reihenfolge nach Gewicht):
  - die größten Textstücke von Seite 1 nach Schriftgröße (Seite 2, wenn Seite 1 keinen Text hat)
  - der Metadaten-Titel, wenn plausibel (kein Pfad, kein Programmname wie `.cdr`, „PowerPoint“, „Microsoft Word“, nicht gleich dem Dateinamen)
  - der bereinigte Dateiname der Anleitung (bekannte Schlüsselwörter aus config/import.php fallen weg, z. B. `LindgardFullGuide.pdf` → „Lindgard“)
- [ ] Bereinigung: Wörter in reinen Großbuchstaben normal schreiben (Abkürzungen bis drei Zeichen bleiben), angehängte Artikelnummern entfernen („Faltenrock480213“ → „Faltenrock“), Füllwörter entfernen (Liste `title_filler_words` in config/import.php, Deutsch und Englisch, z. B. Schnittmuster, Nähanleitung, Anleitung, Pattern, Sewing pattern), kryptische Kandidaten (`CrypticTitle::isCryptic`) verwerfen
- [ ] Einmal beim Hinzufügen einer PDF im Hintergrund auslesen (Queue, wie die Vorschaubilder) und speichern (z. B. JSON an `pattern_files`); bei geändertem Inhaltstyp neu bestimmen
- [ ] Kommando, das die Vorschläge aller bestehenden Muster nachträglich ausliest (wie `patterns:thumbnails`)
- [ ] „Anlegen“: nach dem Hochladen einer Anleitung erscheinen die Vorschläge unter dem Titelfeld (ggf. synchron aus der hochgeladenen Datei, weil sie noch keinem Muster gehört)
- [ ] „Bearbeiten“: Vorschläge unter dem Titelfeld, außer der Titel entspricht schon einem Vorschlag
- [ ] „Nacharbeiten“: beim Hinweis `cryptic_title` die Vorschläge mit Übernehmen
- [ ] Klick hängt an (mit Leerzeichen); ein leerer oder kryptischer Titel wird ersetzt; gespeichert wird erst mit „Speichern“ (in Nacharbeiten: Übernehmen speichert direkt, weil es dort kein Formular gibt)
- [ ] Kacheln zeigen weiterhin nur den Titel
- [ ] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [ ] Tests mit Dummy-PDFs (großer Titeltext auf Seite 1, leere Seite 1, Metadaten-Titel plausibel und unbrauchbar, Dateiname, Bereinigung, alle drei Stellen); echte Dateien nur lokal prüfen, nie committen, keine echten Marken- oder Musternamen in Code, Tests oder Tickets

## Comments

**2026-12-08:** Idea of the user while testing ticket 28: take the title from the PDF once it is clear which file is the instructions.

**2026-12-12 (interview T1–T4):** A check of the local example PDFs showed that metadata titles are almost always useless: internal paths, program names like `.cdr` or "PowerPoint-Präsentation", or the filename. The pattern name does appear on page 1, usually as the largest text but surrounded by other text. Pattern sheets contain only piece labels. Decisions:
- show several suggestions to choose from, not a single one
- three places: create, edit and Nacharbeiten; not the import preview or the inbox (too slow)
- a click appends to the title, to support the user's "type + name" titles
- normalise all-caps words and strip article numbers and filler words
- source is the instructions file, without OCR
- extract in the background on upload and store the result
- a command reads existing patterns afterwards
