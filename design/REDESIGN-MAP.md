# AIFL — Asset Inventory & Route-by-Route Redesign Map

> **Historical design plan:** describes the pre-redesign state (light theme, `#2447E0`) and the staged migration. The redesign was implemented; current specification: `docs/TECHNICAL-DOCUMENTATION.md`.

Companion to `design/ART-DIRECTION.md`. This map covers **how the approved direction would be
applied to the assessed PHP application**, stage by stage, without replacing its architecture or
business logic.

> **Status update (2026-11-28):** the guest homepage is now integrated at `/` as a
> presentation-only change; see `design/INTEGRATION-NOTES.md`. The staged plan below remains the
> proposal for the authenticated application areas.

---

## 0. Non-negotiable implementation rules

1. **Keep PHP 8.4 + MySQL 8.4 + Apache + Docker.** No React/Next/Vite/build step. Plain CSS and
   vanilla JS only, loaded through `asset_url()`.
2. **Do not change** the schema, migrations, seed data, session handling, CSRF, validation,
   redirects, form field names, role checks, lifecycle transitions, status enums or the simulated
   payment rules. UI work must not touch those code paths.
3. **Reshell, don't rewrite.** Existing routes emit markup with stable classes (`panel`, `card`,
   `badge`, `button`, `metric`, `hero`, `grid`, `table`). Stage 1 restyles those classes so every
   page improves before its markup is touched.
4. **Raw status enums stay raw in data and logic.** Human labels may sit beside them; the
   `SUBMITTED_FOR_REVIEW` value must never become `IN_REVIEW` (that is a dispute value).
5. **Progressive enhancement.** All actions are ordinary forms/links that work without JS. JS
   adds the mobile menu, tabs, reveals and hero canvas.
6. **Two shells, one system**: dark marketing shell for guests (`/`, `/login`, `/register`), light
   application shell for authenticated areas. Same tokens, type scale and components.

---

## 1. Asset inventory

### 1.1 What exists today

| Path | Role today | Proposed treatment |
|---|---|---|
| `public/assets/app.css` (1,492 lines) | Single application stylesheet; light theme, blue `#2447E0` accent, generic components | **Evolve in place.** Add the token layer, restyle existing component classes, add new app components. Keep class names so untouched routes immediately inherit the new look. |
| `public/assets/profile.css` | Profile-specific styles | Keep, but align tokens/components with app.css (no competing palette). Merge later only if it simplifies. |
| `public/assets/brand-glyph.svg` | 20 px glyph in header | Owner decision: retain as the app mark or replace with the new AIFL node mark. Do not remove without approval. |
| `public/assets/neural-tree-emblem.png` | Not referenced by PHP/CSS | Leave untouched; candidate for retirement only with owner approval. |
| `public/assets/fonts/README.md` | Explains why `inter-var.woff2` is absent and how the owner adds it | Keep. The licensing decision is the owner’s; the prototype’s test fonts do not change that. |
| `public/favicon.svg` | Blue rounded glyph | Keep unless the brand mark changes; if so, update to the dark prototype mark. |
| `src/bootstrap.php` → `layout()` | Single HTML shell; auto eyebrow + `h1`; header/footer; role nav | **Primary Stage 1 file.** Add shell options, skip link, mobile menu, grouped footer, favicon/theme-color, optional scripts. Preserve auth conditionals and CSRF logout form exactly. |
| `public/index.php` (865 lines) | Router + all views inline | **No route logic changes.** Stage 2+ replaces section markup only. Homepage markup may move to `src/views/home.php` (a pure render function) to keep the router readable. |
| `db/src`, `db/demo_data.sql` | Schema + seeded catalogue | Untouched. Seeded records supply demo content; no new fake data. |

### 1.2 Assets introduced by the prototype (to carry over on approval)

