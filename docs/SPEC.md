# Spezifikation: Schnittmuster-Verwaltung

**Deutsch** · [English](SPEC.en.md) — Bei Abweichungen gilt die deutsche Fassung.

Dec 1, 2026 · @Anni

## Ziel und Rahmenbedingungen

Eine selbst gehostete Webanwendung für den Browser am PC (ausgelegt auf Maus, Tastatur und großen Bildschirm, keine Handy-App), die eine private Schnittmuster-Sammlung verwaltet, so wie Jellyfin eine Mediensammlung: Kachelraster, Filter, Detailseite, Import bestehender Ordner

**Drei Bibliotheken:** Nähen, Stricken und Häkeln, so wie Filme und Serien bei Jellyfin. Alle nutzen dieselbe Oberfläche, unterscheiden sich aber in den Datei-Eigenschaften und (ab Release 2) in den Metadaten. Jedes Muster gehört zu genau einer Bibliothek.

- **Läuft lokal** (Docker auf eigenem Rechner/NAS). Die Muster sind lizenziert, deshalb verlassen Dateien nie das Gerät.
- **Keine externen Dienste:** kein CDN, keine externen Fonts, kein Tracking, keine Telemetrie. Alle Assets werden mitgeliefert.
- **Ein Nutzer, kein Login** im ersten Release. Ab Release 2 ein **freiwilliger Login** für mehrere Personen eines Haushalts (gemeinsame Sammlung, eigener Status), siehe „Login und Personen“.
- **Mögliche spätere Veröffentlichung auf GitHub:** Code, Datenbank und Kommentare auf Englisch, Oberfläche mehrsprachig vorbereitet (Deutsch zuerst). Ins Repo kommen nie echte Schnittmuster, auch nicht als Testdaten.
- **Dateien werden in den App-Speicher kopiert.** Kategorien leben in der Datenbank, die Originalordner bleiben unangetastet als Backup.

## Technik-Stack

| Bereich | Wahl | Grund |
| --- | --- | --- |
| Backend | PHP 8.4+, Laravel | Uploads, Migrationen, n:m-Beziehungen, Queues eingebaut |
| Datenbank | SQLite | eine Datei, kein DB-Server, reicht für eine private Sammlung |
| Oberfläche | Blade + Livewire (Alpine.js nur für kleine UI-Details), Tailwind (lokal gebaut) | kein schweres SPA, alles mitgeliefert |
| PDF-Vorschau | pdf.js (lokal eingebunden) | PDFs direkt im Browser ansehen |
| Vorschaubilder | Imagick + Ghostscript | erste PDF-Seite als Kachelbild, wenn kein Cover da ist |
| PDF-Text (Phase 2) | smalot/pdfparser oder pdftotext | Titelvorschläge aus Metadaten und erster Seite |
| Hintergrundjobs | Laravel Queue (database driver) | Vorschaubilder und Import nicht im Request |
| Auslieferung | Docker Compose | Volumes für Datenbank und Dateispeicher, wie bei Jellyfin |
| Tests | Pest | mit selbst erzeugten Dummy-PDFs |

## Datenmodell

Kernidee: Ein Schnittmuster hat beliebig viele Dateien, und jede Datei beschreibt sich über drei Eigenschaften selbst (Inhalt, Format, Ebenen). So passen alle Kombinationen ins Modell, von der einzelnen Kombi-PDF bis zum Komplettpaket mit A4, A0, Beamer und Ebenen-Dateien.

| Tabelle | Felder | Hinweise |
| --- | --- | --- |
| `patterns` | id, craft (Pflicht), title (Pflicht), manufacturer\_id (optional), cover\_image\_id (optional), notes, created\_at, updated\_at | Titel ist das einzige Pflichtfeld |
| `manufacturers` | id, name (eindeutig) | eigene Tabelle für Autovervollständigung und Filter |
| `pattern_files` | id, pattern\_id, storage\_path, original\_name, content\_type, paper\_format, has\_layers, size\_bytes, checksum\_sha256, guessed (bool) | `guessed` = Eigenschaften wurden nur geraten |
| `categories` | id, craft, parent\_id (nullable), key (nullable), name\_de, name\_en (nullable), sort\_order | verschachtelt, eigener Baum pro Bibliothek, z. B. Damen → Oberteile |
| `category_pattern` | category\_id, pattern\_id | n:m, ein Muster in 1–x Kategorien |
| `tags` | id, key (nullable), name\_de, name\_en (nullable) | für Spezialinfos wie Kragenform |
| `pattern_tag` | pattern\_id, tag\_id | n:m |
| `comments` | id, pattern\_id, body, created\_at; ab Release 2 user\_id (nullable) | Autor ab Release 2; bestehende Kommentare gehören der Standardperson, Kommentare entfernter Personen zeigen „ehemalige Person“ |
| `users` | id, name (eindeutig), password, is\_manager, settings (JSON), remember\_token | ab Release 2; ohne Login gibt es genau eine Standardperson |
| `pattern_user_status` | pattern\_id, user\_id, status | ab Release 2; Status pro Person, eindeutig je Muster und Person |
| `images` | id, pattern\_id, storage\_path, original\_name | mehrere Bilder pro Muster, eines ist das Cover |
| `inbox_files` | id, storage\_path, original\_name, size\_bytes, checksum\_sha256, created\_at | unsortierte Dateien im Eingang; beim Zuordnen zu einem Muster wird die Datei verschoben und der Eintrag gelöscht |
| `pattern_hints` | id, pattern\_id, rule, related\_pattern\_id (nullable), dismissed\_at (nullable) | Hinweise „Nacharbeiten“, siehe unten |

**Werte der Datei-Eigenschaften** (als PHP-Enums):

- `content_type`: `instructions` (Anleitung), `pattern_sheet` (Schnittbogen), `combined` (Anleitung + Schnittbogen), `chart` (Strick- oder Häkelschrift). Bewusst nicht `pattern`, weil das schon das Muster selbst bezeichnet (siehe GLOSSARY.md).
- `paper_format`: `a4`, `a0`, `us_letter`, `projector` (Beamer); erweiterbar
- `has_layers`: ja / nein

**Bibliothek** (`craft`): `sewing`, `knitting`, `crochet`. Bei Stricken und Häkeln blendet die Oberfläche Format und Ebenen aus; Dateien gelten dort als A4 ohne Ebenen. Tags und Hersteller (bei Strick- und Häkelmustern meist Designerinnen) sind bibliotheksübergreifend.

**Bibliothek wechseln:** im Formular „Bearbeiten“ erlaubt. Nach Rückfrage werden die Kategorien der alten Bibliothek entfernt (danach greift `no_category`). Tags, Hersteller, Bilder, Kommentare und Dateien bleiben; unpassende Datei-Eigenschaften bleiben gespeichert, werden aber ausgeblendet (Format und Ebenen; eine vorhandene Strick-/Häkelschrift bleibt eine, ist beim Nähen aber nicht neu wählbar).

### Vordefinierte Kategorien und Tags

Ein Seeder legt beim ersten Start eine Grundstruktur an (drei Zielgruppen plus Taschen & Wohnen für alles ohne Zielgruppe), für Nähen, Stricken und Häkeln jeweils gleich. Alles ist zweisprachig (Deutsch · Englisch). Eigene Kategorien und Tags lassen sich jederzeit ergänzen, vordefinierte umbenennen, verschieben oder löschen (Löschen nur, wenn leer). Ein Muster darf in beliebig vielen Kategorien stehen, z. B. ein Unisex-Shirt in Frauen → Oberteile und Männer → Oberteile.

| Grundkategorie | Unterkategorien |
| --- | --- |
| Frauen · Women | Oberteile · Tops, Hosen · Trousers, Röcke · Skirts, Kleider · Dresses, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Sportbekleidung · Activewear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Männer · Men | Oberteile · Tops, Hosen · Trousers, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Sportbekleidung · Activewear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Kinder · Kids | Baby · Baby, Oberteile · Tops, Hosen · Trousers, Röcke · Skirts, Kleider · Dresses, Jacken & Mäntel · Jackets & Coats, Unterwäsche · Underwear, Bademode · Swimwear, Nachtwäsche · Sleepwear, Accessoires · Accessories |
| Taschen & Wohnen · Bags & Home | Taschen · Bags, Deko · Decor, Wohntextilien · Home textiles, Spielzeug & Amigurumi · Toys & Amigurumi |

**Vordefinierte Tags:** Unisex · Unisex, Webware · Woven fabric, Dehnbare Stoffe · Stretch fabric. Eigene Tags (z. B. Kragenform) jederzeit dazu.

**Zweisprachigkeit:** Vordefinierte Einträge haben einen festen `key` und beide Namen. Bei eigenen reicht ein Name; fehlt die andere Sprache, wird der vorhandene angezeigt.

**Kachelbild:** Cover-Bild, wenn gesetzt. Sonst ein automatisch erzeugtes Vorschaubild aus der maßgeblichen PDF (Anleitung bevorzugt, sonst Kombi-PDF, sonst erste PDF): bevorzugt das größte eingebettete Foto der ersten zwei Seiten (meist das Foto des fertigen Stücks; kleine Bilder wie Logos zählen nicht; unabhängig von der Sprache, weil kein Text gelesen wird), sonst die gerenderte erste Seite. Sonst ein neutraler Platzhalter.

