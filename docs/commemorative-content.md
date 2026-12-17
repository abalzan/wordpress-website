# Commemorative content playbooks

> **Owner:** content editor + theme · **System reference:**
> [`commemorative-events.md`](commemorative-events.md) ·
> **Calendar and watchlist:** §4 below

A **package brief** is the contract between the developer, the editor, the
translator and the scheduler. Each brief has the seven fields r10 §7.12 requires.

**Seven packages are implemented**: `halloween`, `christmas`, `new_year`,
`st_patricks_day`, `valentines_day`, `easter` and `mothers_day`. The last three rows
of the table are planned editorial briefs with **no event record yet** — a planned
brief is *not* a promise that the package ships.

Two implemented packages each serve **two separate occasions**: `valentines_day`
(international Valentine's Day and Dia dos Namorados) and `mothers_day` (Mothering
Sunday and Dia das Mães). One package is a shared *visual identity*; the event
records — and therefore the windows, the occurrence years and the copy — stay
separate. See §1.5 and §1.7.

| Package | Status | Motif | Palette | Energy |
|---|---|---|---|---|
| `halloween` | **implemented** | one carved pumpkin | dark purple, orange, black, muted green | playful (bounded) |
| `christmas` | **implemented** | one shared star | midnight indigo, candle gold, terracotta warmth, warm ivory | calm |
| `new_year` | **implemented** | fireworks over one shared sky | midnight blue, metallic gold, silver, white | playful (bounded) |
| `st_patricks_day` | **implemented** | one shamrock | deep pine, moss, antique gold, limestone white | moderate |
| `valentines_day` | **implemented** (one package, two occasions) | one heart and a thread | wine, dusty rose, rose gold, cream | calm |
| `easter` | **implemented** | one painted egg, opening into a sprig | sage ink, muted rose, wheat, linen; mint/blush/butter pastels | calm |
| `mothers_day` | **implemented** (one package, two occasions) | one cradle thread | deep pine-teal, clay, ochre, warm linen | calm |
| `carnival` | planned (no event record yet) | one stylised feather | vibrant pink, gold, turquoise, deep purple | playful |
| `festa_junina` | planned (no event record yet) | one triangular bandeirinha | warm orange, yellow, red, deep green, brown | moderate |
| `brazil_independence` | planned (no event record yet) | one stylised flag stripe | green, yellow, blue | moderate |

## 1. Implemented packages

**The four seasonal packages below (`st_patricks_day`, `valentines_day`, `easter`,
`mothers_day`) carry the approved 16:9 artwork set.** Each ships an 832 × 467 WebP
master, a 640 × 359 WebP derivative and the PNG source in
`assets/images/presentations/<package>/`, and renders it at **no more than 420 CSS
px** through `<img srcset>` — never wider than the master's intrinsic resolution, so
it is never upscaled. If a layout ever needs a natively larger hero, the master has
to be regenerated: enlarging the current file is a defect, not a fix.

### 1.1 `halloween` — implemented

| Field | Content |
|---|---|
| **Occasion summary** | Irish Hallowe'en (Oíche Shamhna) as it is lived in Ireland today: costumes, pumpkin carving, community events and family activities across the 16–31 October window. |
| **Signature motif** | **One carved pumpkin.** The hero card, the ambient decorations and the navigation effects all derive from it. Bats, moon, mist and the witch are subordinate supporting details only. |
| **Palette / tokens** | `--ce-primary #4b2163` (dark purple) · `--ce-secondary #e07b24` (orange) · `--ce-accent #f3a34c` (warm orange) · `--ce-surface #fff2dd` (warm cream). Black and muted green appear only inside the artwork. |
| **Motion / energy** | **playful**: 1 s effect handoff, `cubic-bezier(0.35, 0.03, 0.62, 1)`; ambient 30–60 s apart, 0.9–3 s per effect, one at a time, **session cap 7**. The mobile navigation surprises keep the approved 20–30 s / 25–35 s cadence. |
| **Copy voice** | Playful, warm, family-friendly; informal *você* / direct *you*. PT: “**Feliz Halloween!** — A época mais assustadoramente divertida chegou à Irlanda.” CTA: **Explorar eventos**. EN: “**Happy Halloween!** — The most spooktacular time of year has arrived in Ireland.” CTA: **Explore events**. |
| **Modules** | No landing page in this release. The package renders the homepage hero + site-wide ambient only. |
| **Do not** | No gore-heavy imagery. Nothing designed to frighten families or children. Never more than one ambient decoration at once. Never replace the approved navigation cadence. |