| Prototype file | Purpose | Destination | Licence / notes |
|---|---|---|---|
| `assets/fonts/InterVariable.woff2` | Display + UI type | `public/assets/fonts/inter-var.woff2` (matches existing loader) | SIL OFL 1.1. Owner must accept; keep licence text beside it. |
| `assets/fonts/InstrumentSerif-Italic.woff2` | Single italic accent | `public/assets/fonts/instrument-serif-italic.woff2` | SIL OFL 1.1. Optional: drop for a Georgia italic fallback. |
| `assets/site.css` (marketing parts) | Dark field, hero, bento, showcase, audience, record, CTA, marketing footer | New `public/assets/marketing.css`, loaded only on guest pages | Original work. Tokens shared with app.css via `:root` + `body.marketing`. |
| `assets/site.css` (app/workspace parts) | Workspace frame, light UI mock, chips, tabs | Fold into `public/assets/app.css` components | Original work. |
| `assets/hero.js` | Canvas convergence field | `public/assets/hero-field.js`, homepage only, `defer` | Original. Keep reduced-motion static frame, DPR cap, IntersectionObserver pause. |
| `assets/site.js` (menu/tabs/reveal/spotlight) | Interactions | `public/assets/ui.js`, all pages, `defer` | Original. Delete the `APP_ORIGIN` shim; links become relative routes. |
| `assets/grain.svg` | Procedural grain | `public/assets/grain.svg` | Original. |
| `assets/favicon.svg` | Dark rounded mark | `public/favicon.svg` (only if brand changes) | Original. |
| Six inline category SVGs | Discipline artwork | Keep inline in the homepage view (no requests, scalable, themeable) | Original. |
| `design/prototype/` | Approval artefact | Keep in `design/` as evidence; not served by Apache | — |

No photographic, stock or hotlinked assets are introduced. No third-party JS/CSS.

---

## 2. Shell architecture

### 2.1 Marketing shell (guests)

- Page field `#08090D`, header fixed with blur-on-scroll, footer grouped links.
- Used by: `/` (guest), `/login`, `/register`. `/healthz` stays a bare JSON route.
- `/` currently redirects signed-in users to `/dashboard`. **Preserve this** unless the owner
  explicitly decides otherwise; it is existing behaviour, not a design defect.
- Marketplace links for guests resolve to `/login` or `/register` and say so. No gated data is
  shown on public pages.

### 2.2 Application shell (authenticated)

- Light canvas (`#F6F7F9`), white panels, ink `#0E1014`, hairline `#E6E8EC`, single blue action.
- Dark slim rail/header carries the AIFL mark and role-aware workspace navigation (existing nav
  links and role conditions reused), avatar, profile, log-out form unchanged.
- `layout()` currently injects an eyebrow and `h1` for every page. Proposal: add an options
  argument so a route can supply its own page header (title, meta, actions) without duplicating
  the shell. Default stays exactly as today, so untouched routes are unaffected.
- Status chips: colour + raw enum word (`OPEN`, `ASSIGNED`, `IN_PROGRESS`, `SUBMITTED_FOR_REVIEW`,
  `COMPLETED`, `CANCELLED`; gigs `DRAFT`, `PUBLISHED`, `PAUSED`, `ARCHIVED`; orders `PENDING`,
  `IN_PROGRESS`, `DELIVERED`, `REVISION_REQUESTED`, `COMPLETED`, `CANCELLED`; payments
  `SUBMITTED`, `CONFIRMED`, `REJECTED`).

### 2.3 Layout call sites

`layout()` is called from every route. Stage 1 changes the shell once; all routes inherit it.
For `/`, `/login`, `/register`, the call gains a shell argument (e.g.
`layout($title, $content, 'marketing')`) — no business logic moves.

---

## 3. Route-by-route map

Legend: **M** = marketing shell, **A** = application shell. “Markup” means presentation only.

### 3.1 Guest routes