**Release 2: Metadaten** (eigene Migrationen; alle Felder optional, entschieden 2026-12-12):

- **Status** (pro Person in `pattern_user_status`, PHP-Enum; kein Eintrag = kein Status): *will ich machen* (`want_to_make`), *in Arbeit* (`in_progress`), *fertig* (`done`). Leer = einfach in der Sammlung. Kein Zähler „so oft gemacht“, das gehört in die Kommentare.
- **Schwierigkeit** (`difficulty`, PHP-Enum, nullable): *Anfänger* (`beginner`), *Fortgeschritten* (`intermediate`), *Profi* (`advanced`). Angezeigt als 1–3 Garnrollen mit Bezeichnung.
- **Steckbrief:** Freitextfelder (nullable), nicht filterbar, einsprachig wie eingegeben:

| Feld | Spalte | Nähen | Stricken | Häkeln |
| --- | --- | --- | --- | --- |
| Größen | `sizes` | ✓ | ✓ | ✓ |
| Stoffempfehlung | `fabric_recommendation` | ✓ | – | – |
| Stoffverbrauch | `fabric_requirement` | ✓ | – | – |
| Garn | `yarn` | – | ✓ | ✓ |
| Garnmenge | `yarn_amount` | – | ✓ | ✓ |
| Nadelstärke (Häkeln: „Häkelnadel“) | `needle_size` | – | ✓ | ✓ |
| Maschenprobe | `gauge` | – | ✓ | ✓ |
| Zubehör (Kurzwaren, Material) | `notions` | ✓ | ✓ | ✓ |

Felder, die nicht zur Bibliothek passen, blendet die Oberfläche aus; ihr Inhalt bleibt beim Wechsel der Bibliothek gespeichert (wie Format und Ebenen). Nur Status und Schwierigkeit sind filterbar; die Größen sind bewusst Freitext (zu viele Größensysteme). Vorschläge für Metadaten aus dem PDF-Text sind nicht Teil von Release 2 (`.scratch/later/`).

**Release 3: Plotten** (entschieden 2026-12-12). Eine weitere Bibliothek (`plotting`, Icon Schneidmesser) für Plottervorlagen, ausgelegt auf Cricut:

- **Formate:** SVG und PNG als Motive, PDF als Anleitung. Weitere Formate (DXF, Silhouette) erst bei Bedarf; Speicher und Upload bleiben ohnehin offen.
- **Ein Paket ist ein Muster:** Ein gekauftes Set (z. B. zwölf Weihnachtsmotive) ist ein Muster mit vielen Dateien. Dateien mit gleichem Namen und anderer Endung (`stern.svg`, `stern.png`) bilden **ein Motiv** mit mehreren Formaten. Die Volltextsuche durchsucht in Plotten zusätzlich die Dateinamen der Motive.
- **Datei-Eigenschaften:** `content_type` bekommt den Wert `motif` (Motiv), nur in Plotten; dort gibt es nur Motiv und Anleitung. Das **Dateiformat** (SVG, PNG, PDF) kommt aus der Dateiendung und erscheint als Badge, kein eigenes Feld. Papierformat und Ebenen sind ausgeblendet.
- **PNG oder Bild:** Im Bereich „Dateien“ ist ein PNG ein Motiv. Beim Ordner-Import und im Eingang wird ein PNG zum Bild bzw. Cover, wenn der Dateiname ein Bild-Schlüsselwort enthält (z. B. mockup, preview, vorschau, cover, beispiel; Liste in config/import.php), sonst zum Motiv; in der Vorschau umstellbar. JPG ist immer ein Bild. Ein Muster kann mehrere Bilder haben.
- **Kachelbild:** Cover, sonst ein Mockup-Bild, sonst eine Vorschau des ersten Motivs. Vorschaubilder aus SVG und PNG per Queue (Imagick); SVG wird ohne Nachladen externer Verweise gerendert und so ausgeliefert, dass keine Skripte laufen.
- **Detailseite:** Motive als Raster mit Vorschaubildern über der Dateiliste, auf hellem Schachbrett-Grund (transparente Motive bleiben im Dunkelmodus sichtbar); Klick vergrößert, dort SVG und PNG einzeln herunterladen.
- **Filter:** „hat SVG“ / „hat PNG“ in der Bibliothek Plotten.
- **Steckbrief Plotten:** Maße (Spalte `sizes`, beim Plotten „Maße“ benannt), Zubehör (`notions`) und neu **Nutzung / Lizenz** (`usage_license`, auch beim Nähen).
- **Vordefinierte Kategorien Plotten:** Anlässe · Occasions (Weihnachten · Christmas, Ostern · Easter, Geburtstag · Birthday, Hochzeit · Wedding, Halloween · Halloween, Taufe & Geburt · Baptism & Birth, Schulanfang · Back to School) und Motive · Motifs (Tiere · Animals, Pflanzen & Blumen · Plants & Flowers, Sprüche & Schriftzüge · Quotes & Lettering, Muster & Ornamente · Patterns & Ornaments, Kinder · Kids). Material als **vordefinierte Tags** (bibliotheksübergreifend): Flex & Flock · HTV, Vinyl & Aufkleber · Vinyl & Stickers, Papier & Karten · Paper & Cards, Holz · Wood.
- **Umsetzung (Ticket 03, 2026-12-12):** Feste Keys der Kategorien `occasions.*` und `motifs.*` (z. B. `occasions.christmas`, `motifs.quotes_lettering`), der Material-Tags `htv`, `vinyl`, `paper`, `wood`; ein eigener Tag gleichen Namens wird beim Update zum vordefinierten statt eines Doppels. Die Umschaltung PNG ⇄ Bild gibt es in der Import-Vorschau und im Formular „Anlegen“/„Bearbeiten“ (für neue Dateien, also auch aus dem Eingang); wechselt dort die Bibliothek, werden neue PNGs nach der Regel neu einsortiert (außerhalb von Plotten ist ein PNG immer ein Bild). Die Volltextsuche durchsucht nur Dateien mit Inhalt Motiv, nicht die Anleitung. Der Filter steht als `filetype=svg|png` in der URL und gilt für jede Datei mit dieser Endung. Jeder Datei-Download (auch aus dem Eingang) kommt als Anhang mit `Content-Security-Policy: sandbox` und `X-Content-Type-Options: nosniff`; SVG wird nie inline ausgeliefert. Bis Ticket 04 stehen die Motive in der Dateiliste (eine Zeile je Motiv, Formate als Download-Badges), und das Kachelbild kommt aus Cover, Vorschaubild einer PDF oder Platzhalter.
- **Umsetzung (Ticket 04, 2026-12-12):** Kachelbild in Plotten: Cover, sonst das erste Bild mit Bild-Schlüsselwort im Namen (`keywords.image`, z. B. mockup), sonst die Vorschau des ersten Motivs (Reihenfolge wie im Raster: nach Name), sonst wie bisher die PDF-Vorschau (Plotten ohne Motiv), sonst Platzhalter; Nähen, Stricken und Häkeln bleiben unverändert. Hat ein Motiv beide Formate, wird die Vorschau aus der PNG gemacht (die Darstellung des Designers, kein Vektor-Parsen), sonst aus der SVG. Derselbe Queue-Job wie das Kachelbild rendert je Motiv eine Raster- (400 px) und eine Großansicht (1600 px) als PNG mit Transparenz; vorhandene Vorschauen bleiben, `patterns:thumbnails` rendert alle neu, Vorschauen entfernter Motive werden gelöscht. Ein Motiv, das sich nicht rendern lässt, bekommt im Raster „Keine Vorschau“ und hält die anderen nicht auf. **SVG sicher rendern:** Gerendert wird nur eine bereinigte Kopie (`App\Thumbnails\SvgSanitizer`): ohne DOCTYPE/Entitäten und Processing Instructions, ohne `script`, `foreignObject`, Animationen und Event-Handler; `href`/`xlink:href`/`src` bleiben nur als lokales Fragment (`#id`) oder als eingebettetes PNG/JPEG/GIF/WebP (`data:`, Bytes geprüft), CSS `url()` nur als Fragment, `@import` fällt weg. Eine PNG muss mit der PNG-Signatur beginnen. Zusätzlich sperrt das Docker-Image in der ImageMagick-Policy URL-, HTTP(S)-, FTP-, MSL-, TEXT- und EPHEMERAL-Coder. Die Vorschauen liefert ein Controller als PNG (`nosniff`, `sandbox`), nie die SVG selbst. Das Raster steht über der Dateiliste auf einem hellen Schachbrett (aus `surface` und `brass`, überwiegend mit Weiß gemischt, daher auch im Dunkelmodus hell); Klick vergrößert in der Bildergalerie-Ansicht, dort je Format ein Download.

**Release 5: Sticken** (entschieden 2026-12-13). Eine weitere Bibliothek (`embroidery`, Icon Stickrahmen, im Umschalter nach Plotten) für **Maschinenstickerei**. Handstickerei kommt später (`.scratch/later/`); maschinenbezogene Angaben (Formate, Rahmen, Stichzahl) erscheinen deshalb nur, wenn ein Muster Stickdateien hat.

