# 24: Datei-Eigenschaften aus der PDF selbst erkennen

**What to build:** Wenn der Dateiname nichts über Format oder Ebenen verrät, schaut die App in die PDF: Aus der Seitengröße schlägt sie das Format vor, aus Ebenen mit Größennamen „hat Ebenen“. So ist z. B. ein Schnittbogen mit Größen-Ebenen 34–54 gleich richtig markiert.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen)

**Status:** done

- [x] Format aus der Seitengröße: Plotterrolle/A0 (Breite ≈ 84,1 cm), Beamer (eine sehr große Seite), A4 und US-Letter am Seitenverhältnis (auch bei beschnittenen Seiten)
- [x] Ebenen erkennen, wenn mehrere Ebenen wie Größen heißen (z. B. 34, 36 … oder XS–XL); nichtssagende Namen wie „Layer1“, „Ebene 1“ oder „019“ zählen nicht
- [x] Dateiname hat Vorrang; PDF-Erkennung nur, wo der Name nichts sagt; Ergebnis bleibt änderbar
- [x] Läuft nicht im Request, wenn es langsam ist (Queue wie das Vorschaubild)
- [x] Tests mit Dummy-PDFs (Seitengröße und Ebenen wählbar)

## Comments

**2026-12-07:** Entstanden aus der Analyse echter Beispieldateien (lokal in examples/, nicht im Repo). Beobachtete Seitengrößen in pt: A0-Plotterdateien 2383 × 1700 bzw. 2384 × 8873 (Rolle), Beamer 12582 × 5925, A4 539 × 785 (beschnitten), US-Letter 555 × 735 (beschnitten), A4 quer 842 × 595. Echte Größen-Ebenen: 34, 36 … 54 plus „Beschriftung“, „Rahmen“, „Seitenzahlen“, „Gitter“.

**2026-12-08 (implementation):**
- Measured on the 15 example PDFs: page size + layer names take at most 0.2 s (7.4 MB file), so it runs in the request, not in a queue. Files above `import.pdf.max_mb` (60) are not opened.
- App\Files\PdfInspector (smalot/pdfparser): format from the first page (CropBox, else MediaBox): side ≈ 2384 pt (84.1 cm ± 1.5 cm) → A0; short side larger → projector; long side ≤ 1000 pt: ratio 1.37–1.5 → A4, 1.24–1.37 → US Letter; else none. Size layers: plain numbers 10–999 (no leading zero), pairs like 98/104, letter sizes and prefixes from config/import.php (`pdf`); at least 2 distinct. All 15 examples are recognised correctly.
- FilePropertySuggester::suggest(..., $inspect) asks the PDF only when the name lacks a format or layers keyword (sewing only). The name wins. A large format from the PDF makes an unnamed file a pattern sheet (like rule 4); a small one does not influence the content.
- Form: facts read once per upload and kept in the row (`pdf`). Folder import: cached in staging (`pdf-facts.json`) like the checksums.
- SPEC (DE + EN), section Dateinamen-Regeln, updated.
