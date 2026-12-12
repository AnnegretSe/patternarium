# 02: Design-Update: mehr Steampunk

**What to build:** Die Oberfläche bekommt einen deutlichen Steampunk-Charakter: neue Farben (gealtertes Papier, dunkles Holz, kräftigeres Messing), eine viktorianische Schrift für die Überschriften, Messing-Details in der Kopfleiste und auf den Arbeitsseiten und prächtigere Schauseiten, nämlich Detailseite und Anmeldeseite (SPEC: „Gestaltung“).

**Blocked by:** –

**Status:** done

Vorlage ist der Wegwerf-Prototyp, Variante **C** mit der Schrift von B (`/tmp/claude-1000/s/749272663202/scratchpad/proto/index.html`; nur lokal, nicht im Repo).

- [x] Farb-Tokens laut SPEC-Tabelle für hell und dunkel (auch `data-theme='system'`), neu `brass-hi` und `brass-lo`. Werte dürfen leicht angepasst werden, wenn WCAG AA es verlangt. Kontrast-Test für alle Text-/Hintergrund-Paare.
- [x] Schrift: IM Fell English SC über @fontsource für Überschriften, Logo und Kacheltitel; Libre Baskerville entfernen. Source Sans 3 und IBM Plex Mono bleiben.
- [x] Kopfleiste:
  - [x] Messingschiene mit Nieten darunter
  - [x] klassische alte Nähmaschine als einfarbiges SVG neben dem Logo
  - [x] Bibliotheks-Umschalter mit Icons
  - [x] Metallglanz auf Knöpfen, „+“, aktivem Umschalter und Badges
- [x] Arbeitsseiten (Bibliothek mit Filtern, Formulare, Einstellungen inkl. Personen, Import, Eingang, Nacharbeiten):
  - [x] Panels mit Nieten in den Ecken
  - [x] Abschnittsüberschriften wie Schubladenschilder
  - [x] Zahnrad-Ornament auf Trennlinien
  - [x] Kacheln mit Messingecke und Niete
  - [x] Filter-Chips bleiben schlicht
- [x] Detailseite:
  - [x] Cover im Messingrahmen
  - [x] Panels (Dateien, Kommentare, Bilder) mit doppeltem Messingrahmen
  - [x] Titel groß in IM Fell
  - [x] aktiver Status-Knopf in Messing
- [x] Anmeldeseite: großes Nähmaschinen-Logo, Personen-Kacheln in Messing-Bilderrahmen
- [x] Alles nur über Theme-Tokens und wiederverwendbare CSS-Klassen bzw. Blade-Komponenten (z. B. `rivets`, `label-plate`, `frame`), damit Ticket 03 („Atelier“) sie über ein eigenes Theme ausschalten oder ersetzen kann
- [x] Papierstruktur und `prefers-reduced-motion` unverändert; Bedienbarkeit, Tastatur und Screenreader gleich gut (Ornamente `aria-hidden`)
- [x] Hell und dunkel, WCAG AA; bestehende Tests grün (Darstellungs- und Kontrast-Tests anpassen)

## Comments

**2026-12-08:** Wish of the user after finishing release 1: "für Release 2 bitte Design-Update mit einplanen, ich hätte es gerne ein bisschen steampunkiger."

**2026-12-12 (interview S1–S3 with prototype):** Throwaway comparison page with A (more brass accents) and B (clearly steampunk). The user chose a mix "C":
- colours from B
- the library with filters looks like A
- the detail page looks like B
- B's Victorian font everywhere
- a classic old sewing machine instead of the gauge
- icons in the library switch again
- the sign-in page is a showcase like B; forms, settings and work lists look like A

**2026-12-12 (implemented):**
- Tokens follow the SPEC table. Light `amber` was darkened from #C98A1E to #B8801A, because the old value reached only 2.25:1 on the new paper and the pin needs 2.5:1.
- The metallic sheen only lightens the brass (brass-hi mixed 55 % into brass at the top), so text on brass keeps AA. The contrast test checks this.
- All decoration lives in `resources/css/app.css` under `[data-style='steampunk']` on `<html>`. The classes are `brass-rail`, `rivets`, `label-plate`, `tile-corner`, `frame-brass`, `frame-double` and `ornament-divider`, plus the sheen on `.bg-brass`. `brass-rail` and `frame-double` fall back to a plain stitch line when another style is set, which leaves ticket 03 a clean base.
- New components: `<x-icons.sewing-machine-classic>` and `<x-ornament-divider>`. The gear divider sits between the sections of the settings page.
- IM Fell English SC has only one weight, so headings and `.font-serif` are forced to 400 with a little letter spacing. Tile titles now use the heading font.
- Tests: `tests/Feature/SteampunkDesignTest.php`, plus the sheen check in the contrast test.