- **Formate:** Die App ist für jede Stickmaschine nutzbar, kein Format ist fest eingebaut. Stickdateien sind alle Maschinenformate aus `config/import.php` (`embroidery_extensions`: DST, PES, PEC, JEF, EXP, VP3, HUS, XXX, SEW, CSD, ART, DGT …). Beim Import und Hochladen werden **alle Formate übernommen**, es geht nichts verloren; die Ansicht filtert.
- **Datei-Eigenschaften:** `content_type` bekommt die Werte `embroidery` (Stickdatei), `color_info` (Farbinfo, z. B. `.INF`) und `other` (sonstige Datei, z. B. SVG); in Sticken gibt es Stickdatei, Anleitung (auch Werkblatt, Farbtabelle), Farbinfo und Sonstiges. Papierformat und Ebenen sind ausgeblendet. Das Format kommt aus der Endung und erscheint als Badge.
- **Neue Spalten in `pattern_files`:** `variant` (Variante, nullable), `width_mm`, `height_mm`, `stitch_count`, `color_count` (alle nullable). In `patterns`: `color_mode` (`auto` | `single` | `multi`, Standard `auto`) und `stabilizer` (Steckbrief).
- **Auslesen aus der Stickdatei** (lokal, per Queue, keine externen Dienste): Breite × Höhe, Stichzahl und Farbanzahl aus dem Datei-Kopf bzw. den Stichdaten, zuerst DST, PES und JEF, weitere Formate soweit möglich. Klappt das nicht, wird die Größe aus Ordner- oder Dateinamen geraten (`2.5/` = längere Seite in Zoll, `4.8 x 4.2` = Breite × Höhe in Zoll, `100x100mm`). Gespeichert in mm, angezeigt als „122 × 107 mm (4.8 × 4.2″)“. Ein Kommando liest bestehende Stickdateien nach.
- **Varianten:** Ein Muster kann Varianten eines Motivs haben (z. B. `Katze`, `Katze_nurKonturen`, `Katze_50P`). Die Variante wird aus dem Dateinamen vorgeschlagen (der Teil nach dem Motivnamen; eine Größe im Namen zählt nicht) und ist änderbar. Ohne erkannte Varianten bleibt das Feld leer und unsichtbar.
- **Farben:** Farbanzahl je Stickdatei („einfarbig“, „4 Farben“). DST kennt nur Stopps, die auch Applikationsschritte sein können; deshalb lässt sich die Angabe am Muster von Hand setzen (`color_mode`: automatisch, einfarbig, mehrfarbig). Ein Muster ist mehrfarbig, wenn eine seiner Stickdateien mehr als eine Farbe hat.
- **Detailseite:** Stickdateien gruppiert nach Variante → Größe → Format; je Größe Maße, Stichzahl, Farben und ab „Meine Stickrahmen“ das Zeichen „passt in Rahmen … / zu groß“. Darüber ein **Formatfilter** mit den vorhandenen Formaten. Grundeinstellung: Sind „Meine Stickformate“ gesetzt, ist darauf vorgefiltert (ein Klick zeigt alle). Ohne Einstellung bei höchstens 20 Stickdateien alles; bei mehr sind die Stickdateien eingeklappt mit Hinweis („110 Stickdateien in 10 Größen und 11 Formaten, wegen der Menge ausgeblendet. Format wählen oder alle anzeigen.“), Formatfilter und Link zu „Meine Stickformate“. Die Grenze steht in der Config (`embroidery.collapse_threshold`). Bilder, Anleitungen, Farbinfo und Sonstiges sind immer sichtbar; gezählt und ausgeblendet werden nur Stickdateien.
- **Download:** einzelne Datei über ihr Format-Badge; „Herunterladen“ über der Dateiliste packt genau das, was der Formatfilter zeigt, lokal in eine ZIP (ohne Filter alles). Im ZIP bekommt jeder Dateiname die Größe angehängt (`rose-motiv_127x115mm.dst`), weil Größenordner oft gleichnamige Dateien enthalten.
- **Persönliche Einstellungen** (gespeichert wie Theme und Farbmodus: bei aktivem Login pro Person, sonst im Browser): **Meine Stickformate** (Mehrfachauswahl) und **Meine Stickrahmen** (Standardrahmen aus der Config ohne Markennamen: 100 × 100, 130 × 180, 130 × 200, 160 × 260, 200 × 200, 200 × 300, 240 × 360 mm, dazu eigene Größen). Ein Motiv passt in einen Rahmen, wenn es in einer der beiden Ausrichtungen (um 90° gedreht) hineinpasst.
- **Kachelbild und Vorschau:** Cover, sonst ein mitgeliefertes Bild (PNG, JPG, BMP), sonst die PDF-Vorschau (Werkblatt), sonst eine aus den Stichdaten gerenderte Vorschau (Imagick, zuerst DST, PES, JEF; DST ohne Garnfarben mit Standardfarben je Farbwechsel oder den Farben aus `.INF`/PES desselben Motivs), sonst Platzhalter. Pro Variante gilt dasselbe: mitgeliefertes Bild vor gerenderter Vorschau.
- **Bibliothek:** Filter Format („hat DST“ …, Mehrfachauswahl), „passt in meine Rahmen“ (nur sichtbar, wenn Rahmen eingestellt sind), einfarbig / mehrfarbig, dazu Kategorie, Tag, Hersteller, Status. Die Kachel zeigt zusätzlich ein Zeichen einfarbig/mehrfarbig. Die Volltextsuche durchsucht in Sticken zusätzlich die Dateinamen der Stickdateien.
- **Keine Schwierigkeit** beim Sticken und beim Plotten: ausgeblendet in Formular, Detailseite, Liste und Filtern; vorhandene Werte bleiben gespeichert.
- **Steckbrief Sticken** (Freitext, nicht filterbar): Stickgrund (`fabric_recommendation`, beim Sticken „Stickgrund“), Vlies (neu `stabilizer`), Garn (`yarn`), Zubehör (`notions`), Nutzung / Lizenz (`usage_license`). Maße, Stichzahl und Farben kommen aus den Dateien.
- **Vordefinierte Kategorien Sticken:** Anlässe · Occasions (Weihnachten · Christmas, Ostern · Easter, Geburtstag · Birthday, Hochzeit · Wedding, Halloween · Halloween, Taufe & Geburt · Baptism & Birth, Schulanfang · Back to School) und Motive · Motifs (Tiere · Animals, Pflanzen & Blumen · Plants & Flowers, Sprüche & Schriftzüge · Quotes & Lettering, Muster & Ornamente · Patterns & Ornaments, Kinder · Kids, Alphabete · Alphabets). Technik als **vordefinierte Tags** (bibliotheksübergreifend): Applikation · Appliqué, In-the-Hoop (ITH) · In-the-hoop, Freistehende Spitze · Free-standing lace, Linienstickerei (Redwork) · Redwork, Kreuzstich · Cross stitch, Doodle · Doodle. Eigene Tags wie überall jederzeit.
- **Import Sticken:**
  1. Unterordner, die wie eine Größe heißen (`2.5`, `4x4`, `10x10`, `100x100mm`, `5x7 inch`) oder wie ein Maschinenformat (`DST`, `PES` …), machen den Ordner darüber zu **einem Muster**, nicht zu einer Kategorie.
  2. Ein Hüllordner (genau ein Unterordner, sonst nichts) wird übersprungen; der Titel kommt vom schöneren Namen (mit Leerzeichen).
  3. Ein Ordner mit Stickdateien ist ein Muster; eine einzelne Stickdatei direkt in einem Kategorie-Ordner ein Muster mit einer Datei.
  4. Dateiarten: Maschinenformat → Stickdatei; PDF → Anleitung (Schlüsselwörter werkblatt, arbeitsblatt, worksheet, farbtabelle, color chart dazu); PNG, JPG, BMP → Bild; `.INF` → Farbinfo; SVG → Sonstiges; unbekannte Endungen (z. B. `._kleinsvg`) und ZIP → übersprungen. ZIP-Import kommt später (`.scratch/later/`).
  5. Variante aus dem Dateinamen vorgeschlagen, Größe aus Namen nur als Rückfall.

Schon jetzt gilt deshalb: `craft` erweiterbar halten und Speicher und Upload nicht auf PDF beschränken.

### Speicherorte

| Was | Pfad |
| --- | --- |
| Dateien eines Musters | `storage/app/patterns/{pattern_id}/files/` |
| Bilder eines Musters | `storage/app/patterns/{pattern_id}/images/` |
| Vorschaubild | `storage/app/patterns/{pattern_id}/thumbnail.jpg` |
| Motiv-Vorschauen (Plotten) | `storage/app/patterns/{pattern_id}/motifs/{file_id}-{grid\|large}.png` |
| Staging beim Import | `storage/app/staging/{upload_id}/` (gelöscht bei Übernehmen oder Abbrechen) |
| Eingang | `storage/app/inbox/` |

Docker bindet nur `storage/app` und die Datenbank als Volumes ein; beides zusammen ist das Backup.

## Oberfläche