| Route | Method / role | Current | Target composition | Markup work | Must not change |
|---|---|---|---|---|---|
| `/healthz` | GET | Bare health check | Untouched | None | Response contract |
| `/` | GET, guests | Auto `h1` + hero + three metric cards + three audience cards | Approved homepage: hero convergence, six disciplines, workspace demonstration, 5-step workflow tabs, audience switch, marketplace previews (sign-in links), record timeline, FAQ, CTA | New view (`src/views/home.php` proposed); marketing.css + hero-field.js + ui.js | Redirect of signed-in users; no user data on page; demo labels |
| `/login` | GET | Single panel form | Split layout: brand/convergence panel + compact form card; same fields and autocomplete | Presentation only | Field names, CSRF, error message, redirect |
| `/login` | POST | Inline error panel | Same form with inline alert styling | Style `alert_message` | Credential handling, throttling behaviour |
| `/register` | GET | Single panel form | Split layout with role explanation (client/freelancer) and form; same `<select name="role">` values | Presentation only | Validation, duplicate-email handling, redirect |
| `/register` | POST | Inline errors | Styled alerts | Style only | All rules |
| `/logout` | POST | Redirect | Unchanged | None | CSRF + session destroy |

### 3.2 Dashboard & profile

| Route | Role | Target composition | Markup work | Must not change |
|---|---|---|---|---|
| `/dashboard` | any auth | Role-aware overview: page header, next actions, real counts already queried, recent items | Stage 3 | Queries, role branches |
| `/profile` GET | client / freelancer / staff | Profile workspace: form sections grouped as “Identity / Public profile / Availability”; live preview card | Stage 3 | Field names, maxlengths, selects, `form_value`, save redirect |
| `/profile` POST | client / freelancer | Same layout with inline validation where added | Stage 3 | Validation, DB writes |
| `/profile/portfolio` POST | freelancer | Portfolio URL form inside profile workspace | Stage 3 | Input names, redirect |
| `/profile/catalog` POST | freelancer | Skills/services manager: chip lists + add forms | Stage 3 | Actions, IDs, proficiency enum |
| staff `/profile` | admin/manager | Staff access card | Stage 3 | Copy accuracy about no client/freelancer controls |

### 3.3 Talent directory & projects (auth)

| Route | Role | Target composition | Markup work | Must not change |
|---|---|---|---|---|
| `/freelancers` | auth | Directory: search/filter rail (existing query param only), profile cards with headline, services, real rating if present | Stage 3 | Query, “Not rated” state |
| `/freelancers/{id}` | auth | Public-profile page: identity, rate/availability, services/skills, reviews (real only) | Stage 3 | 404 handling, data exposure limits |
| `/projects` | auth | Project board: cards with status chip, budget range, service, target date; client CTA “Post a project” | Stage 4 | Keyword filter, role-based CTA |
| `/projects/new` | client | Two-column brief builder: form + guidance rail (budget sanity, requirements reminder) | Stage 4 | Field names, min/max rules, “Save draft” → DRAFT |
| `/projects` POST | client | Same form with inline alerts | Stage 4 | Validation/redirect |
| `/projects/{id}` | auth | Brief page: title, service, raw status, client, budget, requirements/skills; proposals rail for owner; proposal form for freelancers; accept controls; draft publish panel | Stage 4 | Visibility rules (`OPEN` or owner), proposal windows, actions |
| `/projects/{id}/publish` | client owner | Inline action → status OPEN | Stage 4 | Requirement/skill preconditions, status history |
| `/projects/{id}/requirements/add` | client owner | Requirement list + add form | Stage 4 | 422 on empty |
| `/projects/{id}/requirements/{rid}/remove` | client owner | Remove control | Stage 4 | Ownership |
| `/projects/{id}/skills/add` | client owner | Skill chip picker | Stage 4 | Ownership |
| `/projects/{id}/proposals` | freelancer | Proposal composer: bid, days, cover note (30+ chars), inline errors | Stage 4 | Bid range, duplicate handling, CSRF |
| `/projects/{id}/proposals/{pid}/withdraw` | freelancer owner | Withdraw control | Stage 4 | Status rules |
| `/projects/{id}/proposals/{pid}/accept` | client owner | Accept confirmation (one proposal; others rejected; project ASSIGNED; assignment + history created) | Stage 4 | Stored procedure call, transaction, redirect |

