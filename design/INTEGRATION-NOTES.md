# Homepage → PHP Application Integration Notes

> **Historical record:** this note describes the 2026-11-28 integration snapshot. The invalid-CSRF behaviour recorded here (500) was later fixed to 403 (typed `CsrfException`). Current behaviour: `docs/TECHNICAL-DOCUMENTATION.md`.

Date: 2026-11-28 · Scope: functional integration only; no backend logic or database changes.

---

## 1. Root cause (verified with evidence)

There were **two separate faults**, not one link problem:

1. **Inactive backend.** Docker Desktop’s daemon was not running, so the `aifl-web-1` container
   was stopped and `127.0.0.1:8080` refused connections. The only live server was a Python
   static server on `:8090` (PID 7908) serving `design/prototype/`.
   - `docker ps -a` showed `aifl-web-1` and `aifl-db-1` exited 10 hours earlier.
   - `netstat` showed only `:8090` listening; `curl :8080` returned code 000 / connection refused.
   - `compose.yaml` maps `127.0.0.1:${APP_PORT}:80` with `APP_PORT=8080`; Apache serves
     `public/` and `.htaccess` routes everything through `index.php`.

2. **Separate frontend origin.** The approved homepage was a standalone prototype, not an app
   view. Its script rewrote auth links to a second origin:
   `design/prototype/assets/site.js` → `APP_ORIGIN = http://localhost:8080`, then replaced every
   `[data-app-link]` href with `http://localhost:8080/...`.
   - Even with Docker running, the page would still be outside the PHP app, and `localhost:8080/`
     would still show the old homepage.

**Conclusion:** stopping the Python server or repointing links to `:8090` cannot work. The correct
fix is to serve the homepage **from PHP at the application origin** and use relative routes.

---

## 2. Changes made (file by file)

| File | Change |
|---|---|
| `public/index.php` | **One line** in the guest `/` branch: the old inline hero `layout(...)` call is replaced by `require dirname(__DIR__) . '/src/views/home.php';`. The signed-in redirect to `/dashboard`, the `exit`, and every other route are untouched. Backup: `backups/index.php.pre-home-integration.bak`. |
| `src/views/home.php` (new) | The approved prototype markup, guest-only. CSS/JS/favicon URLs use `asset_url()` for cache-busting; font preloads use the exact URLs referenced by the stylesheet so each font is fetched once. Prototype-only `data-app-link` attributes and the “Design prototype — not the assessed implementation” footer label were removed. No database queries, no forms, no user data. A top comment records the guest-only constraint. |
| `public/assets/marketing/site.css` | Copy of the approved stylesheet. Only loaded by the homepage. |
| `public/assets/marketing/site.js` | Copy of the prototype script with the cross-origin `APP_ORIGIN` rewriting block deleted. Menu, tabs, reveals and spotlight logic unchanged. |
| `public/assets/marketing/hero.js` | Unchanged canvas engine (particles, streams, glow, reduced-motion static frame). |
| `public/assets/marketing/grain.svg`, `favicon.svg` | Unchanged procedural assets. |
| `public/assets/marketing/fonts/` | Inter Variable + Instrument Serif Italic with their SIL OFL licence texts. Kept under `marketing/` so the existing application pages keep their current system-font rendering. |
| **Untouched** | `src/bootstrap.php`, authentication, sessions, CSRF, validation, role checks, redirects, all other PHP routes, `db/**`, `compose.yaml`, `Dockerfile`, Apache vhost. |

### Link targets in the integrated page

- Header navigation and mobile menu: unchanged section anchors (`#marketplace`, `#audiences`,
  `#expertise`, `#workflow`, `#faq`).
- Log in → `/login`; Get started → `/register`; all conversion CTAs → `/register`
  (11 instances).
- Hero secondary CTA “Explore projects” → `/projects` (protected; guests are redirected to
  `/login` by `require_user()`).
- Footer Marketplace → `/freelancers`, `/projects`, `/gigs` (protected routes, same redirect).
- Marketplace preview cards → `/login` (“Sign in to view …”), matching the existing auth gate.
- No homepage navigation points to `:8090`, and no `localhost` hostnames remain in the view.

---

## 3. Architecture after integration