| Ansicht | Inhalt |
| --- | --- |
| Bibliothek | Kachelraster mit Kachelbild, Titel, Hersteller; Warnsymbol bei offenen Hinweisen; ab Release 2 ein kleines Status-Zeichen (Lesezeichen = will ich machen, Nadel mit Faden = in Arbeit, Häkchen = fertig). Die Listenansicht hat zusätzlich je eine Spalte Status und Schwierigkeit (Garnrollen). Die Mehrfachauswahl setzt neben Kategorie, Tag und Hersteller auch Status und Schwierigkeit |
| Seitenleiste | Kategorienbaum (aufklappbar), darunter Eingang und Nacharbeiten mit Anzahl |
| Filter und Suche | Volltextsuche über Titel, Hersteller, Tags und (ab Release 2) die Steckbrief-Felder außer den Größen; Filter nach Kategorie, Tag, Hersteller, Dateiformat (z. B. „hat Beamer-Datei“), Ebenen; ab Release 2 Status und Schwierigkeit (Mehrfachauswahl, je mit „ohne Status“ bzw. „ohne Angabe“, auch in „Alle“, aktive Filter als Chips) |
| Detailseite | Links das Cover (etwa ein Drittel der Breite, per Klick groß). Daneben von oben: Bibliothek und Kategorien als schmale Zeile (Links in die Bibliothek), Titel, Hersteller, ab Release 2 Status (direkt umschaltbar) und Schwierigkeit (Garnrollen), „Bearbeiten“, Tags, ab Release 2 der Steckbrief (Bezeichnung und Wert, nur gefüllte Felder, Maße in Mono-Schrift; ganz leer = kein Steckbrief), „Nacharbeiten“ (eingeklappt, mit Anzahl). Darunter Dateien gruppiert nach Inhalt mit Format- und Ebenen-Badges, Download und PDF-Vorschau (pdf.js); dann Kommentare; dann Bildergalerie; ganz unten unauffällig „Löschen“ |
| Anlegen / Bearbeiten | Aufruf über einen immer sichtbaren „+“-Knopf in der Kopfleiste. Bibliothek wählbar (vorbelegt mit der gerade gewählten Bibliothek; bei „Alle“ Pflichtauswahl), Titel, Hersteller (mit Autovervollständigung oder neu), Kategorien, Tags, ab Release 2 Status, Schwierigkeit und die Steckbrief-Felder der Bibliothek, Dateien und Bilder per Drag & Drop oder „Durchsuchen…“, Eigenschaften je Datei (aus den Dateinamen-Regeln vorgeschlagen, änderbar), Cover festlegen. Speichern legt das Muster direkt an, ohne Vorschau-Tabelle |
| Import | Ordner hochladen, Vorschau-Tabelle prüfen, übernehmen (siehe Import) |
| Eingang | lose Dateien; mehrere auswählen und zu neuem oder bestehendem Muster zusammenfassen |
| Nacharbeiten | alle Muster mit offenen Hinweisen, direkt bearbeitbar |
| Einstellungen | Kategorien verwalten (verschieben, umbenennen), Tags und Hersteller zusammenführen; ab Release 2 „Personen“ (Login ein- und ausschalten, Personen verwalten, eigenes Passwort); ab Release 4.1 ein Link zur Hilfe |
| Hilfe | ab Release 4.1: die Benutzer-Doku in der Oberflächensprache, über ein Fragezeichen in der Kopfleiste. Eine Quelle für GitHub und App: `docs/user-guide.md` (englisch) und `docs/user-guide.de.md` (deutsch) mit Screenshots aus `docs/screenshots/`, von der App gerendert und ausgeliefert |

Die Kopfleiste hat einen immer sichtbaren „+“-Knopf. Er öffnet ein Menü: **Muster** (Maske „Anlegen“), **Ordner importieren** (Upload mit Vorschau), **Dateien in den Eingang**, **Kategorie**, **Tag**. Die gerade gewählte Bibliothek ist dabei jeweils vorbelegt.

Neben dem „+“ steht in der Kopfleiste eine **Lupe** (auch Taste „/“). Sie klappt über dem Raster die Suchleiste auf, setzt den Cursor hinein und klappt die Filter (unter dem Suchfeld) mit auf; ein erneuter Klick klappt beides wieder zu. Auf anderen Seiten führt sie zur Bibliothek mit geöffneter Suche. Standardmäßig sind Suche und Filter eingeklappt; eine aktive Suche bleibt offen und ist als Chip sichtbar, Esc schließt ein leeres Suchfeld. Über dem Raster steht eine feste Bedienleiste: links ein **Filter**-Knopf, der die Filter unabhängig von der Suche ein- und ausblendet, rechts Ansicht (Kacheln/Liste) und Kachelgröße. Die Kachelgröße bleibt in der Listenansicht ausgegraut stehen, damit beim Wechsel nichts springt.

**Löschen:** Ein Muster wird über die Detailseite mit Rückfrage gelöscht. Option „Dateien in den Eingang legen“ (Standard: aus): aus = Muster, Dateien, Bilder, Kommentare und Hinweise endgültig löschen, inkl. Speicherordner; an = Dateien wandern in den Eingang, der Rest wird gelöscht. Einzelne Dateien lassen sich im Formular „Bearbeiten“ genauso löschen (mit derselben Option). Kein Papierkorb – die Originalordner sind das Backup.

Ganz oben wählt ein Umschalter die Bibliothek (Nähen · Stricken · Häkeln · Plotten ab Release 3 · Sticken ab Release 5 · Alle). **„Alle“**: Raster gemischt, jede Kachel mit Bibliotheks-Icon; Seitenleiste zeigt die drei Kategorienbäume untereinander unter je einer Bibliotheks-Überschrift (gleichnamige Kategorien werden nicht zusammengelegt); Filter nur Tags, Hersteller, Suche. Start mit „Alle“, danach merkt sich die App die zuletzt gewählte Stellung. Seitenleiste, Filter und Formulare zeigen dann nur, was dazu passt, z. B. Beamer, A0 und Ebenen nur beim Nähen.

## Import

Der Import macht aus einem hochgeladenen Ordner einen Vorschlag, den du vor dem Speichern prüfst. Bei der vorhandenen Struktur `Schnittmuster/Damen/Oberteile/…` sind die Ordner Kategorien, einzelne PDFs und Muster-Ordner darin werden zu Schnittmustern.

**Import-Entscheidung pro Ordnereintrag** (in dieser Reihenfolge):

1. **Ist es eine Datei?**
   - PDF direkt in einem Kategorie-Ordner → **Muster mit einer Datei**, Titel = Dateiname ohne Endung.
   - Nicht unterstütztes Format → **übersprungen**.
2. **Hat der Ordner Unterordner?** → **Kategorie**; die Prüfung beginnt für seinen Inhalt von vorn.
3. **Enthält ein Dateiname ein Schlüsselwort, oder liegt ein Bild im Ordner?**
   - ja → **ein Muster**, Titel = Ordnername.
   - nein → **Kategorie mit Einzel-PDFs**, als *unsicher* markiert, in der Vorschau umschaltbar.

Jede Datei wird außerdem auf Dubletten geprüft (SHA-256); Dubletten werden markiert und standardmäßig übersprungen.

Nur ein Ordner ohne Unterordner und ohne Schlüsselwörter ist unklar; er wird markiert und lässt sich in der Vorschau umschalten.

### Hochladen

- Ordner per Drag & Drop (`DataTransferItem.webkitGetAsEntry`) oder Auswahl (`<input type="file" webkitdirectory>`); relative Pfade werden mitgeschickt.
- Einzelne lose Dateien landen direkt im Eingang.
- Große Dateien (A0, Beamer) in Chunks hochladen, mit Fortschrittsanzeige.
- Upload geht zuerst in einen Staging-Bereich. Erst „Übernehmen“ kopiert in den App-Speicher; „Abbrechen“ löscht das Staging.
- Der oberste gewählte Ordner (z. B. `Schnittmuster`) ist die Wurzel und wird keine Kategorie. Vor dem Import wählst du die Zielbibliothek; heißt ein Ordner direkt unter der Wurzel Nähen, Stricken oder Häkeln, wird sein Inhalt stattdessen dieser Bibliothek zugeordnet.

### Ordner-Regeln

| Fall | Ergebnis |
| --- | --- |
| Hüllordner: genau ein Unterordner, sonst nichts, und Name wie ein Download (`wollshop_12345`) oder gleich wie der Unterordner (ohne Groß-/Kleinschreibung, Leerzeichen, `_ - .`) | mit dem Unterordner zusammengelegt (alle Bibliotheken, ab Release 4); Name: nie der Download-Name, sonst lieber der mit Leerzeichen |
| Ordner hat Unterordner | Kategorie (verschachtelt, bestehende Kategorien mit gleichem Pfad werden wiederverwendet, auch über Synonyme wie Damen/Ladies/Women's → Frauen, Herren/Men's → Männer, Children → Kinder, Pants → Hosen, Jackets/Coats → Jacken & Mäntel; Apostrophe zählen nicht; Liste in config/import.php) |
| PDF direkt in einem Kategorie-Ordner | Schnittmuster mit einer Datei; Dateiname ohne Endung = Titel |
| Ordner ohne Unterordner, Dateinamen enthalten Schlüsselwörter oder ein Bild liegt dabei | ein Schnittmuster; Ordnername = Titel |
| Ordner ohne Unterordner beim Stricken und Häkeln mit genau einer PDF (Shop-Beiblätter nicht gezählt) oder mit Download-Namen (`download_folder_pattern`) | ein Muster (ab Release 4); bei Download-Namen ist der Name der ersten PDF der Titel |
| Ordner ohne Unterordner, keine Schlüsselwörter | Kategorie mit Einzel-PDFs (unsicher, in der Vorschau umschaltbar) |
| Gleiche Datei existiert schon (SHA-256) | als Dublette markiert, standardmäßig übersprungen |
| Nicht unterstützte Dateien (zip, dxf …; svg außer beim Plotten) | in der Vorschau als „übersprungen“ gelistet; die Liste je Bibliothek steht in config/import.php (`supported_extensions`) |

