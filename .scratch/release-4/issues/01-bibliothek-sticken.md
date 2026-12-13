# 01: Bibliothek „Sticken“

**What to build:** Eine fünfte Bibliothek `embroidery` für Maschinenstickerei: anlegen, bearbeiten, hochladen und ansehen wie in den anderen Bibliotheken, mit den neuen Dateiarten, dem Feld „Variante“ und dem Steckbrief Sticken (SPEC: Datenmodell, „Release 4: Sticken“). Größen, Rahmen, Vorschau, Import und Filter folgen in den nächsten Tickets.

**Blocked by:** –

**Status:** ready-for-agent

- [ ] `craft` um `embroidery` erweitern: Umschalter (nach Plotten), Icon Stickrahmen, Sprachdateien DE + EN; „sticken“/„embroidery“ in `title_stopwords`
- [ ] `content_type` um `embroidery` (Stickdatei), `color_info` (Farbinfo) und `other` (Sonstiges) erweitern; in Sticken nur Stickdatei, Anleitung, Farbinfo, Sonstiges wählbar; Papierformat und Ebenen ausgeblendet; Format aus der Endung als Badge
- [ ] `config/import.php`: `embroidery_extensions` (DST, PES, PEC, JEF, EXP, VP3, HUS, XXX, SEW, CSD, ART, DGT …) und `supported_extensions` für Sticken (Stickformate, PDF, PNG, JPG, BMP, INF, SVG); Upload und Eingang nehmen sie an
- [ ] Migration: `pattern_files.variant` (nullable), `patterns.stabilizer` (nullable)
- [ ] Feld „Variante“ je Stickdatei im Formular „Anlegen“/„Bearbeiten“ (ohne Werte unsichtbar); einfache Dateiliste gruppiert nach Variante, bis Ticket 04 die richtige Gruppierung bringt
- [ ] Steckbrief Sticken: Stickgrund (`fabric_recommendation`, Bezeichnung „Stickgrund“), Vlies (`stabilizer`), Garn (`yarn`), Zubehör, Nutzung / Lizenz
- [ ] Keine Schwierigkeit in Sticken (Formular, Detailseite, Liste, Filter; Werte bleiben gespeichert)
- [ ] Vordefinierte Kategorien Sticken (Anlässe, Motive inkl. Alphabete) und Technik-Tags (Applikation, In-the-Hoop, Freistehende Spitze, Linienstickerei, Kreuzstich, Doodle) per Migration mit festen Keys; ein eigener Tag gleichen Namens wird zum vordefinierten
- [ ] BMP als Bild (Cover) zulassen; Kachelbild: Cover → mitgeliefertes Bild → PDF-Vorschau → Platzhalter (gerenderte Vorschau folgt in Ticket 06)
- [ ] Bibliothek wechseln: unpassende Eigenschaften bleiben gespeichert, ausgeblendet; Hinweis-Regeln prüfen (PDF-spezifische Regeln nicht für Stickdateien)
- [ ] Stickdateien nur als Download (`Content-Disposition: attachment`, `nosniff`, `sandbox`)
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen; Tests nur mit erzeugten Dummy-Dateien (keine echten Stickdateien committen)

## Comments

**2026-12-08:** Decision of the user: "lass uns die Stickmuster lieber als komplett eigenen Release bauen, es hat ja ein paar mehr Eigenheiten." Plotting stays in release 3.

**2026-12-13:** Planning started. Looked at the examples in `examples/Sticken` (not committed): one motif often comes in 10–11 machine formats × up to 10 sizes (100+ files), sizes as folders (`2.5/`) or in the filename (`3.6 x 3.2`), variants of a motif (`_nurKonturen`, `_50P`), worksheet PDF, preview PNG/JPG/BMP, `.INF` colour info, ZIP duplicates. DST headers carry stitch count, colour changes and extents. Decision of the user: their W6 embroidery unit needs DST, but the app is public and must work for any machine and format — so the machine format must not be hard-coded.

**2026-12-13:** Decision of the user: import keeps all files of every machine format (nothing is lost). The detail page gets a format filter offering the common formats (DST, PES, JEF, …), so the view stays small.

**2026-12-13:** Decision of the user (detail page default):
- New personal setting "Meine Stickformate" (stored like theme/colour mode: per person with login, else in the browser). If set, the detail page is pre-filtered to these formats; one click shows all.
- No setting and at most 20 machine files: show everything.
- No setting and more than 20 machine files: machine files collapsed, with a note ("110 embroidery files in 10 sizes and 11 formats, hidden because of the amount; choose a format or show all"), the format filter, and a link to set "Meine Stickformate" in the settings.
- Previews, worksheets/instructions (PDF) and colour info are always visible; only machine files are counted and hidden.
- The threshold (20) lives in a config file.

**2026-12-13:** Decision of the user (sizes): width × height are read from the embroidery file itself (headers; DST, PES, JEF reliably, other formats where possible; locally, no external services), falling back to guessing from folder/file names (`2.5/`, `4.8 x 4.2`). Stored in mm; shown as "122 × 107 mm (4.8 × 4.2″)". Size variants are grouped by the measured size, not by folder names. Stitch count and colour changes are read from the same header.

