# Specification: Schnittmuster-Verwaltung (pattern manager)

[Deutsch](SPEC.md) · **English** — This is a translation; if the two differ, the German version applies.

Dec 1, 2026 · @Anni

## Goal and constraints

A self-hosted web application for the desktop browser (designed for mouse, keyboard and a large screen; no phone app) that manages a private pattern collection the way Jellyfin manages a media collection: tile grid, filters, detail page, import of existing folders.

**Three libraries:** sewing, knitting and crochet, like movies and shows in Jellyfin. All share the same interface but differ in file properties and (from release 2) in metadata. Every pattern belongs to exactly one library.

- **Runs locally** (Docker on your own computer/NAS). The patterns are licensed, so files never leave the device.
- **No external services:** no CDN, no external fonts, no tracking, no telemetry. All assets are bundled.
- **One user, no login** in the first release. From release 2 an **optional login** for several people of one household (shared collection, own status), see "Login and people".
- **Possible later release on GitHub:** code, database and comments in English, UI prepared for multiple languages (German first). Real patterns never go into the repo, not even as test data.
- **Files are copied into the app's storage.** Categories live in the database; the original folders stay untouched as a backup.

## Tech stack

| Area | Choice | Reason |
| --- | --- | --- |
| Backend | PHP 8.4+, Laravel | uploads, migrations, n:m relations, queues built in |
| Database | SQLite | one file, no DB server, enough for a private collection |
| UI | Blade + Livewire (Alpine.js only for small UI details), Tailwind (built locally) | no heavy SPA, everything bundled |
| PDF preview | pdf.js (bundled locally) | view PDFs directly in the browser |
| Thumbnails | Imagick + Ghostscript | first PDF page as tile image when there is no cover |
| PDF text (phase 2) | smalot/pdfparser or pdftotext | title suggestions from metadata and first page |
| Background jobs | Laravel Queue (database driver) | thumbnails and import outside the request |
| Deployment | Docker Compose | volumes for database and file storage, like Jellyfin |
| Tests | Pest | with self-generated dummy PDFs |

## Data model

Core idea: a pattern has any number of files, and each file describes itself through three properties (content, format, layers). That way every combination fits, from a single combined PDF to a full package with A4, A0, projector and layered files.

| Table | Fields | Notes |
| --- | --- | --- |
| `patterns` | id, craft (required), title (required), manufacturer\_id (optional), cover\_image\_id (optional), notes, created\_at, updated\_at | title is the only required field |
| `manufacturers` | id, name (unique) | own table for autocomplete and filters |
| `pattern_files` | id, pattern\_id, storage\_path, original\_name, content\_type, paper\_format, has\_layers, size\_bytes, checksum\_sha256, guessed (bool) | `guessed` = properties were only guessed |
| `categories` | id, craft, parent\_id (nullable), key (nullable), name\_de, name\_en (nullable), sort\_order | nested, one tree per library, e.g. Women → Tops |
| `category_pattern` | category\_id, pattern\_id | n:m, a pattern in 1–x categories |
| `tags` | id, key (nullable), name\_de, name\_en (nullable) | for special info like collar shape |
| `pattern_tag` | pattern\_id, tag\_id | n:m |
| `comments` | id, pattern\_id, body, created\_at; from release 2 user\_id (nullable) | author from release 2; existing comments belong to the default person, comments of removed people show "former person" |
| `users` | id, name (unique), password, is\_manager, settings (JSON), remember\_token | from release 2; without login there is exactly one default person |
| `pattern_user_status` | pattern\_id, user\_id, status | from release 2; status per person, unique per pattern and person |
| `images` | id, pattern\_id, storage\_path, original\_name | several images per pattern, one is the cover |
| `inbox_files` | id, storage\_path, original\_name, size\_bytes, checksum\_sha256, created\_at | unsorted files in the inbox; when assigned to a pattern, the file is moved and the row deleted |
| `pattern_hints` | id, pattern\_id, rule, related\_pattern\_id (nullable), dismissed\_at (nullable) | hints ("Nacharbeiten"), see below |

**File property values** (as PHP enums):

- `content_type`: `instructions`, `pattern_sheet`, `combined` (instructions + pattern sheet), `chart` (knitting or crochet chart). Deliberately not `pattern`, because that already names the pattern itself (see GLOSSARY.md).
- `paper_format`: `a4`, `a0`, `us_letter`, `projector`; extensible
- `has_layers`: yes / no

**Library** (`craft`): `sewing`, `knitting`, `crochet`. For knitting and crochet the UI hides format and layers; files there count as A4 without layers. Tags and manufacturers (for knitting and crochet usually individual designers) are shared across libraries.

**Changing the library:** allowed in the edit form. After confirmation, the categories of the old library are removed (then `no_category` applies). Tags, manufacturer, images, comments and files stay; file properties that don't fit are kept but hidden (format and layers; an existing chart stays a chart, but cannot be newly chosen for sewing).

### Predefined categories and tags

On first start a seeder creates a base structure (three audiences plus Bags & Home for everything without an audience), identical for sewing, knitting and crochet. Everything is bilingual (German · English). Custom categories and tags can be added at any time; predefined ones can be renamed, moved or deleted (delete only when empty). A pattern may sit in any number of categories, e.g. a unisex shirt in Women → Tops and Men → Tops.

| Base category | Subcategories |
| --- | --- |
| Frauen · Women | Oberteile · Tops, Hosen · Trousers, Röcke · Skirts, Kleider · Dresses, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Sportbekleidung · Activewear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Männer · Men | Oberteile · Tops, Hosen · Trousers, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Sportbekleidung · Activewear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Kinder · Kids | Baby · Baby, Oberteile · Tops, Hosen · Trousers, Röcke · Skirts, Kleider · Dresses, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Taschen & Wohnen · Bags & Home | Taschen · Bags, Deko · Decor, Wohntextilien · Home textiles, Spielzeug & Amigurumi · Toys & Amigurumi |

**Predefined tags:** Unisex · Unisex, Webware · Woven fabric, Dehnbare Stoffe · Stretch fabric. Custom tags (e.g. collar shape) can be added any time.

**Bilingualism:** predefined entries have a fixed `key` and both names. Custom ones need only one name; if the other language is missing, the existing name is shown.