### Dateinamen-Regeln

Groß-/Kleinschreibung egal, Treffer als ganzes Wort oder durch Leerzeichen, `_ - .` getrennt. Umlaute werden vor dem Vergleich angeglichen (ä → ae, ö → oe, ü → ue, ß → ss), damit z. B. „Naehanleitung“ wie „Nähanleitung“ erkannt wird. Schlüsselwörter aus mehreren Wörtern („copy shop“) treffen nur, wenn diese Wörter direkt aufeinander folgen (`Wilma_Copy-Shop.pdf`).

| Schlüsselwort im Dateinamen | Eigenschaft |
| --- | --- |
| anleitung, nähanleitung, nähbeschreibung, instructions, tutorial, guide, manual, booklet | Inhalt: Anleitung |
| schnitt, schnittbogen, schnittteile, pieces, sheets | Inhalt: Schnittbogen |
| beamer, projektor, projector, projection | Format: Beamer |
| a0, copyshop, copy shop, plotter, large format, wide format | Format: A0 |
| letter | Format: US-Letter |
| a4, druck, print | Format: A4 |
| ebenen, layer, layers | Ebenen: ja |
| jpg, jpeg, png, webp | Bild; Name mit cover/titel/title wird bevorzugt Cover, sonst das erste |

„schnittmuster“ und „pattern“ sind bewusst keine Schlüsselwörter: Sie bezeichnen das ganze Muster, und Shops nennen damit auch Kombi-Dateien (z. B. `schnittmuster-1234.pdf`).

Beim **Format** gewinnt das erste passende in der Reihenfolge der Tabelle: Beamer, A0 und US-Letter vor dem allgemeinen „print“/„druck“, `A0 print.pdf` ist also A0.

Der **Titelvorschlag** aus den Dateinamen lässt alle Schlüsselwörter weg, dazu „schnittmuster“, „pattern“, die Handwerke (nähen, stricken, häkeln, sewing, knitting, crochet), „ebook“ und „freebook“, Zahlen und einzelne Buchstaben (`config/import.php`, `title_stopwords`).

**Inhalt** wird in dieser Reihenfolge bestimmt:

1. Schlüsselwörter für Anleitung *und* Schnittbogen → Kombi.
2. Schlüsselwort für genau einen Inhalt → dieser Inhalt.
3. Kein Inhalt, aber ein Format im Namen, und unter den Dateien des Musters ist eine erkannte Anleitung → Schnittbogen (z. B. `A0-Wilma Oberstoff.pdf` neben `Mantel Wilma Naehanleitung.pdf`).
4. Sonst wird geraten und die Datei als „geraten“ markiert: einzige Datei → Kombi; mehrere Dateien → Schnittbogen; A0 oder Beamer im Namen → immer Schnittbogen. Bei Stricken und Häkeln → Anleitung.

**Format:** Schlüsselwort, sonst aus der PDF, sonst A4 (nicht „geraten“). **Ebenen:** Schlüsselwort, sonst aus der PDF, sonst nein.

**Aus der PDF selbst** (nur Nähen, nur wo der Name nichts sagt; der Name hat immer Vorrang, das Ergebnis bleibt änderbar): Das Format kommt aus der Größe der ersten Seite – eine Seite mit etwa 84,1 cm Breite ist A0 bzw. Plotterrolle, eine noch größere Seite ist für den Beamer, kleine Seiten sind am Seitenverhältnis A4 oder US-Letter (auch beschnitten). „Hat Ebenen“, wenn mindestens zwei Ebenen wie Größen heißen (34, 36 …, XS–XL, 98/104); „Layer1“, „Ebene 1“ oder „019“ zählen nicht. Ein so erkanntes A0- oder Beamer-Format macht eine Datei ohne Inhalts-Schlüsselwort zum Schnittbogen wie das Wort im Namen. Einstellungen in config/import.php.

Für Stricken und Häkeln kommen strickschrift, häkelschrift, chart und diagramm (Inhalt: Strick- oder Häkelschrift) sowie strickanleitung und häkelanleitung (Inhalt: Anleitung) dazu; Formatregeln entfallen dort. Die Schlüsselwörter liegen in einer Konfigurationsdatei, damit sie ohne Codeänderung erweiterbar sind.

Beim **Plotten** (Release 3) ist eine Datei mit Motiv-Endung (SVG, PNG; `motif_extensions`) immer ein Motiv, nicht „geraten“. Für andere Dateien gelten plotteranleitung, plotanleitung, bastelanleitung, anwendung, how to (Inhalt: Anleitung) sowie motiv, motif, plotterdatei, schneidedatei, cut file, print then cut (Inhalt: Motiv); die allgemeinen Anleitungs-Wörter gelten auch, Schnittbogen-Wörter nicht. Ohne Schlüsselwort wird eine PDF als Anleitung geraten. Ein Ordner mit einem Motiv ist beim Plotten ein Muster (Paket), ein einzelnes Motiv direkt in einem Kategorie-Ordner ein Muster mit einer Datei.

**Teile:** Manche Muster haben Dateien für mehrere Teile, z. B. Hose und Oberteil eines Schlafanzugs oder Oberstoff und Futter eines Mantels, oft jeweils in mehreren Formaten. Dafür gibt es vorerst kein eigenes Feld: Der Originalname jeder Datei wird angezeigt, und innerhalb einer Gruppe wird danach sortiert.

### Release 4: Import Stricken und Häkeln

Entschieden 2026-12-13 an echten Downloads (Shop-Ordner mit Bestellnummer, Sprachfassungen, Beiblätter). Ergänzt die Regeln oben:

- **Download-Ordner (Stricken, Häkeln):** Ein Ordner ohne Unterordner ist ein Muster, wenn genau eine PDF darin liegt (Shop-Beiblätter nicht mitgezählt) oder sein Name wie ein Download aussieht (Wort + Bestellnummer, z. B. `wollshop_12345`; `download_folder_pattern` in config/import.php). Sonst bleibt es bei „Kategorie mit Einzel-PDFs (unsicher)“. Der Download-Name wird nie Titel: Titel ist dann der Name der (ersten) PDF. Die Ein-PDF-Regel gilt nicht für Ordner, die wie eine bekannte Kategorie heißen (vordefiniert, vorhanden oder Synonym, z. B. `Jacken/`, `Socken/`): Sie bleiben Kategorie, die PDF darin ein Muster mit einer Datei. Ist ein Ordner nur wegen der einen PDF ein Muster, kommt der Titel aus deren Namen (z. B. bei `Neu/` oder dem obersten Ordner). Ein gemeinsamer Namensanfang reicht nicht (zwei Muster „Nordlicht - Cardigan“ und „Nordlicht - Sweater“). Nähen bleibt unverändert.
- **Hüllordner (alle Bibliotheken):** Ein Ordner mit genau einem Unterordner und sonst nichts wird mit diesem zusammengelegt, wenn sein Name wie ein Download aussieht oder beide Namen ohne Groß-/Kleinschreibung, Leerzeichen und `_ - .` gleich sind. Titel vom schöneren Namen (nicht der Download-Name, lieber mit Leerzeichen). Bekannte Kategorien wie `Damen/` bleiben.
- **Shop-Beiblätter (alle Bibliotheken):** Dateien mit gpsr, produktsicherheit, product safety, produktinformation, product information, widerrufsbelehrung, agb, terms and conditions im Namen (`shop_supplements`) werden übersprungen („übersprungen (Shop-Beiblatt)“), pro Datei doch übernehmbar (als Anleitung). Rechnungen bleiben.
- **Sprache:** neue optionale Datei-Eigenschaft `language` (Sprachcode) in allen Bibliotheken, aus Dateinamen vorgeschlagen (`languages`: deutsch/german/DE → de, english/englisch/EN → en, suomeksi/finnish → fi, français/french → fr, nederlands/dutch → nl …), änderbar; Badge auf der Detailseite, Dateien in der Oberflächensprache zuerst. Kein Filter. Umsetzung (Ticket 01): Kurzcodes (DE, EN, FI, FR, NL) zählen nur in Großbuchstaben, weil „de“/„en“ gewöhnliche Wörter sind; Buchstaben und Ziffern werden getrennt (`suomeksi1`); nennt ein Name zwei Sprachen, gibt es keinen Vorschlag; die Sprache ändert nichts an „geraten“.
- **Zusammengeschriebene Wörter:** Vor dem Schlüsselwort-Vergleich wird an Wechseln klein → groß (nach mindestens zwei Kleinbuchstaben, „eBook“ bleibt ein Wort) und Buchstabe ↔ Ziffer getrennt (`AnleitungSockenwunder1` → „Anleitung Sockenwunder 1“).
- **Import-Titel:** gleich bereinigt wie die Titelvorschläge, zusätzlich ohne Artikelnummer-Block am Anfang (`1000-ABCD-465-D__`), Sprachwörter (samt „in“), `-min`, `last version`, `final`, `v2` und Kopie-Zusatz `(1)`; `_` wird Leerzeichen; Zahlen im Titel bleiben. Der Originalname bleibt in der Vorschau sichtbar und ist per „Originalnamen als Titel“ wählbar; wird der Titel leer, bleibt der Originalname.
- **Bibliothek pro Muster:** Zwischen Stricken und Häkeln wird die Bibliothek je Muster aus Namen vorgeschlagen (`craft_keywords`: strick, knit, socke, sock → Stricken; häkel, haekel, crochet, amigurumi → Häkeln), sonst gilt die gewählte; in der Vorschau je Muster umstellbar. Nähen und Plotten werden nie automatisch erkannt. Kategorien aus dem Ordnerbaum der anderen Bibliothek entfallen.