### 1.2 `christmas` — implemented

| Field | Content |
|---|---|
| **Occasion summary** | An Irish Christmas for the Brazilian community: concerts, markets and community gatherings, the Newgrange winter solstice, looking after yourself through the dark months, and reading for the long nights. Window: 10–25 December. |
| **Signature motif** | **One shared star.** Drawn as SVG/CSS (`template-parts/commemorative/christmas/star.php`), never cut out of the photograph. It appears in the hero band, as the control of the two-sky journey, in the closing panel and as the ambient decoration. The whole experience is “One Christmas, Two Skies”: a Brazilian summer evening and an Irish winter night joined by the same light. |
| **Palette / tokens** | `--ce-primary #1b2447` (midnight indigo) · `--ce-secondary #b34a37` (terracotta) · `--ce-accent #d9a441` (candle gold) · `--ce-surface #fdf7ee` (warm ivory). Evergreen, deep teal and soft amber live in the private `--ce-xmas-*` art tokens inside the package stylesheet. Brazilian warmth is coral/terracotta; Irish coolness is evergreen/teal. |
| **Motion / energy** | **calm**: one user-initiated 700 ms travel of the star towards the chosen sky, `cubic-bezier(0.22, 0.61, 0.36, 1)`, never a loop and never autoplay; ambient 60–120 s apart, 2–4 s per star, one at a time, **session cap 3**. Reduced motion removes both. The ambient decoration is the shared star ONLY — no snowfall, no rotating ornaments, no infinite hero overlays (removed 2026-12-10). |
| **Copy voice** | Warm, inclusive, quietly wondrous; informal *você* / direct *you*. It says how the season **can** feel, never how a country “is”, and each perspective closes with a note that says so. PT: “**Um Natal, dois céus** — No Brasil, a luz fica até tarde e a noite chega devagar.” CTA: **Explorar os dois céus**. EN: “**One Christmas, two skies**.” CTA: **Explore both skies**. |
| **Modules (the reuse map)** | The landing page `/natal/` (`/en/christmas/`) is a five-chapter narrative, server-rendered and complete without JavaScript: **Capítulo 1 · Dois países, dois céus** opens the **signature two-sky journey** (“The Christmas Star: a journey between two skies”); **Capítulo 2 · Sob o céu brasileiro** and **Capítulo 3 · Sob o céu irlandês** label the two sky panels; **Capítulo 4 · Onde as nossas tradições se encontram** heads **O que atravessa os dois céus** (four shared threads + the master panorama); then five modules backed by EXISTING records: (1) **Agenda de Natal** — the shared upcoming-events engine, filtered by an editorial Christmas keyword list; (2) **Um lugar para o solstício** — the `newgrange` leisure record; (3) **Cuidar do inverno** — the `inverno-irlanda-depressao-sazonal-saude-mental` guide; (4) **Leituras de inverno** — three winter blog posts; (5) **Guias úteis para as festas** — the travel and emergency-services guides. **Capítulo 5 · Um Natal, uma estrela** closes with **Uma luz que continua depois de dezembro** and the “home is not always a place” message. On the homepage, the welcome popup is followed — only after a tab-session dismissal — by a compact band (star, heading, invitation, CTA; no artwork) so the experience stays reachable without reopening the popup. |
| **Do not** | Never present either country as culturally uniform. Never place copy over the artwork — every heading, sentence and button is real localised HTML. Never reuse the Halloween motif, palette or motion language. No countdown timers, no auto-playing music, no snow in Brazil. |

### 1.3 `new_year` — implemented

