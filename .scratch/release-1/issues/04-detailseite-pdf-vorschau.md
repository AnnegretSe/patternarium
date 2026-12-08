# 04: Detailseite mit PDF-Vorschau

**What to build:** Ein Klick auf eine Kachel öffnet die Detailseite: Titel, Bibliothek, Dateien gruppiert nach Inhalt (Anleitung, Schnittbogen, Kombi, Strick-/Häkelschrift) mit Messingschildchen für Format und Ebenen. Eine PDF kann ich direkt im Browser ansehen und jede Datei herunterladen.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen)

**Status:** done

- [x] Dateien nach Inhalt gruppiert, Format/Ebenen als Badges in Mono-Schrift
- [x] Originalname jeder Datei sichtbar; innerhalb einer Gruppe nach Originalname sortiert, damit Teile (z. B. Oberstoff/Futter, Hose/Oberteil) erkennbar untereinander stehen
- [x] pdf.js lokal eingebunden (kein CDN), öffnet PDFs aus dem Download-Controller
- [x] Nicht-PDF-Dateien nur zum Download
- [x] Tests für Gruppierung und Auslieferung

## Comments

**2026-12-07 (implementation):**
- Group order: instructions, pattern sheet, combined, chart (enum order); empty groups hidden; natural, case-insensitive sort by original name.
- PDF viewer is its own page (/files/{id}/preview) built on pdfjs-dist 6.5 (PDFViewer component): page navigation, zoom, page width / whole page, download. pdf.js is code-split and only loaded on that page.
- pdf.js runtime data (standard fonts, CMaps, ICC profiles, WASM decoders) is copied to public/vendor/pdfjs by scripts/copy-pdfjs-assets.mjs (runs with npm run build / dev); git-ignored.
- The inline route only serves files named .pdf whose first 1024 bytes contain the PDF header, with nosniff; everything else is download-only.
- Idea for later: pdf.js can switch optional content (layers), e.g. show only one size of a pattern sheet with size layers.