**Tile image:** the cover image if set. Otherwise an automatically generated thumbnail from the relevant PDF (instructions preferred, otherwise the combined PDF, otherwise the first PDF): preferably the largest embedded photo on the first two pages (usually the photo of the finished piece; small images such as logos don't count; language-independent because no text is read), otherwise the rendered first page. Otherwise a neutral placeholder.

**Release 2: metadata** (own migrations; all fields optional, decided 2026-12-12):

- **Status** (per person in `pattern_user_status`, PHP enum; no row = no status): *want to make* (`want_to_make`), *in progress* (`in_progress`), *done* (`done`). Empty = simply in the collection. No "times made" counter; that belongs in the comments.
- **Difficulty** (`difficulty`, PHP enum, nullable): *beginner* (`beginner`), *intermediate* (`intermediate`), *advanced* (`advanced`). Shown as 1–3 thread spools with the label.
- **Fact sheet** (Steckbrief): free-text fields (nullable), not filterable, single-language as entered:

| Field | Column | Sewing | Knitting | Crochet |
| --- | --- | --- | --- | --- |
| Sizes | `sizes` | ✓ | ✓ | ✓ |
| Fabric recommendation | `fabric_recommendation` | ✓ | – | – |
| Fabric requirement | `fabric_requirement` | ✓ | – | – |
| Yarn | `yarn` | – | ✓ | ✓ |
| Yarn amount | `yarn_amount` | – | ✓ | ✓ |
| Needle size (crochet: "hook size") | `needle_size` | – | ✓ | ✓ |
| Gauge | `gauge` | – | ✓ | ✓ |
| Notions (haberdashery, materials) | `notions` | ✓ | ✓ | ✓ |

Fields that do not fit the library are hidden in the UI; their content stays stored when the library changes (like format and layers). Only status and difficulty are filterable; sizes are deliberately free text (too many size systems). Metadata suggestions from the PDF text are not part of release 2 (`.scratch/later/`).

**Release 3: plotting** (decided 2026-12-12). One more library (`plotting`, icon cutting blade) for plotter files, designed for Cricut:

- **Formats:** SVG and PNG as motifs, PDF as instructions. Further formats (DXF, Silhouette) only when needed; storage and upload stay open anyway.
- **A bundle is one pattern:** a purchased set (e.g. twelve Christmas motifs) is one pattern with many files. Files with the same name and a different extension (`star.svg`, `star.png`) form **one motif** with several formats. In plotting the full-text search also covers the motif filenames.
- **File properties:** `content_type` gets the value `motif`, only in plotting; there it only has motif and instructions. The **file format** (SVG, PNG, PDF) comes from the extension and shows as a badge, no field of its own. Paper format and layers are hidden.
- **PNG or image:** in the "Files" area a PNG is a motif. In folder import and inbox a PNG becomes an image or cover if its filename contains an image keyword (e.g. mockup, preview, vorschau, cover, beispiel; list in config/import.php), otherwise a motif; switchable in the preview. JPG is always an image. A pattern can have several images.
- **Tile image:** cover, else a mockup image, else a thumbnail of the first motif. Thumbnails from SVG and PNG via the queue (Imagick); SVG is rendered without fetching external references and served so that no scripts run.
- **Detail page:** motifs as a grid of thumbnails above the file list, on a light checkerboard (transparent motifs stay visible in dark mode); click enlarges, download SVG and PNG individually there.
- **Filter:** "has SVG" / "has PNG" in the plotting library.
- **Fact sheet plotting:** dimensions (column `sizes`, labelled "Maße" in plotting), notions (`notions`) and new **usage / licence** (`usage_license`, also for sewing).
- **Predefined plotting categories:** Anlässe · Occasions (Weihnachten · Christmas, Ostern · Easter, Geburtstag · Birthday, Hochzeit · Wedding, Halloween · Halloween, Taufe & Geburt · Baptism & Birth, Schulanfang · Back to School) and Motive · Motifs (Tiere · Animals, Pflanzen & Blumen · Plants & Flowers, Sprüche & Schriftzüge · Quotes & Lettering, Muster & Ornamente · Patterns & Ornaments, Kinder · Kids). Material as **predefined tags** (across libraries): Flex & Flock · HTV, Vinyl & Aufkleber · Vinyl & Stickers, Papier & Karten · Paper & Cards, Holz · Wood.
- **Implementation (ticket 03, 2026-12-12):** Fixed keys of the categories `occasions.*` and `motifs.*` (e.g. `occasions.christmas`, `motifs.quotes_lettering`) and of the material tags `htv`, `vinyl`, `paper`, `wood`; a custom tag of the same name becomes the predefined one on update instead of a twin. Switching a PNG between motif and image is possible in the import preview and in the "Create"/"Edit" form (for new files, so also from the inbox); when the library changes there, new PNGs are sorted again by the rule (outside plotting a PNG is always an image). The full-text search looks only into files with content motif, not into the instructions. The filter is `filetype=svg|png` in the URL and matches any file with that extension. Every file download (also from the inbox) is an attachment with `Content-Security-Policy: sandbox` and `X-Content-Type-Options: nosniff`; SVG is never served inline. Until ticket 04 the motifs appear in the file list (one row per motif, formats as download badges), and the tile image comes from the cover, a PDF thumbnail or the placeholder.
- **Implementation (ticket 04, 2026-12-12):** Tile image in plotting: the cover, else the first image with an image keyword in its name (`keywords.image`, e.g. mockup), else the preview of the first motif (order as in the grid: by name), else the PDF thumbnail as before (plotting without motifs), else the placeholder; sewing, knitting and crochet are unchanged. If a motif has both formats, its preview is made from the PNG (the designer's own rendering, no vector parsing), otherwise from the SVG. The same queue job as the tile image renders a grid (400 px) and a large (1600 px) preview per motif as PNG with transparency; existing previews are kept, `patterns:thumbnails` renders all of them again, previews of removed motifs are deleted. A motif that cannot be rendered shows "No preview" in the grid and does not hold up the others. **Rendering SVG safely:** only a sanitised copy is rendered (`App\Thumbnails\SvgSanitizer`): no DOCTYPE/entities and processing instructions, no `script`, `foreignObject`, animations or event handlers; `href`/`xlink:href`/`src` stay only as a local fragment (`#id`) or an embedded PNG/JPEG/GIF/WebP (`data:`, bytes checked), CSS `url()` only as a fragment, `@import` is removed. A PNG must start with the PNG signature. In addition the Docker image blocks the URL, HTTP(S), FTP, MSL, TEXT and EPHEMERAL coders in the ImageMagick policy. A controller serves the previews as PNG (`nosniff`, `sandbox`), never the SVG itself. The grid sits above the file list on a light checkerboard (from `surface` and `brass`, mixed mostly with white, so it stays light in dark mode); a click enlarges it in the gallery view, which offers one download per format.

**Release 5: embroidery** (decided 2026-12-13). Another library (`embroidery`, icon embroidery hoop, after plotting in the switch) for **machine embroidery**. Hand embroidery comes later (`.scratch/later/`); machine-related details (formats, hoops, stitch count) therefore appear only when a pattern has embroidery files.

- **Formats:** The app works for any embroidery machine; no format is hard-coded. Embroidery files are all machine formats from `config/import.php` (`embroidery_extensions`: DST, PES, PEC, JEF, EXP, VP3, HUS, XXX, SEW, CSD, ART, DGT …). Import and upload **keep all formats**, nothing is lost; the view filters.
- **File properties:** `content_type` gets the values `embroidery` (embroidery file), `color_info` (colour info, e.g. `.INF`) and `other` (other file, e.g. SVG); embroidery offers embroidery file, instructions (also worksheet, colour chart), colour info and other. Paper format and layers are hidden. The format comes from the extension and shows as a badge.
- **New columns in `pattern_files`:** `variant` (nullable), `width_mm`, `height_mm`, `stitch_count`, `color_count` (all nullable). In `patterns`: `color_mode` (`auto` | `single` | `multi`, default `auto`) and `stabilizer` (profile).
- **Reading the embroidery file** (locally, via the queue, no external services): width × height, stitch count and number of colours from the file header or stitch data, DST, PES and JEF first, other formats where possible. If that fails, the size is guessed from folder or file names (`2.5/` = longer side in inches, `4.8 x 4.2` = width × height in inches, `100x100mm`). Stored in mm, shown as "122 × 107 mm (4.8 × 4.2″)". A command re-reads existing embroidery files.
- **Variants:** A pattern can hold variants of a design (e.g. `Katze`, `Katze_nurKonturen`, `Katze_50P`). The variant is suggested from the filename (the part after the design name; a size in the name does not count) and editable. Without detected variants the field stays empty and hidden.
- **Colours:** number of colours per embroidery file ("single colour", "4 colours"). DST only knows stops, which can also be appliqué steps; the pattern therefore allows a manual setting (`color_mode`: automatic, single colour, multi-colour). A pattern is multi-colour if one of its embroidery files has more than one colour.
- **Detail page:** embroidery files grouped by variant → size → format; per size the dimensions, stitch count, colours and, with "My hoops", the mark "fits hoop … / too large". Above them a **format filter** with the formats present. Default: with "My embroidery formats" set, pre-filtered to them (one click shows all). Without the setting, at most 20 embroidery files show everything; with more, embroidery files are collapsed with a note ("110 embroidery files in 10 sizes and 11 formats, hidden because of the amount. Choose a format or show all."), the format filter and a link to "My embroidery formats". The threshold lives in config (`embroidery.collapse_threshold`). Images, instructions, colour info and other files are always visible; only embroidery files are counted and hidden.
- **Download:** single file via its format badge; "Download" above the file list packs exactly what the format filter shows into a ZIP, built locally (without filter everything). Inside the ZIP each filename gets the size appended (`rose-motiv_127x115mm.dst`), because size folders often hold identically named files.
- **Personal settings** (stored like theme and colour mode: per person with login, otherwise in the browser): **My embroidery formats** (multi-select) and **My hoops** (standard hoops from config without brand names: 100 × 100, 130 × 180, 130 × 200, 160 × 260, 200 × 200, 200 × 300, 240 × 360 mm, plus custom sizes). A design fits a hoop if it fits in either orientation (rotated by 90°).
- **Tile image and preview:** cover, else a bundled image (PNG, JPG, BMP), else the PDF thumbnail (worksheet), else a preview rendered from the stitch data (Imagick, DST, PES, JEF first; DST without thread colours uses default colours per colour change or the colours from `.INF`/PES of the same design), else placeholder. The same applies per variant: a bundled image beats a rendered preview.
- **Library:** filters format ("has DST" …, multi-select), "fits my hoops" (only visible when hoops are set), single colour / multi-colour, plus category, tag, manufacturer, status. The tile additionally shows a single/multi-colour mark. Full-text search in embroidery also covers the filenames of embroidery files.
- **No difficulty** in embroidery and plotting: hidden in form, detail page, list and filters; existing values stay stored.
- **Embroidery profile** (free text, not filterable): base fabric (`fabric_recommendation`, labelled "Stickgrund"/"Base fabric" in embroidery), stabilizer (new `stabilizer`), thread (`yarn`), notions (`notions`), usage / licence (`usage_license`). Dimensions, stitch count and colours come from the files.
- **Predefined embroidery categories:** Anlässe · Occasions (Weihnachten · Christmas, Ostern · Easter, Geburtstag · Birthday, Hochzeit · Wedding, Halloween · Halloween, Taufe & Geburt · Baptism & Birth, Schulanfang · Back to School) and Motive · Motifs (Tiere · Animals, Pflanzen & Blumen · Plants & Flowers, Sprüche & Schriftzüge · Quotes & Lettering, Muster & Ornamente · Patterns & Ornaments, Kinder · Kids, Alphabete · Alphabets). Technique as **predefined tags** (shared across libraries): Applikation · Appliqué, In-the-Hoop (ITH) · In-the-hoop, Freistehende Spitze · Free-standing lace, Linienstickerei (Redwork) · Redwork, Kreuzstich · Cross stitch, Doodle · Doodle. Custom tags any time, as everywhere.
- **Embroidery import:**
  1. Subfolders named like a size (`2.5`, `4x4`, `10x10`, `100x100mm`, `5x7 inch`) or like a machine format (`DST`, `PES` …) make the folder above **one pattern**, not a category.
  2. A wrapper folder (exactly one subfolder, nothing else) is skipped; the title comes from the nicer name (with spaces).
  3. A folder with embroidery files is one pattern; a single embroidery file directly in a category folder is a pattern with one file.
  4. File kinds: machine format → embroidery file; PDF → instructions (adding the keywords werkblatt, arbeitsblatt, worksheet, farbtabelle, color chart); PNG, JPG, BMP → image; `.INF` → colour info; SVG → other; unknown extensions (e.g. `._kleinsvg`) and ZIP → skipped. ZIP import comes later (`.scratch/later/`).
  5. Variant suggested from the filename; size from names only as fallback.

So already now: keep `craft` extensible and don't restrict storage and upload to PDF.

### Storage locations

| What | Path |
| --- | --- |
| Files of a pattern | `storage/app/patterns/{pattern_id}/files/` |
| Images of a pattern | `storage/app/patterns/{pattern_id}/images/` |
| Thumbnail | `storage/app/patterns/{pattern_id}/thumbnail.jpg` |
| Motif previews (plotting) | `storage/app/patterns/{pattern_id}/motifs/{file_id}-{grid\|large}.png` |
| Import staging | `storage/app/staging/{upload_id}/` (deleted on apply or cancel) |
| Inbox | `storage/app/inbox/` |

Docker mounts only `storage/app` and the database as volumes; together they are the backup.

## User interface

| View | Content |
| --- | --- |
| Library | tile grid with tile image, title, manufacturer; hint marker when there are open hints; from release 2 a small status mark (bookmark = want to make, needle and thread = in progress, tick = done). The list view also has one column each for status and difficulty (spools). Multi-select sets status and difficulty besides category, tag and manufacturer |
| Sidebar | category tree (collapsible), below it Inbox and Nacharbeiten with counts |
| Filter and search | full-text search over title, manufacturer, tags and (from release 2) the fact sheet fields except sizes; filters by category, tag, manufacturer, file format (e.g. "has projector file"), layers; from release 2 status and difficulty (multi-select, each with "no status" / "not set", also under "All", active filters as chips) |
| Detail page | cover on the left (about a third of the width, enlarges on click). Next to it from the top: library and categories as a slim line (links into the library), title, manufacturer, from release 2 status (switchable in place) and difficulty (spools), "Edit", tags, from release 2 the fact sheet (label and value, filled fields only, measurements in the mono font; all empty = no fact sheet), "Nacharbeiten" (collapsed, with count). Below: files grouped by content with format and layer badges, download and PDF preview (pdf.js); then comments; then image gallery; at the very bottom an inconspicuous "Delete" |
| Create / edit | opened via an always-visible "+" button in the header. Library selectable (preset to the currently selected library; required choice under "All"), title, manufacturer (autocomplete or new), categories, tags, from release 2 status, difficulty and the library's fact sheet fields, files and images via drag & drop or "Browse…", properties per file (suggested by the filename rules, editable), set cover. Saving creates the pattern directly, without a preview table |
| Import | upload a folder, check the preview table, apply (see Import) |
| Inbox | loose files; select several and combine them into a new or existing pattern |
| Nacharbeiten | all patterns with open hints, directly editable |
| Settings | manage categories (move, rename), merge tags and manufacturers; from release 2 "People" (switch login on and off, manage people, own password); from release 4.1 a link to the help |
| Help | from release 4.1: the user guide in the interface language, behind a question mark in the header. One source for GitHub and the app: `docs/user-guide.md` (English) and `docs/user-guide.de.md` (German) with screenshots from `docs/screenshots/`, rendered and served by the app |

The header has an always-visible "+" button. It opens a menu: **Pattern** (create form), **Import folder** (upload with preview), **Files to inbox**, **Category**, **Tag**. The currently selected library is preset in each.

Next to the "+" the header has a **magnifier** (also the "/" key). It expands the search bar above the grid, puts the cursor into it and expands the filters (below the search field) as well; another click collapses both again. On other pages it leads to the library with the search open. Search and filters are collapsed by default; an active search stays open and is visible as a chip, Esc closes an empty search field. Above the grid sits a fixed controls row: on the left a **Filters** button that shows or hides the filters independently of the search, on the right the view (tiles/list) and the tile size. In the list view the tile size stays in place, greyed out, so nothing jumps when switching.

**Deleting:** a pattern is deleted from the detail page after confirmation. Option "Move files to inbox" (default: off): off = pattern, files, images, comments and hints are deleted permanently, including the storage folder; on = files move to the inbox, the rest is deleted. Single files can be deleted the same way in the edit form (with the same option). No trash — the original folders are the backup.

At the very top a switch selects the library (Sewing · Knitting · Crochet · Plotting from release 3 · Embroidery from release 5 · All). **"All"**: mixed grid, every tile with its library icon; the sidebar shows the three category trees one below the other under a library heading each (categories with the same name are not merged); filters only tags, manufacturer, search. Starts with "All", afterwards the app remembers the last selection. Sidebar, filters and forms then show only what fits, e.g. projector, A0 and layers only for sewing.

## Import

The import turns an uploaded folder into a proposal that you check before saving. With the existing structure `Schnittmuster/Damen/Oberteile/…` the folders are categories; single PDFs and pattern folders inside them become patterns.

**Import decision per folder entry** (in this order):

1. **Is it a file?**
   - PDF directly in a category folder → **pattern with one file**, title = filename without extension.
   - Unsupported format → **skipped**.
2. **Does the folder have subfolders?** → **category**; the check starts over for its contents.
3. **Does a filename contain a keyword, or is there an image in the folder?**
   - yes → **one pattern**, title = folder name.
   - no → **category with single PDFs**, marked *uncertain*, switchable in the preview.

Every file is also checked for duplicates (SHA-256); duplicates are marked and skipped by default.

Only a folder without subfolders and without keywords is ambiguous; it is marked and can be switched in the preview.

### Upload

- Folder via drag & drop (`DataTransferItem.webkitGetAsEntry`) or selection (`<input type="file" webkitdirectory>`); relative paths are sent along.
- Single loose files go straight to the inbox.
- Large files (A0, projector) are uploaded in chunks, with progress display.
- Upload first goes into a staging area. Only "Apply" copies into the app storage; "Cancel" deletes the staging.
- The top selected folder (e.g. `Schnittmuster`) is the root and does not become a category. Before importing you choose the target library; if a folder directly below the root is named Nähen, Stricken or Häkeln (sewing, knitting, crochet), its contents are assigned to that library instead.

### Folder rules

| Case | Result |
| --- | --- |
| Wrapper folder: exactly one subfolder, nothing else, and named like a download (`woolshop_12345`) or like the subfolder (ignoring case, spaces, `_ - .`) | merged into the subfolder (all libraries, from release 4); name: never the download name, otherwise preferably the one with spaces |
| Folder has subfolders | category (nested; existing categories with the same path are reused, also via synonyms like Damen/Ladies/Women's → Frauen, Herren/Men's → Männer, Children → Kinder, Pants → Hosen, Jackets/Coats → Jacken & Mäntel; apostrophes do not count; list in config/import.php) |
| PDF directly in a category folder | pattern with one file; filename without extension = title |
| Folder without subfolders, filenames contain keywords or an image is present | one pattern; folder name = title |
| Folder without subfolders in knitting and crochet with exactly one PDF (shop supplements not counted) or a download name (`download_folder_pattern`) | one pattern (from release 4); with a download name the first PDF's name is the title |
| Folder without subfolders, no keywords | category with single PDFs (uncertain, switchable in the preview) |
| Same file already exists (SHA-256) | marked as duplicate, skipped by default |
| Unsupported files (zip, dxf …; svg except for plotting) | listed as "skipped" in the preview; the list per library lives in config/import.php (`supported_extensions`) |

### Filename rules

Case-insensitive; a match is a whole word or separated by spaces or `_ - .`. Umlauts are normalised before comparing (ä → ae, ö → oe, ü → ue, ß → ss), so that e.g. "Naehanleitung" is recognised like "Nähanleitung". Keywords of several words ("copy shop") only match when these words follow each other directly (`Wilma_Copy-Shop.pdf`).

| Keyword in filename | Property |
| --- | --- |
| anleitung, nähanleitung, nähbeschreibung, instructions, tutorial, guide, manual, booklet | content: instructions |
| schnitt, schnittbogen, schnittteile, pieces, sheets | content: pattern sheet |
| beamer, projektor, projector, projection | format: projector |
| a0, copyshop, copy shop, plotter, large format, wide format | format: A0 |
| letter | format: US Letter |
| a4, druck, print | format: A4 |
| ebenen, layer, layers | layers: yes |
| jpg, jpeg, png, webp | image; a name containing cover/titel/title is preferred as cover, otherwise the first |

"schnittmuster" and "pattern" are deliberately not keywords: they name the whole pattern, and shops also use them for combined files (e.g. `schnittmuster-1234.pdf`).

For the **format** the first match in the order of the table wins: projector, A0 and US Letter before the generic "print"/"druck", so `A0 print.pdf` is A0.

The **title suggestion** from the filenames leaves out all keywords, plus "schnittmuster", "pattern", the crafts (nähen, stricken, häkeln, sewing, knitting, crochet), "ebook" and "freebook", numbers and single letters (`config/import.php`, `title_stopwords`).

**Content** is determined in this order:

1. Keywords for instructions *and* pattern sheet → combined.
2. Keyword for exactly one content type → that content type.
3. No content, but a format in the name, and among the pattern's files there is a recognised instructions file → pattern sheet (e.g. `A0-Wilma Oberstoff.pdf` next to `Mantel Wilma Naehanleitung.pdf`).
4. Otherwise it is guessed and the file is marked "guessed": only file → combined; several files → pattern sheet; A0 or projector in the name → always pattern sheet. For knitting and crochet → instructions.

**Format:** keyword, otherwise from the PDF, otherwise A4 (not "guessed"). **Layers:** keyword, otherwise from the PDF, otherwise no.

**From the PDF itself** (sewing only, only where the name says nothing; the name always wins, the result stays changeable): the format comes from the size of the first page – a page about 84.1 cm wide is A0 or a plotter roll, an even larger page is for the projector, small pages are A4 or US Letter by their aspect ratio (trimmed ones too). "Has layers" when at least two layers are named like sizes (34, 36 …, XS–XL, 98/104); "Layer1", "Ebene 1" or "019" do not count. An A0 or projector format found this way makes a file without a content keyword a pattern sheet, like the word in the name. Settings in config/import.php.

For knitting and crochet, strickschrift, häkelschrift, chart and diagramm (content: chart) as well as strickanleitung and häkelanleitung (content: instructions) are added; format rules don't apply there. The keywords live in a configuration file so they can be extended without code changes.

For **plotting** (release 3) a file with a motif extension (SVG, PNG; `motif_extensions`) is always a motif, never "guessed". Other files go by plotteranleitung, plotanleitung, bastelanleitung, anwendung, how to (content: instructions) and motiv, motif, plotterdatei, schneidedatei, cut file, print then cut (content: motif); the general instructions words apply too, the pattern sheet words don't. Without a keyword a PDF is guessed to be instructions. In plotting a folder with a motif is one pattern (a bundle); a single motif directly in a category folder is a pattern with one file.

**Parts:** Some patterns have files for several parts, e.g. trousers and top of pyjamas, or outer fabric and lining of a coat, often each in several formats. For now there is no field for this: the original name of every file is shown, and files within a group are sorted by it.

### Release 4: knitting and crochet import

Decided 2026-12-13 on real downloads (shop folders with order numbers, language versions, supplements). Extends the rules above:

- **Download folders (knitting, crochet):** A folder without subfolders is a pattern if it holds exactly one PDF (shop supplements not counted) or its name looks like a download (word + order number, e.g. `woolshop_12345`; `download_folder_pattern` in config/import.php). Otherwise it stays "category with single PDFs (uncertain)". The download name never becomes the title: the name of the (first) PDF does. A folder named like a known category (predefined, existing or a synonym, e.g. `Jacken/`, `Socken/`) is never a pattern by the one-PDF rule: it stays a category and its PDF becomes a pattern with one file. A folder that is a pattern only because of its one PDF takes the title from that PDF (e.g. `Neu/` or the top folder). A common name prefix is not enough (two patterns "Nordlicht - Cardigan" and "Nordlicht - Sweater"). Sewing is unchanged.
- **Wrapper folders (all libraries):** A folder with exactly one subfolder and nothing else is merged into it if its name looks like a download or both names are equal ignoring case, spaces and `_ - .`. Title from the nicer name (not the download name, preferably with spaces). Known categories like `Damen/` stay.
- **Shop supplements (all libraries):** Files with gpsr, produktsicherheit, product safety, produktinformation, product information, widerrufsbelehrung, agb, terms and conditions in their name (`shop_supplements`) are skipped ("skipped (shop supplement)"), can be taken over per file (as instructions). Invoices are kept.
- **Language:** new optional file property `language` (language code) in all libraries, suggested from filenames (`languages`: deutsch/german/DE → de, english/englisch/EN → en, suomeksi/finnish → fi, français/french → fr, nederlands/dutch → nl …), editable; badge on the detail page, files in the UI language first. No filter. Implementation (ticket 01): short codes (DE, EN, FI, FR, NL) count only in upper case, because "de"/"en" are ordinary words; letters and digits are split (`suomeksi1`); a name naming two languages gets no suggestion; the language does not change "guessed".
- **Joined words:** Before keyword matching, names are split at lower → upper case changes (after at least two lower-case letters, "eBook" stays one word) and letter ↔ digit changes (`AnleitungSockenwunder1` → "Anleitung Sockenwunder 1").
- **Import title:** cleaned like the title suggestions, additionally without a leading article-number block (`1000-ABCD-465-D__`), language words (incl. "in"), `-min`, `last version`, `final`, `v2` and copy suffix `(1)`; `_` becomes a space; numbers inside the title stay. The original name stays visible in the preview and can be taken via "Use original name"; if the title ends up empty, the original name is kept.
- **Library per pattern:** Between knitting and crochet the library is suggested per pattern from names (`craft_keywords`: strick, knit, socke, sock → knitting; häkel, haekel, crochet, amigurumi → crochet), otherwise the chosen one applies; switchable per pattern in the preview. Sewing and plotting are never detected automatically. Categories from the other library's folder tree are dropped.

### Preview

- Tree table: path, detected type (category / pattern / file), title, category path, file properties, hints.
- Per folder a switch "is a pattern / is a category"; the preview recalculates immediately.
- Title, manufacturer and file properties editable directly in the table; manufacturer can be set for several rows at once.
- Rows can be deselected or moved "to inbox".
- Hints mark rows but never block the import.
- Apply runs in one transaction; thumbnails are generated afterwards via the queue.

### Duplicates outside the folder import

When uploading via "+ → Pattern" or "+ → Files to inbox" the app warns but does not prevent: "This file already exists in '…'" with a link. Keep the file or remove it with one click; if kept, both patterns get `possible_duplicate` after saving. Typical resolution: put one pattern into the other's categories as well and delete the other.

### Inbox

Loose files or files set aside during import. Multi-select → "New pattern" (with a suggestion from the filenames) or "Add to existing". The same filename rules suggest the properties.

## Hint system "Nacharbeiten"

Check rules mark patterns that still need tidying up, e.g. a Nadelwerk file just called `12345.pdf`. Hints never block anything and disappear by themselves once the cause is fixed.

| Rule | Trigger | Phase |
| --- | --- | --- |
| `cryptic_title` | title is digits only, or patterns like `scan_001`, `IMG_1234`, `download (3)` | 1 |
| `missing_manufacturer` | no manufacturer | 1 |
| `missing_cover` | no own image (thumbnail doesn't count) | 1 |
| `guessed_file_properties` | at least one file with `guessed = true` | 1 |
| `no_category` | not assigned to any category | 1 |
| `possible_duplicate` | same checksum or very similar title with the same manufacturer | 1 |
| `no_files` | pattern has no files | 1 |

- Rules are individual classes behind a shared interface so new ones are easy to add.
- Recalculated after every save of a pattern and after import.
- Display: marker in the import preview, hint marker on the tile, list under "Nacharbeiten", filter in the library.
- A hint can be deliberately dismissed ("really has no manufacturer"); `dismissed_at` remembers that. The dismissal only lasts while the cause exists: once fixed, the hint and its dismissal disappear; if the cause reappears later, it is a new, visible hint.
- "Nacharbeiten" has a "Show dismissed" filter where a dismissal can be undone.
- `possible_duplicate` refers to one specific other pattern (`pattern_hints.related_pattern_id`); a new possible duplicate produces a new hint.
- **Phase 2 – title suggestion** (release 2, decided 2026-12-12): metadata titles alone are useless (mostly paths, program names or the filename). The app therefore offers **several suggestions to choose from** (at most 3–4, no duplicates): the largest text pieces of page 1 (page 2 if page 1 has no text), the metadata title if plausible, and the cleaned-up filename. The source is the first instructions file, otherwise the first combined PDF; never pattern sheets; no text recognition (OCR). Clean-up: all-caps words in normal case (abbreviations up to three characters stay), trailing article numbers and filler words (list in config/import.php) removed. Read once in the background on upload and stored; a command reads existing patterns afterwards. Shown as choice buttons below the title field in "Create" (after uploading instructions) and "Edit" (not when the title already equals a suggestion), and in "Nacharbeiten" with the `cryptic_title` hint. A click appends the suggestion to the title (it replaces an empty or cryptic title), so that e.g. "type + name" comes about. Tiles show only the title. Never apply automatically.

## Login and people (release 2)

Decided 2026-12-12. The login is **optional**: without setup the app runs as before without signing in, as one **default person**.

- **Shared collection, own status:** patterns, files, images, categories, tags, manufacturers, difficulty and fact sheet are shared. Each person has their own **status**. Comments show their author.
- **Switching it on:** under Settings → People. The default person gets a name and password; this switches the login on and makes them the **managing person**.
- **Rights:** everyone may do everything with the patterns. Only the managing person adds and removes people, resets passwords and switches the login off; they can hand this role to another person. Everyone changes their own name and password.
- **Signing in like Jellyfin:** the sign-in page shows the people as tiles (name, initial); click, then password. "Stay signed in" is preselected. In the header a menu with the initial for signing out and switching. No reset by e-mail (the app sends no mail); if the managing person forgets their password, `php artisan user:reset-password` helps.
- **Protected** while the login is on: every page and every file (download, preview, images). Passwords at least 8 characters, stored only as a hash; after 5 failed attempts per minute signing in is blocked briefly.
- **Removing a person** (with confirmation): their statuses are deleted, their comments stay with "former person". The managing person can only be removed after handing over the role. Comments from before the login belong to the default person.
- **Settings per person** while the login is on: language, theme, paper texture, last selected library, view and tile size. Without login they stay per browser (cookies) as before.
- **Switching the login off** (managing person only, with confirmation and a note that anyone on the network can then open the app without a password): the app then runs as the managing person. The other people are kept with password, status and settings and are back as soon as the login is switched on again.
- Roles with restricted rights (e.g. view only) and separate collections are not planned.

## Exporting, importing and backing up data (release 3)

Decided 2026-12-12. Purpose: moving (e.g. from a test system to the real Docker installation) and backup. Always the **whole collection**; import only into an **empty** installation (merging two collections is not planned).

- **Format:** one ZIP file with the database (patterns, categories, tags, manufacturers, comments, hints, people, settings), all files and images and an info file (app version, date). An export from an older version can be imported into a newer one; the app migrates it.
- **Use:** Settings → "Data": "Export" runs in the background and then shows a download link; "Import" only in an empty installation (upload the ZIP in chunks, confirmation, import in the background). Plus `php artisan collection:export` and `collection:import` for very large collections and Docker volumes. While the login is on, only for the managing person.
- **Implemented (ticket 01, 2026-12-12):** the ZIP holds `manifest.json`, `database.sqlite` (consistent copy via `VACUUM INTO`), `files/patterns/…` and `files/inbox/…` (the inbox files too). Sessions, cache and queue belong to the running installation and are left out. "Empty" means: no patterns, no files in the inbox, no own categories, tags or manufacturers. After the import the people and passwords of the export apply; everyone signs in again (with the login on). An export made in the browser stays available for up to 24 hours; only the newest is kept.
- **Automatic backup** (optional, off by default): daily or weekly, the last N are kept (suggestion weekly, 2), stored in `storage/app/backups` (its own volume in Docker if wanted); the app deletes older ones itself. A scheduler runs in the container for this. Note in the UI: a backup on the same disk does not protect against a disk failure.
- **Implemented (ticket 05, 2026-12-12):** the setting "off · daily · weekly" and "keep the last N" (default off and 2, 1 to 99) applies to the whole installation (table `app_settings`). The scheduler checks **every hour** whether the newest backup is a day or a week old (no fixed time): a computer that is off at night catches up, and a failed backup is retried the next hour. A backup is an ordinary export (`patternarium-backup-YYYY-MM-DD-HHMMSS.zip`, time in the app's time zone); only complete backups count, and the oldest beyond N are deleted only after a new one has succeeded. Export, import and backup never run at the same time. `php artisan collection:backup` backs up right away. In Docker the scheduler runs as its own service `scheduler` (`php artisan schedule:work`); another folder for the backups can be mounted in `compose.yaml`.

## Design

The interface feels like a well-organised sewing-room cabinet with a clear steampunk character (release 2, decided 2026-12-12): aged paper, dark wood and plenty of brass. **Showcase pages** (detail page, sign-in page) show the steampunk clearly, **work pages** (library with filters, forms, settings, import, inbox, Nacharbeiten) with restraint. Usability with 6 GB of patterns always comes first.

### Colours

| Token | Light | Dark | Use |
| --- | --- | --- | --- |
| `bg` | aged paper #ECE0C8 | ebony #1B130E | page background |
| `surface` | paper #F8F0DF | mahogany #2B1F17 | tiles, panels |
| `ink` | ink #2A1D14 | thread white #F0E4CF | text |
| `brass` | brass #A87B33 | brass #D2A24C | primary buttons, active selection, borders |
| `brass-hi` | brass highlight #E6C27A | brass highlight #F3D28B | highlight in gradients, rivets |
| `brass-lo` | brass shadow #6E4E1D | brass shadow #8D6527 | shadow in gradients, rivets |
| `copper` | copper #A4532A | copper #DF8352 | accents, hover |
| `patina` | verdigris #2F5D52 | verdigris #86BBA9 | links, filter chips |
| `amber` | amber #B8801A | amber #E0A84A | "Nacharbeiten" hints |
| `oxblood` | oxblood #842A24 | oxblood #EA8A80 | errors, delete |
| `on-brass` | ink #1F150E | ebony #1B130E | text and icons on brass |

Never use brass as a text colour on a light background (too little contrast); text on brass is always `on-brass` (in dark mode `ink` on brass would lack contrast). In light mode, use copper and amber only for surfaces, borders and icons, not for body text. All combinations must meet WCAG AA. Light and dark mode from the start; the mode follows the system and can be fixed in the settings.

### Typography

- Logo, page headings and section plates: IM Fell English SC (Victorian, from release 2; Libre Baskerville before)
- Tile titles and small sub-headings: the body font, semibold (from release 4.1.1; the Victorian font is only easy to read when large)
- Body text and controls: a readable sans, e.g. Source Sans 3
- Measurements, sizes, file formats: a monospace font, e.g. IBM Plex Mono, like the print on a tape measure
- All fonts under a free licence (OFL) and bundled locally via @fontsource, never via a CDN

### Motifs

- **Header** with a brass rail with rivets below it; next to the logo a classic old sewing machine in brass; buttons, badges and the library switch with a slight metallic sheen (gradient `brass-hi` to `brass` to `brass-lo`)
- **Work pages:** panels with rivets in the corners, section headings like drawer label plates, gear ornament on dividers, tiles with a brass corner and rivet
- **Showcase pages:** cover and person tiles in brass picture frames, panels with a double brass frame, active status in brass; the sign-in page with a large sewing machine logo
- **Seam line:** dashed line (like a stitch) as divider and as frame around selected tiles
- **Tiles** like pattern envelopes: paper surface, cover on top, small brass corner as accent
- **Format badges** (A0, projector, layers, hoop size) as small brass plates in the monospace font
- **Library icons:** custom single-colour SVGs for sewing (small sewing machine), knitting (knitting needles), crochet (crochet hook), embroidery (hoop), plotting (cutting blade)
- **Hint symbol:** a pin instead of a warning triangle
- **Progress** during import as a tape measure, loading indicator as a slowly turning gear
- **Empty states** with a small illustration (spool of thread, pincushion)
- Subtle paper or linen texture in the background, can be switched off

### Second theme "Atelier" (release 2)

Decided 2026-12-12. Selectable in the settings as "Design: Steampunk · Atelier", freely combined with the colour mode (system / light / dark); default steampunk. Stored like the other settings (per person while the login is on, otherwise in the browser); the sign-in page uses the browser's. Further themes (e.g. "Garnkorb" in release 3) are added as further choices.

Atelier is the calm, modern counterpart: lots of white or anthracite, one accent colour **plum**, a plain sans (Source Sans 3) for headings too, a thread spool line drawing as logo symbol. No rivets, frames, metallic sheen, ornaments and no paper texture; tiles and panels flat with fine lines. Icons that carry meaning (libraries, status, pin, spools) stay.

| Role | Light | Dark |
| --- | --- | --- |
| Background | #F6F6F3 | #1B1D20 |
| Surface | #FFFFFF | #25282C |
| Text | #1F2328 | #ECECEA |
| Lines | #DCDCD6 | #3A3E44 |
| Muted text | #5B6067 | #A7ABB2 |
| Accent fill (buttons, active selection, chips) | plum #6B3A5E, white text | plum #6B3A5E, white text |
| Accent text (links, labels in accent colour) | #6B3A5E | text colour #ECECEA (links underlined) |
| Accent line (borders, spools, logo) | #6B3A5E | #9A5F88 |
| Hints | #9E6400 | #E0A84A |
| Errors, delete | #B3261E | #F2867C |

In dark mode the plum of fills deliberately stays as dark as in light mode (the user's wish); only lines are lightened enough to reach 3:1. All combinations WCAG AA. Text on amber (the "guessed" badge) has its own token `on-amber` (Atelier: white in light mode, anthracite in dark mode). Atelier hides the "paper texture" option in the settings, because it has none.

### Third theme "Garnkorb" (release 3)

Decided 2026-12-12. Soft and cosy, with its own subtle motifs: colours **lavender & mint** (accent fill lavender #B8A6E0 with dark text #231C3A, second wool colour mint #A8DCC8; accent line in light mode #7B66B5), headings, logo and tile titles in **Nunito**, text in Source Sans 3. Logo a **ball of yarn**, divider a **row of stitches** (small "V"s) instead of the stitch line, strongly rounded corners and buttons, soft shadow, light **knit texture** in the background (switchable like the paper texture). In dark mode the pastel fills keep their light colour with dark text (as wished for Atelier). All combinations WCAG AA.

Implemented (release 3, ticket 02) with these values:

| Role | Light | Dark |
| --- | --- | --- |
| Background | #F7F5FB | #24222B |
| Surface | #FFFFFF | #2F2C38 |
| Text | #2F2B3A | #EEEBF6 |
| Accent fill (buttons, active selection) | lavender #B8A6E0, text #231C3A | lavender #B8A6E0, text #231C3A |
| Accent text (links, labels in accent colour) | #6B56A5 | #B8A6E0 |
| Accent line (borders, spools, logo) | #7B66B5 | #B8A6E0 |
| Second wool colour (format badges, placeholder tiles) | mint #A8DCC8 | mint #A8DCC8 |
| Hints | #9A6400, white text | #E0A84A, text #24222B |
| Errors, delete | #B3261E | #F2867C |

Deviation: accent text in light mode is #6B56A5 instead of #7B66B5, because #7B66B5 only reaches 4.4:1 on the background; as a line (3:1) #7B66B5 stays. Lavender does not reach 3:1 as a line on light grounds, so borders and icons that are brass elsewhere are drawn in the accent line colour in Garnkorb; fills stay lavender. Format badges are mint pills with dark text. The background texture setting is named after the design: "Paper texture in the background" (steampunk) or "Knit texture in the background" (Garnkorb); Atelier keeps it hidden.

### Usability comes first

- Adjustable tile size, plus a compact list view for large collections
- Keyboard shortcuts for search (/), multi-select and navigation in the grid
- Short animations that can be turned off (respects `prefers-reduced-motion`)
- Colours, fonts and spacing only via theme tokens (CSS variables, wired into Tailwind) so the theme can be swapped later

## Phases

Release 1 consists of phases 1–5; every phase ends with a running app and green tests so Claude Code can work step by step.

**Ticket slicing:** the phases set the order; the tickets inside are vertical slices from database to UI, each demoable on its own. The first ticket builds the scaffold (Laravel, Tailwind, theme tokens, light/dark, language files) and already delivers "create a pattern with a title and see it as a tile". Every table, seeder and the dummy PDF generator arrive with the first ticket that needs them — not upfront in phase 1.

1. **Scaffold**
   - Laravel project, SQLite, Tailwind built locally, theme tokens, language files (de, en prepared)
   - create a first pattern and see it as a tile (tables, seeders and dummy PDF generator follow with the tickets that need them)
   - Docker Compose for operation (own ticket; development happens locally)
2. **Manage patterns manually**
   - Create and edit: library (sewing, knitting, crochet), title, manufacturer, files with properties, images and cover
   - Library as tile grid, detail page with download and pdf.js preview
   - Thumbnail of the first PDF page via queue
3. **Organise and find**
   - Nested categories, tags, comments
   - Sidebar, full-text search, filters (category, tag, manufacturer, format, layers)
4. **Import, inbox, Nacharbeiten**
   - Folder upload with staging, folder and filename rules, preview with switches, apply
   - Inbox with combining
   - Check rules, hint marker, "Nacharbeiten" view, dismissing
5. **Publishing on GitHub** (still release 1)
   - English UI complete and switchable, README (`README.md` English, `README.de.md` German) and licence
6. **Release 2**
   - Metadata: status and difficulty (filterable), fact sheet with sizes, notions and, depending on the library, fabric recommendation and fabric requirement or yarn, yarn amount, needle size, gauge (see data model, "Release 2: metadata")
   - Title suggestions from PDF content
   - Optional login for several people with a shared collection and their own status (see "Login and people")
   - Design update: a bit more steampunk (details settled when implementing)
   - An alternative theme "Atelier" (calm and modern, one accent colour), selectable in the settings (light and dark)
7. **Release 3: plotting**
   - Plotting library for Cricut files (SVG, PNG), bundles with motifs, thumbnails (see data model, "Release 3: plotting")
   - Data export and import of the whole collection, automatic backup (see "Exporting, importing and backing up data")
   - Another theme "Garnkorb" (lavender & mint, see Design)
8. **Release 4: knitting and crochet import**
   - Download folders and wrapper folders, shop supplements, language as a file property, cleaned import titles, library per pattern (see Import, "Release 4: knitting and crochet import")
   - Interim release 4.1: screenshots in the READMEs (from a demo collection, `npm run screenshots`), a user guide in German and English with a help page in the app
9. **Release 5: embroidery**
   - Embroidery library for machine embroidery: all machine formats, size, stitch count and colours from the file, variants, format filter, "My embroidery formats" and "My hoops", preview from stitch data, download as ZIP (see data model, "Release 5: embroidery")
   - No difficulty in embroidery and plotting
   - Interim release 5.1: user guide, READMEs and screenshots brought up to date with release 5
10. **Release 6 (idea, not settled yet)**
   - Hide libraries: each person hides the libraries they do not use in their settings, and shows them again (ticket .scratch/release-6/issues/01)
11. **Release 7: 3D printing**
   - 3D printing library for print models (e.g. STL, 3MF, OBJ), details still open (ticket .scratch/release-7/issues/01)
12. **Maybe later**
   - "Merge patterns" (move categories, tags, images, comments, unique files into one pattern)
   - ZIP import, phone view or app
   - Hand embroidery (own library or part of embroidery)
   - Open projector and A0 files with Pattern Projector (link on the detail page; wait for the new version of Pattern Projector)

## CLAUDE.md

The working instructions for Claude Code live in `CLAUDE.md` at the repo root (English). The former template in this place has been merged into it.