### 3.4 Assignments, payments, reviews, disputes

| Route | Role | Target composition | Markup work | Must not change |
|---|---|---|---|---|
| `/my/projects` | client | Client project table → cards/rows with status + proposals count | Stage 4 | Query, ordering |
| `/my/assignments` | auth | Assignment list with counterparty + status | Stage 4 | Query, role branch |
| `/assignments/{id}` | client/freelancer/admin/manager | Engagement workspace: status stepper, parties, delivery/revision notes, status history timeline, payment ledger, review cards, dispute panel, available actions | Stage 4 (largest page) | Access check, controls by status/role, CSRF |
| `/assignments/{id}/start` | freelancer | Action button → IN_PROGRESS | Stage 4 | Transition rules |
| `/assignments/{id}/submit` | freelancer | Delivery form (required note) → SUBMITTED_FOR_REVIEW | Stage 4 | Note requirement (422) |
| `/assignments/{id}/complete` | client | Complete control → COMPLETED | Stage 4 | Transition rules |
| `/assignments/{id}/request-revisions` | client | Revision form (required reason) | Stage 4 | 422, history entry |
| `/assignments/{id}/payments` | client | Payment submission form: amount + reference + note; ledger feedback | Stage 4 | Amount ceilings, reference format, simulated-only copy |
| `/assignments/{id}/reviews` | both parties post-completion | One-review-each form (rating, comment) | Stage 4 | Direction rules, uniqueness |
| `/assignments/{id}/disputes` | participant | Open dispute form (subject + details) | Stage 4 | Dispute status rules |
| `/my/payments` | client/freelancer | Ledger view: agreed / confirmed / pending / outstanding per project | Stage 4 | View query, simulated wording |

### 3.5 Gigs & orders

| Route | Role | Target composition | Markup work | Must not change |
|---|---|---|---|---|
| `/gigs` | auth | Gig marketplace: search, service filter, cards with price, delivery, package count | Stage 5 | Query, keyword handling |
| `/gigs/{id}` | auth; owner can see drafts | Gig detail: hero, packages comparison (3 tiers), order form (client), owner publish/pause | Stage 5 | Visibility rules, package fields |
| `/gigs/new` | freelancer | Packaged-service builder with guidance (outcome, deliverables, tiers) | Stage 5 | Field names, min description 50, price/days rules |
| `/gigs` POST | freelancer | Same with alerts | Stage 5 | Validation, DRAFT creation |
| `/my/gigs` | freelancer | Manage list: status, price, orders, pause/publish | Stage 5 | Status toggling rules |
| `/gigs/{id}/status` | owner | Pause/publish action | Stage 5 | Ownership, enum |
| `/gigs/{id}/order` | client | Order composer: choose package, requirements (20+ chars) | Stage 5 | Validation, agreed price snapshot |
| `/my/orders` | auth | Orders list with status + counterparty | Stage 5 | Query |
| `/orders/{id}` | participant | Order workspace: package summary, requirements, delivery note, revision reason, actions | Stage 5 | Access check |
| `/orders/{id}/action` | participant | Accept/start, deliver, request revision, complete, cancel per current rules | Stage 5 | Transition rules, required notes |

### 3.6 Administration & reporting

| Route | Role | Target composition | Markup work | Must not change |
|---|---|---|---|---|
| `/admin/activity` | admin | Operations overview: real counts + recent projects/proposals table | Stage 6 | Queries |
| `/admin/disputes` (+ triage/resolve/dismiss) | admin | Dispute queue with state chips and actions | Stage 6 | Status rules, resolution text |
| `/admin/payments` (+ confirm/reject) | admin | Payment review queue, simulated-principal wording | Stage 6 | Trigger-controlled transitions |
| `/admin/accounts` (+ toggle) | admin | Account table, suspend/reactivate | Stage 6 | Status enum |
| `/admin/services`, `/admin/skills` (+ add/toggle) | admin | Taxonomy manager, active/archived states | Stage 6 | Uniqueness, FK rules |
| `/admin/announcements` (+ publish) | admin | Draft list and publish action | Stage 6 | PUBLISHED timestamp rules |
| `/reports` | admin/manager | Dense report set: summary cards, status tables, monthly tables, service/client/freelancer breakdowns; print-friendly | Stage 6 | Every figure must remain query-derived; 5 % fee estimate stays labelled simulated |
| 404 / 500 fallbacks | all | Styled shells with recovery links | Stage 6 | Status codes |

