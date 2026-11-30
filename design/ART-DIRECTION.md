# AIFL — Art Direction: “Intelligence in Motion”

Status: **design record (implemented)** — historical; current specification: `docs/TECHNICAL-DOCUMENTATION.md`. This document describes the visual system implemented in `design/prototype/`. It is design guidance, not replacement code for the assessed application.
The guest homepage is now served by the PHP app at `/` (see `design/INTEGRATION-NOTES.md`); the
authenticated pages remain unchanged.

---

## 1. Reference analysis — what was actually verified

The brief cited Factura (https://getfactura.app/) and three Dribbble shots. Direct fetching of
Dribbble returned no usable content (connection reset / empty responses), so **no Dribbble claim
below is treated as verified**. Factura was inspected in a real browser (text, computed styles,
DOM, canvases). Only observations that could be re-checked on the live page inform the direction.

**Verified on Factura**

- Near-black page field with a single dark hero; product UI is shown as a lit, light-surface
  object inside the dark page, not as a screenshot on a marketing gradient.
- Display type is a humanist sans with tightly negative tracking; supporting serif appears as a
  short italic accent rather than a second typeface for body copy.
- A large procedural 3D/2D scene occupies the hero’s right side; it reads as a system diagram
  (nodes, strands, depth), not as a decorative blob.
- Section rhythm: statement headline left, short explanatory paragraph right; generous vertical
  spacing; hairline separators; numbered, low-chroma eyebrow labels.
- Colour is almost monochrome, with one cool accent and one warm accent used sparingly for
  signal (state, side of the marketplace) rather than decoration.
- Motion is slow, continuous and low-amplitude in the hero; UI interactions are quick and
  understated. No scroll-jacking, no cursor-follower gimmicks.

**Assumed / deliberately not copied**

- Any specific Factura layout proportions, copy, illustrations, 3D assets, logo or brand colour.
- Dribbble compositions (unverified). The three shots were used only as a stated mood input.

**What AIFL must not inherit from Factura**: its name, marketing copy, illustrations, source,
videos, 3D assets or exact compositions. AIFL gets its own narrative and procedural artwork.

---

## 2. Gap analysis — current AIFL vs. target

| Area | Current assessment build | Target direction |
|---|---|---|
| Field | Light, near-white pages; blue `#2447E0` primary | Obsidian marketing field; product shown as a light “lit object” |
| Type | System UI stack (self-hosted Inter file is absent, so system font renders) | Inter Variable display + UI at 500 weight, tight tracking; Instrument Serif italic accent |
| Hero | Text-only statement, generic buttons | Statement + procedural convergence field that carries the concept |
| Category story | Service list / plain cards | Six art-directed discipline cards with bespoke diagrams |
| Product proof | Plain forms and tables | Real HTML/CSS workspace frame using seeded records, labelled demonstration |
| Workflow | Prose / list of steps | Five interactive, keyboard-accessible steps with the actual interface for each |
| Audiences | One narrative for both sides | Explicit client/freelancer switch with blue/orange signal |
| Trust | Footer disclaimer only | “Every step leaves a record” timeline + payment simulation note |
| Motion | None (transitions only) | Purposeful reveal, tab and hero motion; reduced-motion parity |
| Depth | Flat panels | Hairline borders, soft inner light, grain at 4–5 %, no glassmorphism |
| Imagery | Embedded raster emblem | Vector/procedural only; no stock photography, no hotlinks |

The gap is not “add gradients”. It is **hierarchy, narrative order and material quality**: the
marketplace story moves from capability → proof → process → record → action.

---

## 3. The concept

**Intelligence in Motion.** A marketplace is a convergence: client intent and specialist craft
arriving as separate streams and resolving into a structured lattice — a working relationship
with a visible record. This single idea drives the hero artwork, the category diagrams, the
blue/orange audience split and the record timeline.

- **Electric blue `#608BFF` = client intent / system signal.**
- **Warm orange `#F18C62` = specialist craft / human accent.**
- Blue and orange are signalling colours. They must never be the only carrier of meaning:
  statuses are written in words as well as coloured.

The page is composed like a product essay, not a landing-page checklist:
hero → disciplines → workspace proof → process → audiences → marketplace texture → record →
questions → invitation.

---

## 4. Foundations

### 4.1 Colour tokens (implemented in `assets/site.css`)

| Token | Value | Role |
|---|---|---|
| `--bg` | `#08090D` | Page field (obsidian) |
| `--bg-deep` | `#06070A` | Footer, hero edge falloff |
| `--surface` | `#101218` | Panels, cards |
| `--surface-2` | `#181B24` | Raised surfaces, active tab |
| `--surface-3` | `#0C0E13` | Inset mock chrome |
| `--line` | `#232630` | Default hairline |
| `--line-strong` | `#333846` | Hover / emphasis hairline |
| `--text` | `#F5F5F7` | Primary text |
| `--muted` | `#A5A8B3` | Body copy |
| `--dim` | `#747987` | Micro labels, secondary meta |
| `--blue` / `--blue-bright` | `#608BFF` / `#83A4FF` | Client signal, primary action |
| `--orange` | `#F18C62` | Freelancer signal, serif accent, eyebrow numerals |
| `--green` | `#57D9A3` | Success/confirmed only (payment simulated) |
| Light app | `--app-surface #FFFFFF`, `--app-bg #F6F7F9`, `--ink #0E1014` | The embedded product UI |

Rules: no more than ~5 % of any viewport is accent colour; accents never sit on light app
surfaces except as the app’s own single primary blue; the dark field never uses pure black text
surfaces.

### 4.2 Typography

- **Inter Variable** (weights 100–900; UI 400/500/600). Display headings use **500**, not 700:
  premium restraint comes from weight and tracking, not size alone.
- Display scale: `--display: clamp(3.1rem, 7.1vw, 5.6rem)`, line-height 0.98, tracking −0.048em,
  optical alignment via a small negative left margin.
- Section: `--h2: clamp(2rem, 3.7vw, 3.25rem)`; card headings 1.625rem/1.14; body 1.0625rem;
  small 0.875rem; micro caps 0.6875rem with 0.12–0.16em tracking.
- **Instrument Serif italic** appears once per section at most: the word *opportunity* in the
  hero, and never as body copy. It is the human/warm counterpoint to the technical grid.
- Numerals are tabular wherever figures or times are compared (budgets, rates, days, status
  counts).
- Font files in the prototype (`assets/fonts/`) are test copies with their OFL licence texts.
  See §9 before moving them into `public/`.

### 4.3 Surface, depth, imagery

- Depth comes from **one hairline border + one soft radial light + grain**, not from drop-shadow
  stacks or glass blur.
- Grain: `assets/grain.svg` (feTurbulence), tiled at 160 px, 4–5 % opacity, `soft-light`. It sits
  on hero and CTA only.
- Charts and category art are **procedural SVG**: no raster illustration, no stock imagery, no
  external images, nothing hotlinked. All artwork is original to this prototype.
- The product workspace deliberately flips to light surfaces. It is the one “real object” on the
  page; the contrast is the argument.

### 4.4 Layout

- Container 1240 px + fluid gutter 20–48 px. Section rhythm `clamp(84px, 10vw, 148px)`.
- Marketing grids: 12 columns for the discipline bento (7/5, 5/7, 4/4/4 rows); 5-column record
  timeline; two-column FAQ with a sticky intro on desktop.
- Nothing relies on fixed pixel widths for content columns; breakpoints at 1100 / 900 / 720 /
  460 px. Tested at 1440, 1280, 1024, 768, 390 and 360 px; horizontal overflow probe returns 0.

---

## 5. Signature moments and animation specification

Every animation must answer: *what relationship does this reveal?* If it only adds sparkle, cut it.

| Moment | Behaviour | Timing / easing | Reduced motion |
|---|---|---|---|
| Hero convergence field | 96-node Fibonacci-sphere lattice; blue and orange streams travel Bézier paths into the core; depth-scaled nodes; core pulse; pointer parallax ≤ 18 px | Continuous rAF, throttled ~15 ms/frame; DPR capped 1.75; pauses offscreen | One static frame drawn immediately; no loop |
| Hero fallback | Inline SVG constellation behind canvas | — | Always visible |
| Scroll reveal | Sections/cards translate 16 px + fade | 620 ms, `cubic-bezier(.2,.7,.25,1)`, staggered ≤ 280 ms | No transform; content visible |
| Header | Hairline + blur strengthen after 8 px scroll | 300 ms | Still applies (no motion) |
| Discipline card spotlight | Radial 340 px light follows fine pointer | 300 ms opacity | Disabled on coarse pointers and reduced motion |
| Workflow tabs | Panel swap + active step indicator | 200 ms crossfade; indicator instant | No crossfade |
| Audience switch | Panel swap; flow diagram changes blue↔orange signal | 220 ms | Instant |
| FAQ | Native `<details>` disclosure; +/− rotates | 200 ms | Instant |
| Mobile menu | Panel expands under header; Escape closes | 220 ms | Instant |

Explicitly rejected: scroll-jacking, scroll-linked pinning, hero autoplay video, marquees,
cursor-follow blobs, number count-ups, parallax on body copy.

---

## 6. Accessibility commitments

- Semantics first: one `h1`; section `h2`s; ordered list for the record timeline; `<dl>` for hero
  facts; native `<details>` for FAQ.
- Tabs are real tabs: `role="tablist"`, roving `tabindex`, `aria-selected`, `aria-controls`,
  `hidden` panels, Arrow/Home/End navigation. Verified by script.
- Skip link, visible `:focus-visible` ring (`0 0 0 2px bg, 0 0 0 4px #A9C1FF`), 44 px minimum
  tap targets on coarse pointers.
- Colour is never the only signal: status pills contain the raw status word
  (`OPEN`, `SUBMITTED`, `ASSIGNED`, `SUBMITTED_FOR_REVIEW`, `COMPLETED`).
- Contrast: `#A5A8B3` on `#08090D` ≈ 7.9:1; `#747987` on `#08090D` ≈ 4.6:1 for ≥ 11 px caps
  labels; accent text is used at large sizes or doubled with a label.
- `prefers-reduced-motion` renders the hero once and removes transforms; verified with emulated
  media.
- Canvas is decorative: `aria-hidden`, `pointer-events: none`, and the SVG fallback remains if
  JavaScript is unavailable (`.no-js` class removed only after boot).

---

## 7. Content integrity rules applied in the prototype

- No invented metrics, ratings, testimonials, client logos or badges.
- Marketplace cards use only seeded demonstration records (project, gig, freelancer) and are
  labelled “Demonstration records from the seeded catalogue.”
- Workspace mock is labelled “DEMONSTRATION”; caption states it uses seeded sample data and shows
  no live account information.
- Payments are described as simulated everywhere they appear, matching the real ledger behaviour.
- Public pages show only public catalogue fields. Sign-in gates are explicit
  (“Marketplace pages open after sign-in”).
- Raw status enums are preserved as data; friendly labels may wrap them but never replace them in
  state logic.

---

## 8. Anti-patterns deliberately avoided (spec §15)

- Purple/indigo gradient hero on white; generic “AI sparkle” icons.
- Glassmorphism everywhere; floating 3D blobs; tilted dashboard screenshots.
- Fake social proof, fake statistics, invented testimonials.
- Stock photography or hotlinked reference assets.
- Motion that withholds content or hijacks scrolling.
- A second marketing font for body copy; more than one accent per message.

---

## 9. Prototype files, preview and known limitations

```
design/prototype/
  index.html                 full homepage composition
  assets/site.css            tokens, layout, components, responsive rules
  assets/site.js             menu, tabs, reveal, spotlight, app-link origin shim
  assets/hero.js             canvas convergence field with static fallback
  assets/grain.svg           procedural grain
  assets/favicon.svg         dark rounded AIFL mark
  assets/fonts/              Inter Variable + Instrument Serif Italic, OFL texts
```

Preview: `cd design/prototype && python -m http.server 8090`, then open
`http://localhost:8090/`. Screenshot evidence: `evidence/design-v1/` (1440/768/390 full pages,
hero and section crops).

Limitations to settle at approval:
1. **Integration**: CTA links currently rewrite to `http://localhost:8080` via `site.js`. In the
   real app they become relative routes and the shim is deleted.
2. **Fonts**: the assessed app’s loader expects `public/assets/fonts/inter-var.woff2` and its
   README deliberately leaves the binary to the owner. Moving these fonts in requires the owner
   to accept OFL terms; Instrument Serif would need an equivalent decision (or a Georgia italic
   fallback).
3. **Copy review**: all statements describe real behaviour, but the module owner should approve
   the wording before it replaces assessed content.
4. **Canvas**: the hero field is decorative and capped for performance; it is not a data
   visualisation and must not be read as live marketplace activity.

---

## 10. Approval gates

1. Approve or redirect the art direction and homepage composition (this prototype).
2. Confirm font licensing decision and whether Instrument Serif ships.
3. Confirm the redesign map order (`design/REDESIGN-MAP.md`) and that implementation proceeds in
   stages with the assessed PHP routes left functional at every step.

---

## 11. Application-wide application of the system (implemented 2026-11-28)

The homepage remains the reference and is unchanged. Every authenticated surface now uses the
same tokens and component language, loaded from `public/assets/app.css` with the licensed Inter /
Instrument Serif files in `public/assets/fonts/`.

**Shell.** Fixed sidebar (workspace → role groups → account controls), collapsible to a 72px rail
with icon tooltips and persisted in `localStorage['aifl-sidebar']`; sticky compact top bar with
role/workspace breadcrumbs that name the current page, role badge, account menu and logout.
Below 1025px the sidebar becomes a drawer opened from the top bar; no fake search or notification
controls were added.

**Page rhythm.** `page-shell` → `page-head` (eyebrow, `h1`, lede) → content. Dense work uses
panels and tables; summaries use `metric-grid` tiles with a single accent per tile; comparisons
use `split-grid` (main + side); records use `stat-row`; payment and amount tables use
`font-variant-numeric: tabular-nums`.

**Components.** `.btn` (`primary`/`ghost`/`sm`/`block`), `.panel` + `.panel-head`, `.filter-bar`
+ `.search-bar`, `.table-wrap` with `scope="col"`, `.ledger`, `.timeline-list` (current event in
green, earlier events in blue), `.chart-row` / `.chart-columns` in blue, orange, green and
neutral tones, project and talent cards, gig cover art derived from the real service name,
package cards, review cards, `.empty-state`, `.badge--info|success|warn|danger|neutral|role`.

**Auth.** Split screen: visual side with wordmark, neural field, blue/orange editorial headline
and three factual bullets; form side fixed to 400–460px with dark inputs, visible labels, blue
focus ring, password visibility toggle and inline role picker. Below 1025px the visual side is
removed and the form leads. `CLIENT` / `FREELANCER` radio values, POST targets, CSRF and existing
validation are unchanged.

**Motion.** Homepage motion is reused only as the neural field on auth and as subtle hover/focus
transitions elsewhere. No particles or canvas sit behind tables, forms, dashboards or reports.
`prefers-reduced-motion` disables the field animation; pages remain complete without graphics.

**Accessibility.** All pages keep the skip link, landmarks, visible focus rings, labelled inputs,
`aria-current` on the active nav item, `scope` on table headers, drawer toggle with
`aria-expanded`, and contrast on the dark palette. Tables scroll horizontally on narrow screens
rather than forcing page overflow.