### Vorschau

- Baumtabelle: Pfad, erkannter Typ (Kategorie / Schnittmuster / Datei), Titel, Kategoriepfad, Datei-Eigenschaften, Hinweise.
- Pro Ordner ein Umschalter „ist ein Schnittmuster / ist eine Kategorie“; die Vorschau rechnet sofort neu.
- Titel, Hersteller und Datei-Eigenschaften direkt in der Tabelle änderbar; Hersteller für mehrere Zeilen auf einmal setzbar.
- Zeilen abwählbar oder „ins Eingang“ schieben.
- Hinweise markieren Zeilen, blockieren den Import aber nicht.
- Übernehmen läuft in einer Transaktion; Vorschaubilder werden danach per Queue erzeugt.

### Dubletten außerhalb des Ordner-Imports

Beim Hochladen über „+ → Muster“ oder „+ → Dateien in den Eingang“ wird gewarnt, nicht verhindert: „Diese Datei gibt es schon in ‚…‘“ mit Link. Datei behalten oder mit einem Klick entfernen; behalten → beide Muster bekommen nach dem Speichern `possible_duplicate`. Typische Lösung: das eine Muster zusätzlich in die Kategorien des anderen legen und das andere löschen.

### Eingang

Lose oder beim Import zurückgestellte Dateien. Mehrfachauswahl → „Neues Schnittmuster“ (mit Vorschlag aus den Dateinamen) oder „Zu bestehendem hinzufügen“. Dieselben Dateinamen-Regeln schlagen die Eigenschaften vor.

## Hinweis-System „Nacharbeiten“

Prüfregeln markieren Schnittmuster, die noch aufgeräumt werden sollten, etwa eine Nadelwerk-Datei, die nur `12345.pdf` heißt. Hinweise blockieren nie etwas und verschwinden von selbst, sobald die Ursache behoben ist.

| Regel | Auslöser | Phase |
| --- | --- | --- |
| `cryptic_title` | Titel nur Ziffern, oder Muster wie `scan_001`, `IMG_1234`, `download (3)` | 1 |
| `missing_manufacturer` | kein Hersteller | 1 |
| `missing_cover` | kein eigenes Bild (Vorschaubild zählt nicht) | 1 |
| `guessed_file_properties` | mindestens eine Datei mit `guessed = true` | 1 |
| `no_category` | keiner Kategorie zugeordnet | 1 |
| `possible_duplicate` | gleiche Prüfsumme oder sehr ähnlicher Titel bei gleichem Hersteller | 1 |
| `no_files` | Muster hat keine Dateien | 1 |

- Regeln sind einzelne Klassen hinter einem gemeinsamen Interface, damit neue leicht dazukommen.
- Neu berechnet nach jedem Speichern eines Musters und nach dem Import.
- Anzeige: Markierung in der Import-Vorschau, Warnsymbol auf der Kachel, Liste unter „Nacharbeiten“, Filter in der Bibliothek.
- Ein Hinweis kann bewusst ausgeblendet werden („hat wirklich keinen Hersteller“); `dismissed_at` merkt sich das. Das Ausblenden gilt nur, solange die Ursache besteht: Ist sie behoben, verschwindet der Hinweis samt Ausblendung; tritt sie später wieder auf, ist es ein neuer, sichtbarer Hinweis.
- „Nacharbeiten“ hat einen Filter „Ausgeblendete zeigen“, dort lässt sich das Ausblenden rückgängig machen.
- `possible_duplicate` bezieht sich auf ein konkretes anderes Muster (`pattern_hints.related_pattern_id`); eine neue mögliche Dublette ergibt einen neuen Hinweis.
- **Phase 2 – Titelvorschlag** (Release 2, entschieden 2026-12-12): Metadaten-Titel allein taugen nicht (meist Pfade, Programmnamen oder der Dateiname). Die App bietet deshalb **mehrere Vorschläge zur Auswahl** an (höchstens 3–4, ohne Doppelte): die größten Textstücke von Seite 1 (Seite 2, wenn Seite 1 keinen Text hat), den Metadaten-Titel, wenn er plausibel ist, und den bereinigten Dateinamen. Quelle ist die erste Anleitung, sonst die erste Kombi-PDF; Schnittbögen nie; keine Texterkennung (OCR). Bereinigt wird so: Wörter in Großbuchstaben normal geschrieben (Abkürzungen bis drei Zeichen bleiben), angehängte Artikelnummern und Füllwörter (Liste in config/import.php) entfernt. Ausgelesen wird einmal beim Hochladen im Hintergrund und gespeichert; ein Kommando liest bestehende Muster nach. Angezeigt als Auswahlknöpfe unter dem Titelfeld in „Anlegen“ (nach dem Hochladen einer Anleitung) und „Bearbeiten“ (nicht, wenn der Titel schon einem Vorschlag entspricht) sowie in „Nacharbeiten“ beim Hinweis `cryptic_title`. Ein Klick hängt den Vorschlag an den Titel an (leeren oder kryptischen Titel ersetzt er), damit z. B. „Art + Name“ entsteht. Die Kacheln zeigen nur den Titel. Nie automatisch übernehmen.

## Login und Personen (Release 2)

Entschieden 2026-12-12. Der Login ist **freiwillig**: Ohne Einrichtung läuft die App wie bisher ohne Anmeldung, als eine **Standardperson**.

- **Gemeinsame Sammlung, eigener Status:** Muster, Dateien, Bilder, Kategorien, Tags, Hersteller, Schwierigkeit und Steckbrief teilen sich alle. Den **Status** hat jede Person für sich. Kommentare zeigen ihren Autor.
- **Einschalten:** unter Einstellungen → Personen. Die Standardperson bekommt Name und Passwort; damit ist der Login an, und sie ist die **verwaltende Person**.
- **Rechte:** Mit den Mustern dürfen alle alles. Nur die verwaltende Person legt Personen an, entfernt sie, setzt Passwörter zurück und schaltet den Login ab; sie kann diese Aufgabe einer anderen Person übertragen. Eigenen Namen und eigenes Passwort ändert jede Person selbst.
- **Anmelden wie bei Jellyfin:** Die Anmeldeseite zeigt die Personen als Kacheln (Name, Anfangsbuchstabe); Klick, dann Passwort. „Angemeldet bleiben“ ist vorausgewählt. In der Kopfleiste ein Menü mit dem Anfangsbuchstaben zum Abmelden und Wechseln. Kein Zurücksetzen per Mail (die App verschickt keine Mails); vergisst die verwaltende Person ihr Passwort, hilft `php artisan user:reset-password`.
- **Geschützt** sind bei aktivem Login alle Seiten und alle Dateien (Download, Vorschau, Bilder). Passwörter mindestens 8 Zeichen, nur als Hash gespeichert; nach 5 Fehlversuchen pro Minute ist die Anmeldung kurz gesperrt.
- **Person entfernen** (mit Rückfrage): Ihre Statuswerte werden gelöscht, ihre Kommentare bleiben mit „ehemalige Person“. Die verwaltende Person lässt sich erst entfernen, wenn sie die Aufgabe übertragen hat. Kommentare von vor dem Login gehören der Standardperson.
- **Einstellungen pro Person** bei aktivem Login: Sprache, Theme, Papierstruktur, zuletzt gewählte Bibliothek, Ansicht und Kachelgröße. Ohne Login gelten sie wie bisher pro Browser (Cookies).
- **Login abschalten** (nur die verwaltende Person, mit Rückfrage und Hinweis, dass dann jede Person im Netz die App ohne Passwort öffnen kann): Die App läuft danach als die verwaltende Person. Die anderen Personen bleiben mit Passwort, Status und Einstellungen erhalten und sind wieder da, sobald der Login eingeschaltet wird.
- Rollen mit eingeschränkten Rechten (z. B. nur ansehen) und getrennte Sammlungen sind nicht geplant.

## Daten exportieren, importieren und sichern (Release 3)

Entschieden 2026-12-12. Zweck: Umzug (z. B. vom Testsystem in die echte Docker-Installation) und Backup. Immer die **ganze Sammlung**; der Import geht nur in eine **leere** Installation (Zusammenführen zweier Sammlungen ist nicht geplant).