---

## 4. Staged implementation plan

### Stage 1 — Design foundation (no route rewrites)

1. Add tokens, focus ring, type scale and grain to `public/assets/app.css`; restyle existing
   classes (`button`, `panel`, `card`, `badge`, `metric`, `hero`, `grid`, `table`, `search-bar`,
   `alert`, nav, footer). Keep selectors, add variants.
2. Refactor `layout()`:
   - skip link; brand + role-aware nav (same links/conditions); mobile menu with
     `aria-expanded`; grouped footer with the simulated-payment line preserved;
   - optional shell argument (`marketing` vs `app`) and optional page-header mode; default
     output unchanged for any route not yet migrated;
   - conditional asset loading: marketing.css/hero-field.js only on `/`; ui.js everywhere.
3. Add `public/assets/ui.js` (menu, scroll header, tabs, reveal, spotlight); no dependencies.
4. Font decision: add `inter-var.woff2` at the existing expected path if the owner accepts OFL;
   extend `font_face_css()` for the serif only if it ships; otherwise use Georgia italic.

**Acceptance:** every existing page loads with the new shell and tokens; forms, redirects and
role nav unchanged; no console errors; no horizontal overflow at 360–1440 px; CSS-only diff for
most routes.

### Stage 2 — Public homepage and auth

1. Implement the approved homepage composition (content from the prototype; marketplace cards
   from seeded records only; explicit demonstration labels).
2. Split-screen `/login` and `/register` with unchanged forms and error handling.
3. Nav for guests points at homepage sections where possible; gated destinations resolve to
   `/login`/`/register` with the sign-in note.

**Acceptance:** guest-only behaviour and dashboard redirect preserved; hero renders a static
frame under reduced motion/no JS; Lighthouse a11y ≥ 95; keyboard complete.

### Stage 3 — Auth app shell, dashboards, profiles, directory

App shell + page-header pattern, dashboard variants, profile workspace, professional directory
and public profiles. All fields, maxlengths and enums untouched.

### Stage 4 — Projects, proposals, assignments, payments

The core engagement journey. Components: brief header, proposal list/rail, status stepper,
history timeline, ledger summary, review cards, dispute panel, action bar. One page at a time,
in lifecycle order (list → brief → proposal → assignment → money/reviews/disputes).

**Acceptance:** every simulated lifecycle path still completes; CSRF and validation errors still
render; stored statuses/history identical to pre-redesign runs (compare DB snapshots).

### Stage 5 — Gigs and orders

Marketplace, package comparison, order workspace. Same DB snapshot regression check.

### Stage 6 — Admin, reports, accessibility and regression

Admin queues, taxonomy, announcements, reports (print-friendly, query-derived figures). Then a
full pass: WCAG contrast, focus order, 200 % zoom, 360/390/768/1024/1280/1440 screenshots,
reduced motion, no-JS checks, PHP error log review, DB snapshot diff, and a short before/after
evidence set in `evidence/`.

---

## 5. File-by-file change list (expected)