| Field | Content |
|---|---|
| **Occasion summary** | Réveillon and the Irish New Year, inside the seven-day `26 December → 1 January` window. The whole wrapping window belongs to the January end year (2026-12-26 → 2027-01-01 is occurrence year **2027**). The package renders a homepage welcome dialog, the site-wide ambient layer and a declared `/ano-novo/` (`/en/new-year/`) landing page; the page record itself is created separately (§4). |
| **Signature motif** | **Fireworks over one shared sky.** Brazil is a Rio sunset over the water, Ireland is Dublin's riverside at night, and one night sky holds both. The supplied panorama carries the visual message; every word is real HTML beside it. |
| **Palette / tokens** | `--ce-primary #0e1a3a` (midnight blue) · `--ce-secondary #8a6414` (deep gold) · `--ce-accent #d4af37` (metallic gold) · `--ce-surface #fbf9f4` (warm white). Silver is a private art token (`--ce-ny-silver`) because it cannot carry text at an accessible contrast. **These four values were once byte-identical to `christmas`**, which made the two identities indistinguishable; `test-commemorative-packages.php` now asserts a unique motif, primary colour and surface colour across the whole set. |
| **Motion / energy** | **playful**: ambient 30–60 s apart, 3–5 s, one at a time, **session cap 7**. The welcome dialog opens once per tab session; reduced motion removes everything. |
| **Copy voice** | Bright and celebratory, naming both cultures equally. PT: "**Dois países, um novo começo** — dois países, duas culturas, uma celebração compartilhada." CTA: **Ver a página de Ano Novo**. EN: "**Two countries, one new beginning**." CTA: **See the New Year page**. |
| **Modules** | Homepage welcome dialog + site-wide ambient + the declared landing page. |
| **Do not** | Never present either country as culturally uniform. Never place copy over the artwork. Never reuse the Christmas motif, palette or motion language. No countdown timers, no auto-playing music. Never imply the window is only 31 December. |

### 1.4 `st_patricks_day` — implemented

| Field | Content |
|---|---|
| **Occasion summary** | St Patrick's Day in Ireland, **3–17 March** as the seeded record defines it (`fixed_annual`, 17 March, 15-day lead-in), as experienced by the Brazilian community. |
| **Signature motif** | **One shamrock.** Three notched lobes on a single stem, drawn as geometry (`template-parts/commemorative/st_patricks_day/motif.php`), with one antique-gold vein and a gold crown knot. It is the whole of the Irish reference. **Supplied hero artwork (approved):** one fresh clover with water droplets on a mossy ledge above the Liffey, Dublin's Ha'penny Bridge and skyline behind it, rich natural greens with restrained gold — no leprechaun, no pot of gold, no rainbow. Shipped as `st-patricks-day-hero-832.webp` + `st-patricks-day-hero-640.webp` (WebP q88) with the 832 × 467 PNG source retained, rendered through `<img srcset>` at ≤ 420 px CSS with intrinsic width/height and PT/EN alt text; the drawn shamrock survives as the kicker mark. No text, logo or button is baked into the image. |
| **Palette / tokens** | `--ce-primary #123e2c` (deep pine) · `--ce-secondary #2f6b4f` (moss) · `--ce-accent #c8a24a` (antique gold) · `--ce-surface #f6f4ea` (limestone white). Cream text on pine measures about 11:1; the gold kicker about 5:1. |
| **Motion / energy** | **moderate**: ambient 45–90 s apart, 3–6 s, one at a time, **session cap 5**. The shamrock settles once on first view in a 120 ms lobe stagger — opacity only, because each lobe already carries its own `rotate()` and a transform animation would tear the plant apart. Nothing loops. |
| **Copy voice** | Welcoming and civic: the day is Ireland's and this community is a guest at it. PT: "**São Patrício, a Irlanda e nós** — no dia 17 de março a Irlanda abre as portas." CTA: **Ver a programação**. EN: "**St Patrick's Day, Ireland and us**." CTA: **See the programme**. |
| **Modules** | Homepage **welcome dialog** (opens once per tab session; the signed preview auto-opens it) + site-wide ambient. **No landing page**: three non-duplicative modules cannot be populated yet without duplicating the events archive, so the empty-landing-page rule (§3.7) applies. |
| **Do not** | No leprechauns, no pots of gold, no cartoon rainbows. Never reduce Irish culture to a green costume. Never reuse the Carnival palette. Never state or imply that this community organises the parade. |
### 1.5 `valentines_day` — implemented, ONE package and TWO occasions