- **Format:** eine ZIP-Datei mit der Datenbank (Muster, Kategorien, Tags, Hersteller, Kommentare, Hinweise, Personen, Einstellungen), allen Dateien und Bildern und einer Info-Datei (App-Version, Datum). Ein Export einer älteren Version lässt sich in eine neuere importieren; die App migriert ihn.
- **Bedienung:** Einstellungen → „Daten“: „Exportieren“ läuft im Hintergrund und zeigt danach einen Download-Link; „Importieren“ nur in einer leeren Installation (ZIP stückweise hochladen, Rückfrage, Import im Hintergrund). Dazu `php artisan collection:export` und `collection:import` für sehr große Sammlungen und Docker-Volumes. Bei aktivem Login nur für die verwaltende Person.
- **Umgesetzt (Ticket 01, 2026-12-12):** Die ZIP enthält `manifest.json`, `database.sqlite` (konsistente Kopie per `VACUUM INTO`), `files/patterns/…` und `files/inbox/…` (auch die Dateien im Eingang). Sitzungen, Cache und Warteschlange gehören zur laufenden Installation und fehlen im Export. „Leer“ heißt: keine Muster, keine Dateien im Eingang, keine eigenen Kategorien, Tags oder Hersteller. Nach dem Import gelten die Personen und Passwörter des Exports; alle melden sich neu an (bei eingeschaltetem Login). Ein Export aus dem Browser liegt bis zu 24 Stunden bereit; es bleibt nur der neueste.
- **Automatische Sicherung** (abschaltbar, Standard aus): täglich oder wöchentlich, die letzten N bleiben (Vorschlag wöchentlich, 2), abgelegt in `storage/app/backups` (in Docker ein eigenes Volume möglich); ältere löscht die App selbst. Dafür läuft im Container ein Zeitplaner. Hinweis in der Oberfläche: Eine Sicherung auf derselben Platte schützt nicht vor einem Plattendefekt.
- **Umgesetzt (Ticket 05, 2026-12-12):** Einstellung „aus · täglich · wöchentlich“ und „Aufheben: die letzten N“ (Standard aus und 2, 1 bis 99) gilt für die ganze Installation (Tabelle `app_settings`). Der Zeitplaner prüft **jede Stunde**, ob die neueste Sicherung einen Tag bzw. eine Woche alt ist (keine feste Uhrzeit): Ein Rechner, der nachts aus ist, holt die Sicherung nach, und eine fehlgeschlagene wird in der nächsten Stunde wiederholt. Eine Sicherung ist ein gewöhnlicher Export (`patternarium-backup-JJJJ-MM-TT-HHMMSS.zip`, Zeit in der Zeitzone der App); nur vollständige Sicherungen zählen, die ältesten über N werden erst nach einer erfolgreichen neuen gelöscht. Export, Import und Sicherung laufen nie gleichzeitig. `php artisan collection:backup` sichert sofort. In Docker läuft der Zeitplaner als eigener Dienst `scheduler` (`php artisan schedule:work`); ein anderer Ordner für die Sicherungen lässt sich in `compose.yaml` einbinden.

## Gestaltung

Die Oberfläche wirkt wie ein gut sortierter Nähzimmerschrank mit deutlichem Steampunk-Charakter (Release 2, entschieden 2026-12-12): gealtertes Papier, dunkles Holz und viel Messing. **Schauseiten** (Detailseite, Anmeldeseite) zeigen den Steampunk deutlich, **Arbeitsseiten** (Bibliothek mit Filtern, Formulare, Einstellungen, Import, Eingang, Nacharbeiten) zurückhaltend. Bedienbarkeit bei 6 GB Mustern geht immer vor.

### Farben

| Token | Hell | Dunkel | Verwendung |
| --- | --- | --- | --- |
| `bg` | Altpapier #ECE0C8 | Ebenholz #1B130E | Seitenhintergrund |
| `surface` | Papier #F8F0DF | Mahagoni #2B1F17 | Kacheln, Panels |
| `ink` | Tinte #2A1D14 | Garnweiß #F0E4CF | Text |
| `brass` | Messing #A87B33 | Messing #D2A24C | primäre Buttons, aktive Auswahl, Rahmen |
| `brass-hi` | Messing-Glanz #E6C27A | Messing-Glanz #F3D28B | Glanz in Verläufen, Nieten |
| `brass-lo` | Messing-Schatten #6E4E1D | Messing-Schatten #8D6527 | Schatten in Verläufen, Nieten |
| `copper` | Kupfer #A4532A | Kupfer #DF8352 | Akzente, Hover |
| `patina` | Grünspan #2F5D52 | Grünspan #86BBA9 | Links, Filter-Chips |
| `amber` | Bernstein #B8801A | Bernstein #E0A84A | Hinweise „Nacharbeiten“ |
| `oxblood` | Ochsenblut #842A24 | Ochsenblut #EA8A80 | Fehler, Löschen |
| `on-brass` | Tinte #1F150E | Ebenholz #1B130E | Text und Symbole auf Messing |

Messing nie als Textfarbe auf hellem Grund (zu wenig Kontrast); Text auf Messing ist immer `on-brass` (im Dunkelmodus wäre `ink` auf Messing zu kontrastarm). Kupfer und Bernstein im Hellmodus nur für Flächen, Rahmen und Symbole, nicht für Fließtext. Alle Kombinationen müssen WCAG AA erreichen. Hell- und Dunkelmodus von Anfang an; der Modus folgt dem System und lässt sich in den Einstellungen festlegen.

### Schrift

- Logo, Seitenüberschriften und Abschnittsschilder: IM Fell English SC (viktorianisch, ab Release 2; vorher Libre Baskerville)
- Kacheltitel und kleine Zwischenüberschriften: die Text-Schrift, halbfett (ab Release 4.1.1; die viktorianische Schrift ist nur groß gut lesbar)
- Text und Bedienelemente: eine gut lesbare Sans, z. B. Source Sans 3
- Maße, Größen, Dateiformate: eine Mono-Schrift, z. B. IBM Plex Mono, wie die Beschriftung eines Maßbands
- Alle Schriften mit freier Lizenz (OFL) und lokal über @fontsource eingebunden, nie über ein CDN

### Motive

- **Kopfleiste** mit einer Messingschiene mit Nieten darunter; neben dem Logo eine klassische alte Nähmaschine in Messing; Knöpfe, Badges und der Bibliotheks-Umschalter mit leichtem Metallglanz (Verlauf `brass-hi` → `brass` → `brass-lo`)
- **Arbeitsseiten:** Panels mit Nieten in den Ecken, Abschnittsüberschriften wie Schubladenschilder, Zahnrad-Ornament auf Trennlinien, Kacheln mit Messingecke und Niete
- **Schauseiten:** Cover und Personen-Kacheln in Messing-Bilderrahmen, Panels mit doppeltem Messingrahmen, aktiver Status in Messing; die Anmeldeseite mit großem Nähmaschinen-Logo
- **Nahtlinie:** gestrichelte Linie (wie Steppstich) als Trenner und als Rahmen um ausgewählte Kacheln
- **Kacheln** wie Schnittmuster-Tüten: Papierfläche, Cover oben, kleine Messingecke als Akzent
- **Format-Badges** (A0, Beamer, Ebenen, Rahmengröße) als kleine Messingschildchen in Mono-Schrift
- **Bibliotheks-Icons:** eigene einfarbige SVGs für Nähen (kleine Nähmaschine), Stricken (Stricknadeln), Häkeln (Häkelnadel), Sticken (Stickrahmen), Plotten (Schneidmesser)
- **Hinweis-Symbol:** eine Stecknadel statt eines Warndreiecks
- **Fortschritt** beim Import als Maßband, Ladeanzeige als langsam drehendes Zahnrad
- **Leere Zustände** mit einer kleinen Illustration (Garnrolle, Nadelkissen)
- Dezente Papier- oder Leinenstruktur im Hintergrund, abschaltbar

### Zweites Theme „Atelier“ (Release 2)

Entschieden 2026-12-12. In den Einstellungen wählbar als „Design: Steampunk · Atelier“, frei kombinierbar mit dem Farbmodus (System / hell / dunkel); Standard Steampunk. Gespeichert wie die übrigen Einstellungen (bei aktivem Login pro Person, sonst im Browser); die Anmeldeseite nutzt den Browser. Weitere Themes (z. B. „Garnkorb“ in Release 3) kommen als weitere Auswahl dazu.

Atelier ist das ruhige, moderne Gegenstück: viel Weiß bzw. Anthrazit, eine Akzentfarbe **Pflaume**, schlichte Sans (Source Sans 3) auch für Überschriften, Logo-Symbol eine Garnrolle als Linienzeichnung. Keine Nieten, Rahmen, Metallglanz, Ornamente und keine Papierstruktur; Kacheln und Panels flach mit feinen Linien. Bedeutungstragende Icons (Bibliotheken, Status, Stecknadel, Garnrollen) bleiben.

| Rolle | Hell | Dunkel |
| --- | --- | --- |
| Hintergrund | #F6F6F3 | #1B1D20 |
| Fläche | #FFFFFF | #25282C |
| Text | #1F2328 | #ECECEA |
| Linien | #DCDCD6 | #3A3E44 |
| gedämpfter Text | #5B6067 | #A7ABB2 |
| Akzent-Fläche (Knöpfe, aktive Auswahl, Chips) | Pflaume #6B3A5E, Schrift weiß | Pflaume #6B3A5E, Schrift weiß |
| Akzent-Text (Links, Beschriftung in Akzentfarbe) | #6B3A5E | Textfarbe #ECECEA (Links unterstrichen) |
| Akzent-Linie (Umrandungen, Garnrollen, Logo) | #6B3A5E | #9A5F88 |
| Hinweise | #9E6400 | #E0A84A |
| Fehler, Löschen | #B3261E | #F2867C |