| File | Change | Risk |
|---|---|---|
| `src/bootstrap.php` | Shell variants, skip link, mobile menu, footer, optional scripts, page-header option; conditional serif face | Medium — single call site, all pages affected; keep default branch byte-compatible where possible |
| `src/views/home.php` (new) | Pure render function for the homepage (escaped output only) | Low |
| `public/index.php` | Homepage route calls the view; per-route markup replacements in stages 3–6; auth/login/register presentation | Medium — presentation only; review each diff for untouched logic |
| `public/assets/app.css` | Tokens + reskin + app components | Medium — keep class names; visual regressions caught by screenshots |
| `public/assets/marketing.css` (new) | Marketing shell styles | Low — guest pages only |
| `public/assets/ui.js` (new) | Menu, tabs, reveal, spotlight | Low — progressive enhancement |
| `public/assets/hero-field.js` (new) | Canvas field, static fallback | Low — decorative, paused offscreen |
| `public/assets/fonts/*` | Font files + licences (owner approval) | Licensing decision, not technical |
| `public/assets/grain.svg`, `public/favicon.svg` | Small originals | Low |
| `public/assets/profile.css` | Token alignment | Low |
| `db/**` | **No changes** | — |
| Dockerfiles / compose | **No changes** | — |

---

## 6. Verification plan per stage

- **Functional:** re-run the lifecycle scripts against a copy of the seeded DB; compare status
  history, payment rows, review uniqueness and redirects before/after. UI diffs must not alter
  data outcomes.
- **Visual:** CDP screenshots at 1440/1280/1024/768/390/360 for `/`, dashboard, project brief,
  assignment, gig detail, order, admin queue, reports; overflow probe = 0.
- **Accessibility:** keyboard-only run of menu, tabs, FAQ and all forms; focus visibility;
  emulated `prefers-reduced-motion`; 200 % zoom; contrast checks on muted text over both shells.
- **Performance:** no new external requests; fonts `font-display: swap`; hero canvas capped at
  DPR 1.75 and paused offscreen; JS deferred; CSS stays a single app stylesheet plus one guest
  stylesheet.
- **Integrity:** no fabricated marketplace metrics anywhere; demo labels on seeded content;
  simulated payments stated wherever amounts appear.

---

## 7. Rollback

Each stage is a separate commit (or patch set) limited to shell/CSS/markup. `db/` and Docker are
never touched, so reverting a stage restores the previous presentation with the same data. If a
route’s markup rewrite causes issues, its logic remains intact and the route can fall back to the
Stage 1 shell by reverting that route’s view block only.

---

## 8. Implementation status (2026-11-28)

All staged work is complete. The homepage integration is preserved verbatim; the application
adopted its system instead of introducing a second one.

| Stage | Delivered |
|---|---|
| 1 — Foundation | Tokens, typography, buttons, inputs, panels, badges, tables, empty states and responsive rules in `public/assets/app.css`; licensed Inter / Instrument Serif in `public/assets/fonts/`. |
| 2 — Public/auth | Split-screen `/login` and `/register` with real POST, CSRF, role radios (`CLIENT` / `FREELANCER`), password toggle and inline validation; signed-in visitors redirect to `/dashboard`. |
| 3 — Shell & workspaces | Sidebar/topbar shell, persisted collapse, mobile drawer, role navigation, account menu. Client and freelancer dashboards built from real queries; admin and manager overviews. |
| 4 — Profile & directory | Sectioned profile settings with live preview, catalog and portfolio management; talent directory and public profile; project marketplace, brief page, proposal comparison and draft publishing. |
| 5 — Delivery | Assignment workspace (timeline from `project_status_history`, controls by role/state, simulated ledger, reviews, disputes) and payment summaries. |
| 6 — Gigs & orders | Gig marketplace, detail with packages, draft creation, status control, order queue and order detail actions. |
| 7 — Admin & reports | Activity, accounts, catalog, payments, disputes, announcements; reports with accessible bar/column charts from recorded data, simulated-payment disclaimer and preserved tables. |
| 8 — Verification | PHP lint; per-role GET sweep; full project, payment/review/dispute and gig/order lifecycles; role isolation; CSRF rejection; signed-in auth redirects; 1440/1024/768/390/360 overflow probes; screenshots of auth, dashboards, marketplaces, details, admin, reports and 404. Defects found are listed in `design/INTEGRATION-NOTES.md` §7. |

No route, query, field name, hidden input, session, CSRF check, authorisation rule, redirect or
lifecycle constraint was changed to achieve the visual result.