**2026-12-13:** Decision of the user (hoops): new personal setting "Meine Stickrahmen" (stored like "Meine Stickformate"); the user's own hoop is 130 × 200 mm. Offer common standard hoops as presets (in config, without brand names: 100 × 100, 130 × 180, 130 × 200, 160 × 260, 200 × 200, 200 × 300, 240 × 360 mm) plus custom sizes. Detail page marks each size "fits hoop …" / "too large"; library filter "fits my hoops" (at least one size fits). A motif fits if it fits in either orientation (rotated by 90°).

**2026-12-13:** Decision of the user (variants): one pattern with variants. Each embroidery file gets a "variant" field (suggested from the filename, e.g. `_nurKonturen`, `_50P`; editable). The detail page groups by variant → size → format, each variant with its own preview image. No variants detected → field empty and hidden.

**2026-12-13:** Decision of the user (ZIPs): ZIP files are skipped during import and shown as "skipped (ZIP)" in the preview. ZIP import comes later (`.scratch/later/issues/03-zip-import.md`).

**2026-12-13:** Decision of the user (previews): supplied images (PNG/JPG/BMP in the folder; worksheet PDF thumbnail as before) come first. Only where no image is supplied does the app render its own preview from the stitch data (locally with Imagick; DST, PES, JEF first; DST without thread colours uses default colours per colour change, or colours from an `.INF`/PES file of the same motif). Applied per variant: a variant with its own image uses it, otherwise it gets a rendered one.

**2026-12-13:** Decision of the user (categories, tags, difficulty):
- Predefined categories in embroidery: Anlässe · Occasions (Weihnachten, Ostern, Geburtstag, Hochzeit, Halloween, Taufe & Geburt, Schulanfang) and Motive · Motifs (Tiere, Pflanzen & Blumen, Sprüche & Schriftzüge, Muster & Ornamente, Kinder, new: Alphabete · Alphabets).
- Technique as predefined tags (shared across libraries): Applikation · Appliqué, In-the-Hoop (ITH) · In-the-hoop, Freistehende Spitze · Free-standing lace, Linienstickerei (Redwork) · Redwork, Kreuzstich · Cross stitch, Doodle · Doodle. Custom tags stay possible as everywhere.
- No difficulty in embroidery (machine embroidery), and remove it from plotting as well. As with other fields that do not fit a library: hidden in UI and filters, stored values are kept.

**2026-12-13:** Decision of the user (colours): the number of colours is read from the embroidery file (DST colour changes/stops, PES/JEF colour tables) together with size and stitch count. Detail page shows it per size/variant ("einfarbig" / "4 Farben"); tile and list show a small single-colour / multi-colour mark; the embroidery library gets a filter single-colour / multi-colour (multi-select, like status). Because DST stops are not always colour changes (e.g. appliqué steps), the edit form allows a manual override: automatic / single-colour / multi-colour.

**2026-12-13:** Hand embroidery moved to `.scratch/later/issues/04-handstickerei.md`. For release 4: machine-only fields (formats, hoops, stitch count) appear only when the pattern has machine files, so hand embroidery can later live in this library or in its own.

**2026-12-13:** Decision of the user (Steckbrief embroidery, all free text, not filterable): Stickgrund (`fabric_recommendation`, labelled "Stickgrund" in embroidery), Vlies (new `stabilizer`), Garn (`yarn`), Zubehör (`notions`), Nutzung / Lizenz (`usage_license`). Size, stitch count and colours come from the files and are not part of the Steckbrief.

**2026-12-13:** Decision of the user (download): single file via its format badge as before. A "Download" button above the file list packs exactly what the format filter currently shows into a ZIP (built locally; not the ZIP import); without filter everything. Filenames inside the ZIP get the size appended (e.g. `rose-monochrome_127x115mm.dst`), because size folders often hold identically named files.

**2026-12-13:** Decision of the user (import rules, embroidery library):
1. Subfolders named like a size (`2.5`, `4x4`, `10x10`, `100x100mm`, `5x7 inch`) or like a machine format (`DST`, `PES`, …) make the folder above one pattern, not a category.
2. Wrapper folders (exactly one subfolder and nothing else) are skipped, not a category; the title comes from the nicer name (the one with spaces).
3. A folder with embroidery files is one pattern (like a folder with a motif in plotting); a single embroidery file directly in a category folder is a pattern with one file.
4. File kinds: machine formats (DST, PES, JEF, EXP, VP3, HUS, XXX, SEW, CSD, ART, DGT, PEC, …; list in `config/import.php`) → embroidery file; PDF → instructions/worksheet (keywords werkblatt, arbeitsblatt, worksheet, farbtabelle, color chart); PNG/JPG/BMP → image; `.INF` → colour info (kept); SVG → other file (kept); unknown extensions (e.g. `._kleinsvg`) → skipped.
5. Variant suggestion: the part of the filename after the motif name (`_nurKonturen`, `_50P`); a size in the name (`4.8 x 4.2`) is not a variant.

**2026-12-13:** Decision of the user (library view): "Sticken · Embroidery", icon embroidery hoop, placed after plotting in the switcher. Filters in embroidery: format (has DST / has PES …, multi-select), "fits my hoops" (only when hoops are set), single-colour / multi-colour, plus category, tag, manufacturer, status. Tile as usual plus the single-/multi-colour mark. Full-text search also covers the filenames of embroidery files (like motifs in plotting).