Im Dunkelmodus bleibt die Pflaume der Flächen bewusst so dunkel wie im Hellmodus (Wunsch des Users); nur Linien werden so weit aufgehellt, dass sie 3:1 erreichen. Alle Kombinationen WCAG AA. Text auf Bernstein (Badge „geraten“) hat ein eigenes Token `on-amber` (Atelier: weiß im Hellmodus, Anthrazit im Dunkelmodus). Atelier blendet die Option „Papierstruktur“ in den Einstellungen aus, weil es keine hat.

### Drittes Theme „Garnkorb“ (Release 3)

Entschieden 2026-12-12. Weich und gemütlich, eigene dezente Motive: Farben **Lavendel & Mint** (Akzent-Fläche Lavendel #B8A6E0 mit dunkler Schrift #231C3A, zweite Wollfarbe Mint #A8DCC8; Akzent-Linie hell #7B66B5), Überschriften, Logo und Kacheltitel in **Nunito**, Text in Source Sans 3. Logo ein **Wollknäuel**, Trennlinie eine **Maschenreihe** (kleine „V“) statt der Steppnaht, stark gerundete Ecken und Knöpfe, weicher Schatten, leichte **Strickstruktur** im Hintergrund (abschaltbar wie die Papierstruktur). Im Dunkelmodus behalten die Pastellflächen ihre helle Farbe mit dunkler Schrift (wie bei Atelier gewünscht). Alle Kombinationen WCAG AA.

Umgesetzt (Release 3, Ticket 02) mit diesen Werten:

| Rolle | Hell | Dunkel |
| --- | --- | --- |
| Hintergrund | #F7F5FB | #24222B |
| Fläche | #FFFFFF | #2F2C38 |
| Text | #2F2B3A | #EEEBF6 |
| Akzent-Fläche (Knöpfe, aktive Auswahl) | Lavendel #B8A6E0, Schrift #231C3A | Lavendel #B8A6E0, Schrift #231C3A |
| Akzent-Text (Links, Beschriftung in Akzentfarbe) | #6B56A5 | #B8A6E0 |
| Akzent-Linie (Umrandungen, Garnrollen, Logo) | #7B66B5 | #B8A6E0 |
| Zweite Wollfarbe (Format-Badges, Platzhalter-Kacheln) | Mint #A8DCC8 | Mint #A8DCC8 |
| Hinweise | #9A6400, Schrift weiß | #E0A84A, Schrift #24222B |
| Fehler, Löschen | #B3261E | #F2867C |

Abweichung: Akzent-Text ist im Hellmodus #6B56A5 statt #7B66B5, weil #7B66B5 auf dem Hintergrund nur 4,4:1 erreicht; als Linie (3:1) bleibt #7B66B5. Lavendel erreicht als Linie auf hellem Grund kein 3:1, deshalb sind Umrandungen und Symbole, die sonst Messing sind, in Garnkorb in der Akzent-Linie gezeichnet; Flächen bleiben Lavendel. Format-Badges sind Mint-Pillen mit dunkler Schrift. Die Einstellung für die Hintergrundstruktur heißt je nach Design „Papierstruktur im Hintergrund“ (Steampunk) oder „Strickstruktur im Hintergrund“ (Garnkorb); bei Atelier bleibt sie ausgeblendet.

### Bedienung bleibt vorn

- Kachelgröße einstellbar, zusätzlich eine kompakte Listenansicht für große Sammlungen
- Tastaturkürzel für Suche (/), Mehrfachauswahl und Navigation im Raster
- Animationen kurz und abschaltbar (respektiert `prefers-reduced-motion`)
- Farben, Schriften und Abstände nur über Theme-Tokens (CSS-Variablen, in Tailwind eingebunden), damit das Theme später austauschbar ist

## Phasen

Release 1 besteht aus den Phasen 1–5; jede Phase endet mit lauffähiger App und grünen Tests, damit Claude Code schrittweise arbeiten kann.

**Zuschnitt der Tickets:** Die Phasen geben die Reihenfolge vor; die Tickets darin sind senkrechte Scheiben von der Datenbank bis zur Oberfläche, jede für sich vorführbar. Das erste Ticket baut das Gerüst (Laravel, Tailwind, Theme-Tokens, Hell/Dunkel, Sprachdateien) und liefert schon „Muster mit Titel anlegen und als Kachel sehen“. Jede Tabelle, jeder Seeder und der Dummy-PDF-Generator kommen mit dem ersten Ticket, das sie braucht – nicht vorab in Phase 1.

1. **Grundgerüst**
   - Laravel-Projekt, SQLite, Tailwind lokal gebaut, Theme-Tokens, Sprachdateien (de, en vorbereitet)
   - erstes Muster anlegen und als Kachel sehen (Tabellen, Seeder und Dummy-PDF-Generator folgen mit den Tickets, die sie brauchen)
   - Docker Compose für den Betrieb (eigenes Ticket; entwickelt wird lokal)
2. **Schnittmuster manuell verwalten**
   - Anlegen und Bearbeiten: Bibliothek (Nähen, Stricken, Häkeln), Titel, Hersteller, Dateien mit Eigenschaften, Bilder und Cover
   - Bibliothek als Kachelraster, Detailseite mit Download und pdf.js-Vorschau
   - Vorschaubild der ersten PDF-Seite per Queue
3. **Ordnen und finden**
   - Verschachtelte Kategorien, Tags, Kommentare
   - Seitenleiste, Volltextsuche, Filter (Kategorie, Tag, Hersteller, Format, Ebenen)
4. **Import, Eingang, Nacharbeiten**
   - Ordner-Upload mit Staging, Ordner- und Dateinamen-Regeln, Vorschau mit Umschaltern, Übernehmen
   - Eingang mit Zusammenfassen
   - Prüfregeln, Warnsymbol, Ansicht „Nacharbeiten“, Ausblenden
5. **Veröffentlichung auf GitHub** (noch Release 1)
   - Englische Oberfläche vollständig und umschaltbar, README (`README.md` englisch, `README.de.md` deutsch) und Lizenz
6. **Release 2**
   - Metadaten: Status und Schwierigkeit (filterbar), Steckbrief mit Größen, Zubehör und je nach Bibliothek Stoffempfehlung und Stoffverbrauch bzw. Garn, Garnmenge, Nadelstärke, Maschenprobe (siehe Datenmodell, „Release 2: Metadaten“)
   - Titelvorschläge aus PDF-Inhalt
   - Freiwilliger Login für mehrere Personen mit gemeinsamer Sammlung und eigenem Status (siehe „Login und Personen“)
   - Design-Update: etwas mehr Steampunk (Details werden bei der Umsetzung geklärt)
   - Ein alternatives Theme „Atelier“ (ruhig und modern, eine Akzentfarbe), in den Einstellungen wählbar (hell und dunkel)
7. **Release 3: Plotten**
   - Bibliothek Plotten für Cricut-Dateien (SVG, PNG), Pakete mit Motiven, Vorschaubilder (siehe Datenmodell, „Release 3: Plotten“)
   - Datenexport und -import der ganzen Sammlung, automatische Sicherung (siehe „Daten exportieren, importieren und sichern“)
   - Weiteres Theme „Garnkorb“ (Lavendel & Mint, siehe Gestaltung)
8. **Release 4: Import Stricken und Häkeln**
   - Download-Ordner und Hüllordner, Shop-Beiblätter, Sprache als Datei-Eigenschaft, bereinigte Import-Titel, Bibliothek pro Muster (siehe Import, „Release 4: Import Stricken und Häkeln“)
   - Zwischenrelease 4.1: Screenshots in den READMEs (aus einer Demo-Sammlung, `npm run screenshots`), Benutzer-Doku auf Deutsch und Englisch mit Hilfe-Seite in der App
9. **Release 5: Sticken**
   - Bibliothek Sticken für Maschinenstickerei: alle Maschinenformate, Größe, Stichzahl und Farben aus der Datei, Varianten, Formatfilter, „Meine Stickformate“ und „Meine Stickrahmen“, Vorschau aus Stichdaten, Download als ZIP (siehe Datenmodell, „Release 5: Sticken“)
   - Keine Schwierigkeit beim Sticken und Plotten
   - Zwischenrelease 5.1: Benutzer-Doku, READMEs und Screenshots auf den Stand von Release 5
10. **Release 6 (Idee, noch nicht festgelegt)**
   - Bibliotheken ausblenden: Jede Person blendet in ihren Einstellungen Bibliotheken aus, die sie nicht nutzt, und wieder ein (Ticket .scratch/release-6/issues/01)
11. **Release 7: 3D-Druck**
   - Bibliothek 3D-Druck für Druckvorlagen (z. B. STL, 3MF, OBJ), Details noch offen (Ticket .scratch/release-7/issues/01)
12. **Später vielleicht**
   - „Muster zusammenführen“ (Kategorien, Tags, Bilder, Kommentare, eindeutige Dateien in ein Muster übernehmen)
   - ZIP-Import, Handy-Ansicht oder App
   - Handstickerei (eigene Bibliothek oder Teil von Sticken)
   - Beamer- und A0-Dateien mit Pattern Projector öffnen (Link auf der Detailseite; abwarten, wie die neue Version von Pattern Projector aussieht)

## CLAUDE.md

Die Arbeitsanweisungen für Claude Code liegen als `CLAUDE.md` im Wurzelverzeichnis des Repos (englisch). Die frühere Vorlage an dieser Stelle ist darin aufgegangen.
