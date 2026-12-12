# 03: Alternatives Theme „Atelier“, in den Einstellungen wählbar

**What to build:** Neben Steampunk gibt es ein zweites Theme „Atelier“: ruhig und modern, viel Weiß bzw. Anthrazit, Akzentfarbe Pflaume, schlichte Sans, keine Verzierungen. Ich wähle es in den Einstellungen unabhängig vom Farbmodus (SPEC: Gestaltung, „Zweites Theme Atelier“).

**Blocked by:** 02 (Steampunk-Design; Atelier schaltet dessen Verzierungen über `data-style` ab)

**Status:** done

Vorlage: Wegwerf-Prototyp `/tmp/claude-1000/s/749272663202/scratchpad/proto/atelier.html`, Variante „Pflaume wie hell“ mit Logo „Garnrolle“ (nur lokal, nicht im Repo).

- [x] Einstellung „Design“ (`steampunk` | `atelier`, Standard `steampunk`) als Enum, gespeichert über die Preferences-Schnittstelle aus Ticket 12 (pro Person bzw. Cookie); setzt `data-style` auf `<html>` (App-Layout und Anmeldeseite)
- [x] Einstellungsseite: Auswahl „Design“ neben dem Farbmodus; Wechsel ohne Neuladen wie beim Farbmodus
- [x] Atelier-Tokens für hell, dunkel und `system` laut SPEC-Tabelle auf die bestehenden Tokens abbilden (z. B. `brass` → Akzent-Fläche, `on-brass` → Weiß, `patina` → Akzent-Text, `copper`/Linien → Akzent-Linie, `brass-hi`/`brass-lo` → ohne Glanz)
- [x] Überschriften, Logo und Kacheltitel in Source Sans 3 (fett); IM Fell nur im Steampunk-Theme
- [x] Logo-Symbol: Garnrolle als einfarbige Linienzeichnung statt der Nähmaschine
- [x] Alle Verzierungen aus: Nieten, Rahmen, Metallglanz, Schubladenschilder, Ornamente, Messingschiene, Papierstruktur. Kacheln und Panels flach mit feinen Linien.
- [x] Bedeutungstragende Icons bleiben (Bibliotheken, Status, Stecknadel, Garnrollen)
- [x] Beide Themes hell und dunkel mit WCAG AA; Kontrast-Test deckt alle vier Kombinationen ab
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (Einstellung speichern pro Person und im Cookie, `data-style` gesetzt, Kontrast Atelier hell/dunkel, keine Verzierungs-Klassen aktiv)

## Comments

**2026-12-08:** Wish of the user: "für Release 2 ein alternatives Theme, welches man in den Optionen auswählen kann". The user chose "Atelier"; "Garnkorb" is planned for release 3.

**2026-12-12 (interview A1–A3 with prototype):**
- **Scope:** the full counterpart (no decoration at all), not just a different palette.
- **Accent colour:** plum. The user found a light green accent in dark mode unpleasant to look at. So fills keep the light-mode plum in dark mode, text uses the normal text colour, and lines use a slightly lighter plum (#9A5F88) to reach 3:1.
- **Logo symbol:** a thread spool.
- **Theme choice:** independent of the colour mode. It is stored per person while the login is on, otherwise in the browser.

**2026-12-12 (implemented):**
- `App\Enums\DesignStyle` (`steampunk`, `atelier`; cookie `style`, unencrypted like `theme`) is read and written through `Preferences`, so it is stored per person while the login is on. Switching the login on adopts it like the other cookies.
- `data-style` is set in the app layout and on the sign-in page; the settings switch it without reloading (event `style-changed`).
- The atelier tokens override the steampunk ones in `:root[data-style='atelier']` (light, dark, system dark). The token names stay: `brass` is the accent fill, `copper` the accent line and `patina` the accent text. In dark mode `patina` equals the text colour.
- Fonts: Source Sans 3 semibold for headings, logo and tile titles. Other changes in Atelier: no texture, solid fine lines instead of stitch lines and brass frames, no tile corner, the spool logo `<x-icons.spool-logo>`.
- New token `on-amber` for text on amber (the "guessed" badge), because white accent text fails on amber.
- Contrast change: light amber in Atelier is #9E6400 instead of #A86A00, so white text on it reaches 4.5:1 (it was 4.44). The spec is updated.
- The settings hide "paper texture" in Atelier.
- The contrast test now covers steampunk and atelier in light and dark. New tests are in `tests/Feature/AtelierThemeTest.php`.
