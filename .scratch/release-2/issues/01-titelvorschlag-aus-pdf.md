# 01: Titelvorschläge aus der Anleitungs-PDF

**What to build:** Die App liest aus der Anleitung mehrere Titelvorschläge und zeigt sie als Auswahlknöpfe unter dem Titelfeld. Ein Klick hängt einen Vorschlag an den Titel an. So entsteht z. B. mit zwei Klicks „Raglanshirt Lindgard“ (SPEC: Nacharbeiten, „Phase 2 – Titelvorschlag“).

**Blocked by:** –

**Status:** done

- [x] Quelle: erste Datei mit Inhalt Anleitung, sonst erste Kombi-PDF; Schnittbögen und Strickschriften nie; keine Anleitung = keine Vorschläge
- [x] Kandidaten (höchstens 4, ohne Doppelte, Reihenfolge nach Gewicht):
  - die größten Textstücke von Seite 1 nach Schriftgröße (Seite 2, wenn Seite 1 keinen Text hat)
  - der Metadaten-Titel, wenn plausibel (kein Pfad, kein Programmname wie `.cdr`, „PowerPoint“, „Microsoft Word“, nicht gleich dem Dateinamen)
  - der bereinigte Dateiname der Anleitung (bekannte Schlüsselwörter aus config/import.php fallen weg, z. B. `LindgardFullGuide.pdf` → „Lindgard“)
- [x] Bereinigung: Wörter in reinen Großbuchstaben normal schreiben (Abkürzungen bis drei Zeichen bleiben), angehängte Artikelnummern entfernen („Faltenrock480213“ → „Faltenrock“), Füllwörter entfernen (Liste `title_filler_words` in config/import.php, Deutsch und Englisch, z. B. Schnittmuster, Nähanleitung, Anleitung, Pattern, Sewing pattern), kryptische Kandidaten (`CrypticTitle::isCryptic`) verwerfen
- [x] Einmal beim Hinzufügen einer PDF im Hintergrund auslesen (Queue, wie die Vorschaubilder) und speichern (z. B. JSON an `pattern_files`); bei geändertem Inhaltstyp neu bestimmen
- [x] Kommando, das die Vorschläge aller bestehenden Muster nachträglich ausliest (wie `patterns:thumbnails`)
- [x] „Anlegen“: nach dem Hochladen einer Anleitung erscheinen die Vorschläge unter dem Titelfeld (ggf. synchron aus der hochgeladenen Datei, weil sie noch keinem Muster gehört)
- [x] „Bearbeiten“: Vorschläge unter dem Titelfeld, außer der Titel entspricht schon einem Vorschlag
- [x] „Nacharbeiten“: beim Hinweis `cryptic_title` die Vorschläge mit Übernehmen
- [x] Klick hängt an (mit Leerzeichen); ein leerer oder kryptischer Titel wird ersetzt; gespeichert wird erst mit „Speichern“ (in Nacharbeiten: Übernehmen speichert direkt, weil es dort kein Formular gibt)
- [x] Kacheln zeigen weiterhin nur den Titel
- [x] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests mit Dummy-PDFs (großer Titeltext auf Seite 1, leere Seite 1, Metadaten-Titel plausibel und unbrauchbar, Dateiname, Bereinigung, alle drei Stellen); echte Dateien nur lokal prüfen, nie committen, keine echten Marken- oder Musternamen in Code, Tests oder Tickets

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

**2026-12-12 (implemented):**
- **Modules:**
  - `App\Files\TitleSuggester::suggest(path, filename)` reads the PDF.
  - `App\Files\TitleSuggestions` handles the source file, queueing (`App\Jobs\ReadTitleSuggestions`), storage in `pattern_files.title_suggestions` (null = not read yet) and `apply`/`offered`.
  - The command is `patterns:title-suggestions`.
- **Font size:** derived from the text matrix and the Tf size (smalot `getDataTm` with font info).
  - Rotated text is skipped.
  - Same-size pieces on the same or the next line are joined, so two-line titles are found.
- **Filler words:** `title_filler_words` plus all filename keywords (A0, Beamer, Letter …).
- **Metadata rejects:** program names are listed in `title_metadata_rejects`.
- **Dropped candidates:** those with digits, sentence punctuation, more than 4 words or 40 characters, no capital letter, fewer than 3 characters, or that are cryptic.
- **Create form:** the newly uploaded instructions are read synchronously, once per row.
- **Edit form:** a stored source whose suggestions are still unread gets read on the next save, so old patterns fill up gradually.
- **Nacharbeiten:** "Übernehmen" saves right away.
- **Local check:** 7 real instruction files were checked locally only; nothing was committed. 6 had the right name among the suggestions:
  - 4 from the page text, including one title that is printed small, which came second
  - 1 from the filename, for an encrypted PDF
  - The file that failed has its title only as a graphic. It gets no suggestion, as intended without OCR.