| Field | Content |
|---|---|
| **Occasion summary** | Two distinct annual event records share this one visual identity: **international Valentine's Day (7–14 February)** and **Dia dos Namorados (12 June)**. The records keep separate windows and separate occurrence years; the package supplies only the shared visual language, and the record supplies the occasion's copy. |
| **Signature motif** | **One heart and a thread.** A single continuous line draws the heart and then leaves the tip as a loose thread — editorial and drawn, never a glossy 3D heart and never a cupid (`valentines_day/motif.php`). **Supplied hero artwork (approved), ONE image for both occasions:** one red satin ribbon curled into a heart on a stone ledge, Dublin's Ha'penny Bridge and a Rio de Janeiro mountain across the water at sunset, in a romantic rose/red/blush palette. Shipped as `valentines-day-hero-832.webp` + `valentines-day-hero-640.webp` (WebP q88) with the 832 × 467 PNG source retained, rendered through `<img srcset>` at ≤ 420 px CSS with intrinsic width/height and PT/EN alt text; the drawn heart survives as the kicker mark. The two occasions share the image and never the copy, and no text is baked into it. |
| **Palette / tokens** | `--ce-primary #6b1f2e` (wine) · `--ce-secondary #b76b81` (dusty rose) · `--ce-accent #d9a08d` (rose gold) · `--ce-surface #fdf5f2` (cream). `--ce-secondary` reaches only ~3.6:1 on cream, so it is used for hairlines and artwork only; kicker text uses the private `--ce-vd-kicker` (~6:1). |
| **Motion / energy** | **calm**: ambient 60–120 s apart, 2–4 s, one at a time, **session cap 3**. The line draws itself once in 900 ms using `pathLength="1"` and a `stroke-dashoffset` animation — no measurement, no layout read, no loop, no replay. |
| **Copy voice** | Warm and understated, and each occasion keeps its **own** name. International PT: "**Valentine's Day: 14 de fevereiro** — as relíquias de São Valentim estão em Dublin, na Whitefriar Street." CTA: **Ver onde comemorar**. EN: "**Valentine's Day in Dublin**." Dia dos Namorados PT: "**Dia dos Namorados: 12 de junho** — junho é o mês de Santo Antônio, o santo casamenteiro." EN: "**Dia dos Namorados, 12 June**". |
| **Modules** | Homepage **welcome dialog** (one per occasion, each with its own tab-session dismissal) + site-wide ambient. **No landing page yet**: neither occasion has three non-duplicative modules. |
| **Do not** | Never merge the two records or treat them as translations of each other. **Never translate "Dia dos Namorados" as "Valentine's Day"**: in Brazil they are different dates, and 14 February is called "Valentine's Day" there. No glossy hearts, no cupids, no pink-on-pink contrast failures. Never reuse the Carnival or the Christmas palette. |

### 1.6 `easter` — implemented

