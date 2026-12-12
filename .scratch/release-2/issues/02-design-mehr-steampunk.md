# 02: Design-Update: mehr Steampunk

**What to build:** Die Oberfläche bekommt einen deutlichen Steampunk-Charakter: neue Farben (gealtertes Papier, dunkles Holz, kräftigeres Messing), eine viktorianische Schrift für die Überschriften, Messing-Details in der Kopfleiste und auf den Arbeitsseiten und prächtigere Schauseiten, nämlich Detailseite und Anmeldeseite (SPEC: „Gestaltung“).

**Blocked by:** –

**Status:** ready-for-agent

Vorlage ist der Wegwerf-Prototyp, Variante **C** mit der Schrift von B (`/tmp/claude-1000/s/749272663202/scratchpad/proto/index.html`; nur lokal, nicht im Repo).

- [ ] Farb-Tokens laut SPEC-Tabelle für hell und dunkel (auch `data-theme='system'`), neu `brass-hi` und `brass-lo`. Werte dürfen leicht angepasst werden, wenn WCAG AA es verlangt. Kontrast-Test für alle Text-/Hintergrund-Paare.
- [ ] Schrift: IM Fell English SC über @fontsource für Überschriften, Logo und Kacheltitel; Libre Baskerville entfernen. Source Sans 3 und IBM Plex Mono bleiben.
- [ ] Kopfleiste:
  - [ ] Messingschiene mit Nieten darunter
  - [ ] klassische alte Nähmaschine als einfarbiges SVG neben dem Logo
  - [ ] Bibliotheks-Umschalter mit Icons
  - [ ] Metallglanz auf Knöpfen, „+“, aktivem Umschalter und Badges
- [ ] Arbeitsseiten (Bibliothek mit Filtern, Formulare, Einstellungen inkl. Personen, Import, Eingang, Nacharbeiten):
  - [ ] Panels mit Nieten in den Ecken
  - [ ] Abschnittsüberschriften wie Schubladenschilder
  - [ ] Zahnrad-Ornament auf Trennlinien
  - [ ] Kacheln mit Messingecke und Niete
  - [ ] Filter-Chips bleiben schlicht
- [ ] Detailseite:
  - [ ] Cover im Messingrahmen
  - [ ] Panels (Dateien, Kommentare, Bilder) mit doppeltem Messingrahmen
  - [ ] Titel groß in IM Fell
  - [ ] aktiver Status-Knopf in Messing
- [ ] Anmeldeseite: großes Nähmaschinen-Logo, Personen-Kacheln in Messing-Bilderrahmen
- [ ] Alles nur über Theme-Tokens und wiederverwendbare CSS-Klassen bzw. Blade-Komponenten (z. B. `rivets`, `label-plate`, `frame`), damit Ticket 03 („Atelier“) sie über ein eigenes Theme ausschalten oder ersetzen kann
- [ ] Papierstruktur und `prefers-reduced-motion` unverändert; Bedienbarkeit, Tastatur und Screenreader gleich gut (Ornamente `aria-hidden`)
- [ ] Hell und dunkel, WCAG AA; bestehende Tests grün (Darstellungs- und Kontrast-Tests anpassen)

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