```
Browser → http://localhost:8080  (single origin)
        → Apache (DocumentRoot public/, .htaccess front controller)
        → public/index.php
            ├─ GET / (guest)      → src/views/home.php  (marketing design)
            ├─ GET /login, /register → existing PHP forms + CSRF
            └─ all other routes   → existing role-protected handlers
        → MySQL 8.4 container (aifl_mysql_data volume, unchanged)
```

The static prototype folder remains in `design/prototype/` as an archive, but its preview server
has been stopped.

---

## 4. Start / stop commands

Prerequisite: Docker Desktop must be running (the original root cause).

```powershell
cd C:\devs\AIFL
docker compose up -d
Invoke-WebRequest http://localhost:8080/healthz
```

**Single URL to use:** `http://localhost:8080`

Other commands:

```powershell
docker compose ps                 # container state + port mapping
docker compose logs -f web        # Apache/PHP logs
docker compose stop               # stop containers, preserves aifl_mysql_data
```

Do not use `docker compose down -v`; it would delete the database volume.

Rollback of the homepage integration only:

```powershell
Copy-Item backups/index.php.pre-home-integration.bak public/index.php
# then remove src/views/home.php and public/assets/marketing if desired
```

---

## 5. Verification performed

| Check | Result |
|---|---|
| `GET /` on 8080 | 200, new homepage, ~53 KB HTML |
| Marketing assets (CSS, fonts, JS, grain, favicon) | All 200; no console errors |
| Overflow probe + screenshots at 1440 / 768 / 390 | 0 overflow; visuals match approved design |
| Interaction suite (menu, tabs, arrows, audience switch, FAQ, reduced motion) | 10/10 pass |
| Guest `/login`, `/register` | 200 |
| Guest `/projects`, `/gigs`, `/freelancers` | 303 → `/login` (protected, unchanged) |
| Client, freelancer, admin, manager login | 303 → `/dashboard`, dashboard 200 |
| Logout (valid CSRF), then `/dashboard` | 303 → `/login`; session ended |
| Client pages (projects, brief, talent, gigs, assignments, payments, orders, profile) | 16/16 × 200 |
| Freelancer pages (projects, gigs, orders, assignments, payments, profile) | 15/15 × 200 |
| Admin pages (activity, accounts, services, skills, payments, disputes, announcements, reports) | 10/10 × 200 |
| Manager pages + negative checks | reports/profile 200; admin routes 404 |
| Role isolation (client → gig authoring, freelancer → project authoring, etc.) | 404/403 as coded |
| CSRF rejection (POST without token) | Request rejected; notice logged (see observation) |
| Invalid registration / wrong password | Validation errors shown; 0 records created |
| User count before/after validation tests | 27 → 27 |
| Signed-in `GET /` | 303 → `/dashboard` (existing behaviour preserved) |
| Lifecycle/report content spot checks | Completed assignment, delivered order, open project, gig packages, admin metrics and report tables render real seeded data |

**Not executed on the live seeded database:** project creation, proposal submission/acceptance,
payment submission, reviews and disputes (these are write operations). The integration diff only
replaces the guest homepage view; none of those code paths were modified. To exercise them
end-to-end, follow the README “Preview flow” with the demo accounts on a disposable database
copy, so the assessed dataset stays intact.

---

## 6. Observations and recommendations

1. **Pre-existing CSRF status semantics.** `verify_csrf()` sets HTTP 403 then throws; the router’s
   catch-all renders a 500 page instead. Requests are still rejected (security is not weakened),
   but a 403 would be more accurate. Fixing this is a separate, small backend change and was not
   made here.
2. **Auth pages** were originally left in the legacy shell; they are now redesigned to the homepage
   split-screen system (see §7). The earlier limitation no longer applies.
3. **Fonts.** The marketing fonts now live under `public/assets/fonts/` with their OFL licence
   files and are loaded by `public/assets/app.css` for every authenticated page and form.
4. **Homepage visibility.** Signed-in users are still redirected to `/dashboard` before the
   marketing page renders. Allowing signed-in access would be a behaviour change, not part of
   the integration.
5. **One origin.** Port 8090 is no longer served; `http://localhost:8080` is the only URL.

---

## 7. Application-wide UI/UX unification (2026-11-28)