| Field | Content |
|---|---|
| **Occasion summary** | Páscoa / Easter in Ireland, using the engine's Easter rule with a **10-day lead-in** through Easter Sunday (`variable_annual` + `easter`). The occurrence is still calculated from the Gregorian computus, so the window moves by itself every year; only the lead-in length is configured. |
| **Signature motif** | **One painted egg, opening into new growth.** A hand-painted egg — three pastel bands, a wax-resist zigzag, painted dots — with a single sprig growing out from behind its crown (`easter/motif.php`). Renewal, not confectionery. **Supplied hero artwork (approved):** one decorated ivory egg cracked open around a glowing green sprout, white lilies and pale-pink blossom in spring grass, with an Irish round tower and a Rio de Janeiro mountain across the bay — airy soft greens, ivory, pale pink and subtle gold. Shipped as `easter-hero-832.webp` + `easter-hero-640.webp` (WebP q88) with the 832 × 467 PNG source retained, rendered through `<img srcset>` at ≤ 420 px CSS with intrinsic width/height and PT/EN alt text; the drawn egg survives as the kicker mark. No text is baked into the image, and the copy still names both hemispheres. |
| **Palette / tokens** | `--ce-primary #3f5a3f` (sage ink) · `--ce-secondary #a3677d` (muted rose) · `--ce-accent #c9a24d` (wheat) · `--ce-surface #f7f4ec` (linen). The pastels (mint `#cfe3d4`, blush `#f0d3da`, butter `#f5e7c2`) live in private art tokens. `--ce-secondary` is artwork-only (~4.3:1); kicker text uses `--ce-ea-kicker` (~6:1). |
| **Motion / energy** | **calm**: ambient 60–120 s apart, 2–4 s, one at a time, **session cap 3**. The sprig unfurls once in 1000 ms with the leaves settling last (180 ms stagger). Nothing loops, nothing replays. |
| **Copy voice** | Gentle and hopeful, and honest about the two hemispheres. PT: "**Páscoa, tempo de recomeçar** — a Irlanda acorda na primavera enquanto o Brasil entra na luz do outono." CTA: **Ver a agenda da Páscoa**. EN: "**Easter, a season of renewal**." CTA: **See the Easter calendar**. |
| **Modules** | Homepage **welcome dialog** (opens once per tab session; the signed preview auto-opens it) + site-wide ambient. **No landing page yet**: the empty-landing-page rule (§3.7) applies until three real modules exist. |
| **Do not** | Never reduce Easter to chocolate eggs. **Never call it spring for Brazil**: Easter falls in autumn there. No bunny mascot as the main motif and no Halloween-style darkness. The copy states traditions and never preaches at the visitor. |
### 1.7 `mothers_day` — implemented, ONE package and TWO occasions

| Field | Content |
|---|---|
| **Occasion summary** | Two distinct annual event records share this one visual identity: **Mothering Sunday in Ireland (fourth Sunday of Lent)** and **Dia das Mães in Brazil (second Sunday of May)**. Separate records, separate windows. **Neither date is computed** — see the scheduling note in §4. |
| **Signature motif** | **One cradle thread.** A single drawn line loops into a shallow cradle, loops again inside it and rises into a two-leaf sprig (`mothers_day/motif.php`). Deliberately not a mother-and-child silhouette and not a ribbon: the same line has to honour mothers, grandmothers, aunts, godmothers, chosen family — and readers who have lost their mother or are not mothers themselves. **Supplied hero artwork (approved), ONE image for both Sundays:** one golden heart-shaped vine frame filled with pink and ivory flowers and botanical foliage on a stone ledge, with an Irish round tower and a Rio de Janeiro mountain across the bay — gentle and affectionate, not a commercial gift advertisement. Shipped as `mothers-day-hero-832.webp` + `mothers-day-hero-640.webp` (WebP q88) with the 832 × 467 PNG source retained, rendered through `<img srcset>` at ≤ 420 px CSS with intrinsic width/height and PT/EN alt text; the drawn cradle thread survives as the kicker mark. No text is baked into the image. |
| **Palette / tokens** | `--ce-primary #1f3d43` (deep pine-teal) · `--ce-secondary #9c6a4e` (clay) · `--ce-accent #c98b3f` (ochre) · `--ce-surface #fbf6ee` (warm linen). `--ce-secondary` is artwork-only (~4.3:1); text uses `--ce-md-kicker` (~5.7:1). |
| **Motion / energy** | **calm**: ambient 60–120 s apart, 2–4 s, one at a time, **session cap 3**. The line draws itself once in 1100 ms. The ambient decoration is the smallest and most outboard in the whole set — a requirement, not a preference, because this occasion can land on someone who is grieving. |
| **Copy voice** | Quiet and inclusive. Irish EN: "**Mothering Sunday** — in Ireland it falls on the fourth Sunday of Lent, so the date moves every year." CTA: **See Mothering Sunday ideas**. PT: "**Mothering Sunday na Irlanda**." Brazilian PT: "**Dia das Mães** — no Brasil é sempre o segundo domingo de maio." CTA: **Ver ideias para o Dia das Mães**. EN: "**Dia das Mães**." |
| **Modules** | Homepage **welcome dialog** (one per occasion, each with its own tab-session dismissal) + site-wide ambient. **No landing page yet.** |
| **Do not** | Never assume the two dates coincide, never derive either from the other or from Easter, never merge the records. No "perfect mother" idealisation, no pink-ribbon aesthetics, no gift-shop clichés. Never assume the reader is a mother, has a mother, or wants to celebrate. |

## 2. Planned briefs (not implemented)

Each entry below is an editorial brief only. Shipping one means creating the package
(§5.1 of [`commemorative-events.md`](commemorative-events.md)), not only the event
record.

### 2.1 `carnival`, `festa_junina`, `brazil_independence`

These three have **no event record yet**. Their briefs live in the calendar rows
below and in r10 §7.12; creating them is editorial work plus a developer turn.

- `carnival` — one feather, vibrant palette, playful. **Dates are entered or updated
  manually each year in wp-admin. There is no Carnaval date formula.**
- `festa_junina` — one bandeirinha, warm palette, moderate. Annual default 1–30 June;
  an editor may refine the window.
- `brazil_independence` — one flag stripe, green/yellow/blue, moderate. 1–7 September.

## 3. Content-operations policy (r10 §7.13)

1. **PT canonical authorship.** The PT copy is written on the canonical PT record.
2. **EN is a translation or an adaptation.** The editor decides per event, based on
   the audience, and records the decision and its rationale in `_ce_description`
   (internal, untranslated).
3. **Shared vs translated.** Scheduling, priority, package selection and
   `_ce_year_precedence` are shared and stored once on the PT record. Titles,
   headings, subheadings, CTA labels and CTA URLs are translated.
4. **Two reviews.** (1) content review — editor plus a community reviewer for
   culturally specific occasions (Carnival and Festa Junina especially); (2) technical
   review — preview in both languages, desktop and mobile, light and dark, reduced
   motion on.
5. **Quarterly calendar review.** The content editor owns the calendar and reviews it
   every quarter. Movable dates are updated manually in wp-admin.
6. **Reuse, never duplicate.** Modules surface existing records; the reuse map is
   part of each brief (§1.2 above shows a complete one).
7. **Empty-landing-page rule.** A landing page exists only when at least **three**
   real, non-duplicative modules can be populated. Otherwise the event uses the hero
   and the ambient layer only.
8. **Archival.** A landing page is never unpublished after its window; it is excluded
   from the sitemap unless inclusion is explicitly approved.
9. **Bilingual completeness.** An event is not marked reviewed until both languages
   exist or a PT fallback is explicitly accepted in `_ce_description`.


## 4. Content calendar and overlap watchlist

The calendar is an **editorial planning aid**, never a date-calculation engine. It
lists event records, not a promise that every package ships.

> **A seeded record keeps the configuration it was created with.** The seed is
> idempotent and never updates an existing record, so changing a default in code
> (a lead-in, a rule) only affects *fresh* installs. After such a change, open the
> canonical PT record in wp-admin → *Eventos Comemorativos* → **Agendamento** and set
> **"Dias de antecedência (0–120)"** to the same value, then confirm the recomputed
> window shown in the *Janela calculada* panel. This matters right now for Easter,
> whose lead-in moved from 15 to 10 days.

| Month | Event | Window / date operation | Package | Landing page |
|---|---|---|---|---|
| January | New Year (tail) | 1 January; same occurrence as the preceding 26–31 December window | `new_year` **(implemented)** | `/ano-novo/` (page record not yet created) |
| February | Valentine's Day (international) | 7–14 February | `valentines_day` **(implemented)** | none — empty-landing rule |
| February/March | Carnaval | **entered or updated manually for each occurrence year** | `carnival` (planned) | `/carnaval/` (planned) |
| March | St. Patrick's Day | 3–17 March | `st_patricks_day` **(implemented)** | none — empty-landing rule |
| March/April | Easter | the engine's Easter rule, **10-day lead-in** through Easter Sunday (2027: **18–28 March**, opening after St Patrick's Day) | `easter` **(implemented)** | none — empty-landing rule |
| March/April | **Mothering Sunday (Ireland)** | **fourth Sunday of Lent — the `_ce_date` is updated by an editor every year; never derived from Easter** | `mothers_day` **(implemented)** | none — empty-landing rule |
| May | **Dia das Mães (Brazil)** | **second Sunday of May — the `_ce_date` is updated by an editor every year** | `mothers_day` **(implemented)** | none — empty-landing rule |
| June | Festa Junina | 1–30 June (annual default; the editor may refine) | `festa_junina` (planned) | `/festa-junina/` (planned) |
| June | Dia dos Namorados | 12 June | `valentines_day` **(implemented)** | none — empty-landing rule |
| September | Brazilian Independence | 1–7 September | `brazil_independence` (planned) | `/independencia/` (planned) |
| October | Halloween | 16–31 October | `halloween` **(implemented)** | none in this release |
| December | Christmas | 10–25 December | `christmas` **(implemented)** | `/natal/` · `/en/christmas/` **(implemented)** |
| December | New Year (head) | 26 December–1 January; the occurrence year is the January end year | `new_year` **(implemented)** | `/ano-novo/` (page record not yet created) |