Scope: every authenticated page, auth page, marketplace, detail view, admin page, report and
error page now inherits the homepage design system. Backend logic, SQL, routes, field names,
hidden inputs, CSRF, sessions, authorisation, validation and redirects were preserved; only
presentation markup and CSS changed. The homepage itself (`src/views/home.php`, marketing CSS/JS)
was not modified.

### File-by-file

| File | Change |
|---|---|
| `public/assets/app.css` | Extended tokens/components to match the homepage: metric tiles, split grids, stat rows, ledgers, timeline, charts (`chart-row`, `chart-columns`), filter bars, project/talent/gig cards, package cards, profile layout, empty states, role/status badges, status-track colours, responsive tables, drawer breakpoints. Added profile section headings, portfolio heading, project budget wrapping, gig detail art. |
| `public/assets/fonts/` | Inter Variable and Instrument Serif Italic (already licensed under `marketing/fonts/`) loaded app-wide. |
| `src/bootstrap.php` | Added `aifl_discipline_icon()` and `aifl_gig_art()` (discipline-derived cover art from service names). Breadcrumb logic now falls back to the real page title so `/projects` reads "Client workspace / Browse projects" instead of repeating the workspace name. Shell, badge tone helper and status-badge decoration retained. |
| `public/index.php` | Presentation rewritten for `/login`, `/register` (split-screen, real POST/CSRF, role radios with `CLIENT`/`FREELANCER` values), `/dashboard` (client, freelancer, admin, manager), `/my/projects`, `/profile` (sectioned settings + preview; catalog and portfolio forms are now siblings of the settings form instead of nested inside it), `/projects`, `/projects/new`, `/projects/{id}`, `/my/assignments`, `/assignments/{id}`, `/my/payments`, `/freelancers`, `/freelancers/{id}`, `/gigs`, `/my/gigs`, `/gigs/new`, `/gigs/{id}`, `/my/orders`, `/orders/{id}`, `/admin/activity|disputes|payments|accounts|services|skills|announcements`, `/reports`, and the 404/500 views. Every form `action`, `method`, `name`, `csrf`/`reference` hidden input and validation attribute is unchanged. |
| **Untouched** | `src/views/home.php`, `public/assets/marketing/**`, `db/**`, `compose.yaml`, `Dockerfile`, Apache vhost, README demo credentials. |

### Verification (2026-11-28)

| Check | Result |
|---|---|
| `php -l public/index.php`, `php -l src/bootstrap.php` | No syntax errors |
| GET sweep — client / freelancer / admin / manager | All route × role combinations return 200, or the coded 404/403 for role isolation (e.g. client → `/admin/*`, freelancer → `/my/gigs` for non-owners, completed projects for non-clients) |
| Project lifecycle | Create draft → add requirement → add skill → publish → proposal → withdraw → resubmit → accept → start → submit → request revisions → resubmit → complete: all 303 |
| Payment / review / dispute | Simulated payment 303 (ledger shows PARTIALLY_PAID), review 303, dispute 303; admin confirm → CONFIRMED, triage → IN_REVIEW |
| Gig lifecycle | Create draft → publish → client order → start → deliver → revision → redeliver → complete: all 303 |
| Signed-in `/login` and `/register` | 303 → `/dashboard` |
| Guest `/dashboard` | 303 → `/login` |
| Invalid CSRF token | Request rejected (was 500 at this date; **fixed 2026-11-29 → 403**) |
| Layout probes (1440/1024/768/390/360) | `scrollWidth == clientWidth` on login, register, dashboards, marketplaces, profile, payments, orders, assignments, admin, reports and 404 |
| Homepage `GET /` | 200, unchanged |

### Defects recorded separately (pre-existing, not fixed)

1. **Invalid CSRF renders 500.** *(Resolved 2026-11-29: typed `CsrfException` → 403, unexpected errors → 500.)* `verify_csrf()` sets 403 then throws; the catch-all turns it into a 500 page. Tokens are still enforced.
2. **Role-only routes return 404 rather than 403.** Unmatched role branches fall through to the
   router's not-found handler. Access is still denied.
3. **Registration role control (fixed presentation-wise).** The legacy register form used a
   `<select name="role">` without a value on submit; it is now a required radio pair that posts
   the documented `CLIENT`/`FREELANCER` values. Backend validation was already correct.
4. **Duplicate display names.** Two seeded accounts share "Demo Client"; reports list them
   separately with their emails while dashboard lists show the name only.