### The two Mother's Day dates — a scheduling note

The engine supports **four** rules and no more: `fixed_annual` (`MM-DD` plus a
lead-in), `variable_annual` (`easter` only), `window` (`MM-DD → MM-DD`) and `one_off`
(`Y-m-d`). **Neither Mother's Day date is expressible by any of them as a formula:**

- Mothering Sunday is the **fourth Sunday of Lent**, so it moves with Easter and lands
  anywhere from early March to early April;
- Dia das Mães is the **second Sunday of May**, so it moves inside a seven-day band.

The approved handling is therefore:

1. Both records use **`fixed_annual`** with a lead-in, and the editor **updates
   `_ce_date` (and, where it matters, the lead-in) once per year** in wp-admin →
   *Eventos Comemorativos*. This is the existing supported mechanism; it needs no code
   change and no new rule.
2. **The date is never approximated with an Easter lead-in window.** A `variable_annual`
   + `easter` record plus a lead-in would put the band on the wrong day in most years
   and would collide with the Easter package; that is explicitly rejected.
3. **No new scheduling rule is added** for this. Extending the scheduler is an
   architecture expansion that requires separate, explicit approval
   (`.agents/skills/wp-commemorative-event/SKILL.md`).

Known dates for the near term, so an editor never has to compute them:

| Occurrence year | Mothering Sunday (IE) | Dia das Mães (BR) |
|---|---|---|
| 2027 | 7 March | 9 May |
| 2028 | 26 March | 14 May |
| 2029 | 11 March | 13 May |

A wrong date is a **content** defect, not a code defect: the package renders correctly
whenever the record's window is right, and `conexao_commemorative_admin_overview()`
shows the resolved window in the editor so the mistake is visible before publishing.


### Manual overlap watchlist

**The engine never detects or calculates an overlap.** When two events are
eligible at the same time, the editor opens the event that should win and ticks the
annual-precedence box for that occurrence year. Nothing else changes: the checkbox
orders already-eligible events, it never changes a date or an eligibility.

| Events to review | When | Admin action |
|---|---|---|
| Carnaval and Valentine's Day (international) | before the February occurrence | update Carnaval's date/window manually; if both are eligible, tick the annual-precedence box on the event that should win |
| **Mothering Sunday and Easter** | before March/April | the Irish Mothering Sunday moves with Easter and can fall inside the Easter lead-in window; if both are eligible, tick the annual-precedence box on the event that should win that year |
| Easter and St. Patrick's Day | before March/April | review the actual windows; set a preference only if they overlap. **With the 10-day lead-in, Easter opens on 18 March in 2027 (after St Patrick's Day), but Easter can fall as early as 22 March, so in a year where Easter Sunday is 27 March or earlier the Easter window still begins on or before 17 March** — in such a year, tick the annual-precedence box for whichever event should win |
| **Dia das Mães and Festa Junina** | before May/June | normally no overlap; if the June window is extended into May, review both and set a preference |
| Festa Junina and Dia dos Namorados | before June | review the configured June window; set a preference if the overlap needs a winner |
| Christmas and New Year | before December | no normal overlap is expected; verify the 25/26 December handover and the New Year occurrence year |

_Last verified: 2026-12-10 by the Christmas two-skies experience change (the christmas brief now documents the five-chapter landing narrative, the post-dismissal compact band and the star-only ambient; the calendar and overlap watchlist were re-read and are unchanged)_
