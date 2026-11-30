# AIFL — UI Consistency Fix & Functional Audit Report (v1)

Date: 2026-11-28 · Live app: http://localhost:8080 (`aifl` stack) · Isolated test app: http://localhost:8081 (`aifl-audit` stack, DB `aifl_audit`)
All record-changing tests ran on the isolated database only. The live database was never reset, deleted or volume-removed.

Severity scale: **Critical** = blocks submission or breaks a core workflow · **High** = broken user-facing feature · **Medium** = wrong behaviour/gap with workaround · **Low** = cosmetic/polish.

## Post-audit status (2026-11-30)

This report is a dated snapshot (2026-11-28); the findings below are retained as history. Three items were resolved afterwards and are no longer limitations:

- **5.1 gig revenue missing from ledger/reports — RESOLVED** by migration 003 (Option A): `payments` may target `gig_orders`, clients post and admins decide gig order payments, and gig revenue surfaces in `/my/payments` (gig order ledger from `v_gig_order_payment_summary`), admin payment operations, and manager reports (`sp_payment_revenue_report` joins `gig_orders`/`gigs`).
- **5.2 stored procedures never called — RESOLVED**: `/reports` executes `CALL sp_payment_revenue_report(...)` ([public/index.php](../public/index.php)); regression R18 covers it. The other three procedures remain DB-layer helpers — the brief's "exist and be demonstrated" requirement is met.
- **6.1 proposal withdraw → resubmit impossible — RESOLVED**: the submission handler now updates the `WITHDRAWN` row back to `SUBMITTED` instead of re-inserting ([public/index.php](../public/index.php)), so `uq_proposals_project_freelancer` no longer blocks resubmission (regression R1–R3).
- **6.2 invalid CSRF returned 500 — RESOLVED**: `verify_csrf()` now throws a typed `CsrfException` handled as **403**; unexpected exceptions still return 500.
- **Schema counts**: this report's 22-table / 2-view snapshot predates migrations 003–004. The final schema is **24 tables and 3 views** (plus 2 triggers, 2 functions, 4 procedures); see `docs/TECHNICAL-DOCUMENTATION.md`.
- **AI usage**: this audit was a guidance-only phase. Implementation was subsequently performed directly by AI coding tools under the module leader's special permission, recorded in `docs/TECHNICAL-DOCUMENTATION.md` §12 and the Git history.

---

## 1. UI inconsistencies found

| # | Finding | Severity | Status |
|---|---------|----------|--------|
| 1.1 | App buttons (`.btn` in `app.css`) used a different height/padding/radius/shadow than the homepage standard | Medium | **Fixed** |
| 1.2 | Royal-blue `#2447E0` primary actions inside the homepage workspace demonstration | Medium | **Fixed** |
| 1.3 | Homepage "workspace" dashboard demonstration was white while the app is dark | Medium | **Fixed** |
| 1.4 | `.btn-sm` variants did not match the homepage small-button metrics | Low | **Fixed** |

No other conflicting legacy button styles remain; `#2447E0` no longer appears anywhere. Hero, particle effects and artwork were not touched. Semantic success/warn/danger colours preserved.

## 2. Exact button corrections (already applied — presentation-only CSS)

Reference standard extracted from the homepage computed styles ("Find AI talent" / "Explore projects"):

- Base: height 48px · padding `0 22px` · radius 8px · font 0.9375rem/600 · letter-spacing −0.01em · gap 0.6rem · border 1px transparent · transition 220ms `cubic-bezier(.2,.7,.25,1)`
- Primary: bg `#608BFF`, text `#05070F`, shadow `inset 0 1px 0 rgba(255,255,255,.32), 0 10px 30px rgba(96,139,255,.2)`
- Primary hover: bg `#83A4FF`, shadow `inset 0 1px 0 rgba(255,255,255,.4), 0 12px 34px rgba(96,139,255,.28)`
- Ghost: border `#333846`, bg `rgba(255,255,255,.02)`; hover border `#4A5060`
- Small: 40px · `0 17px` · 0.875rem · radius 7px

Files changed (CSS only, no PHP/JS/schema changes):
- `public/assets/app.css` — base `.btn/.button/button`, explicit `.btn-primary/.button.primary/button.primary` + hover, `.btn-sm`
- `public/assets/marketing/site.css` — `.workspace-body`, `.ws-side`, `.ws-nav`, `.ws-avatar`, `.ws-btn`, metrics/table surfaces, `.chip-open`/`.chip-assigned` now use the dark tokens (`--bg #08090D`, `--surface #101218`, `--line #232630`, `--blue-soft`, `--orange`)

Verification: computed styles of app primary == homepage primary exactly (all metrics above); hover measured live as `rgb(131,164,255)` = `#83A4FF`. Zero JS console errors and zero horizontal overflow on every role's routes at 1440px and 390px.

## 3. Screenshots

All in `design/evidence/audit-v1/` (37 PNGs). Key evidence:

- `home-full-1440.png`, `home-workspace-dark.png` (dark demo, visually verified), `home-workflow-step1.png`, `home-workflow-step3.png`
- `login-1440.png`, `register-1440.png`
- Per role: `{client,freelancer,admin,manager}-dashboard-1440.png` + `-390.png` mobile; `admin-admin-payments/disputes/accounts-1440.png`, `admin-reports-1440.png`, `manager-reports-1440.png`, `client-my-payments-1440.png`, `freelancer-my-gigs-1440.png`, etc.
- Isolated-stack workflow evidence: `audit-client-dashboard-8081.png`, `audit-assignment-19-trail.png` (completed assignment with delivery trail)

## 4. Per-account test results (real logins, isolated sessions)

All four demo accounts (`demo.{client,freelancer,admin,manager}@example.test`) logged in via both curl sessions and a real browser UI login (landed on `/dashboard`, no console errors).

| Account | Pages inspected | Result |
|---------|----------------|--------|
| Client | dashboard, projects, project detail/new, freelancers, gigs, gig detail, orders, my/projects, my/payments, profile, assignments | All render + function. Full project lifecycle, payment submit, review, dispute, gig order verified on isolated DB |
| Freelancer | dashboard, projects, project detail, proposals, assignments, my/gigs, gigs new/edit, orders, my/payments, profile | All render + function. Proposal/withdraw, delivery/revision cycle, gig create/publish, order lifecycle verified |
| Admin | dashboard, accounts, payments, disputes, announcements, services, reports | All render + function. Payment confirm/reject, dispute triage/resolve, suspend/reactivate, announcement create/publish, service add/archive verified |
| Manager | dashboard, reports, profile | All render. Report figures match DB exactly (confirmed volume 2075.00, fee 103.75 on live DB) |

Cross-role workflow proven end-to-end on `aifl_audit` (project 19): create→publish→propose→accept (trigger set ASSIGNED + history row)→start→submit→request-revisions→resubmit→complete (COMPLETED). Payment submit → idempotent replay 303 → conflicting replay 409 → admin confirm → `v_assignment_payment_summary` = 300/300/0 PAID. Mutual reviews (duplicate → 409), `fn_freelancer_rating` updated. Dispute open → duplicate 409 → triage → resolve RESOLVED. Gig 14 / order 11: create→publish→order→start→deliver→revision→redeliver→complete COMPLETED.

## 5. Feature classification

**Fully implemented:** auth (register/login/logout, session regeneration), client project CRUD + publish + requirements/skills, proposals + accept/withdraw, assignment state machine with history, simulated payments with idempotency + admin decisions, mutual reviews, disputes + admin triage, gig catalog + packages + order lifecycle, admin accounts/services/announcements, manager + admin DB-backed reports, freelancer directory/profiles, client organization fields via profile.

**Partially implemented / gaps:**
| # | Gap | Severity |
|---|-----|----------|
| 5.1 | Gig order revenue never enters the payments ledger: `complete` only updates `gig_orders` (index.php:1021,1033); `/my/payments` and manager reports sum project payments only | Medium — **resolved 2026-11-30 (see Post-audit status)** |
| 5.2 | All 4 stored procedures exist and execute, but PHP never `CALL`s any of them (reports use direct queries + `fn_platform_fee`) | Medium — **resolved 2026-11-30 (see Post-audit status)** |
| 5.3 | Organizations managed only through client profile fields (index.php:322,367–376); no separate organization directory | Low (meets brief) |

**Missing:** nothing mandatory for the brief's feature scope. **Broken:** see §6. **Unnecessary:** none found.

## 6. Confirmed bugs (not fixed — patches for you to implement, per AI policy A7)

| # | Bug | Severity | Evidence |
|---|-----|----------|----------|
| 6.1 | **Withdraw → resubmit proposal impossible.** `uq_proposals_project_freelancer` (01_tables.sql:169) blocks the second INSERT; UI still shows the resubmit form; user gets a 200 "Proposal already exists" alert | **High** | Isolated test: withdraw 303, resubmit → duplicate-key 1062 caught at index.php:1062 |
| 6.2 | Invalid CSRF token returns **HTTP 500** (generic error page) instead of 403 | Medium — **resolved 2026-11-29 (403)** | `csrf=invalid-token` POST → 500 |
| 6.3 | Role-restricted routes return 404 rather than 403 (e.g. client→`/gigs` POST, manager→admin confirm) | Low | Consistent behaviour; arguably deliberate non-disclosure. Document, don't necessarily change |
| 6.4 | Duplicate display names ("Demo Client") allowed; confusing in directories | Low | Live DB |

**Targeted fix for 6.1 (you implement):** in the proposal POST handler (`public/index.php` ~562–583), before INSERT, look up an existing row for `(project_id, freelancer_id)`. If it exists with `status='WITHDRAWN'`, run an UPDATE restoring `status='SUBMITTED'` with the new `cover_note`, `bid_amount`, `estimated_days`, `submitted_at=UTC_TIMESTAMP(6)` instead of INSERT. Keeps the unique key, authorization and history intact; no schema change needed.
**Targeted fix for 6.2:** in `verify_csrf()` send `http_response_code(403)` with a clear message before exiting, instead of letting the exception reach the 500 handler.

## 7. Security posture

Verified working: CSRF tokens on every state-changing POST; `session_regenerate_id(true)` on login (index.php:106); password hashing; role isolation (client/freelancer/admin/manager boundaries enforced, 403/404); suspended-account enforcement; guest redirect to login; registration validation 422; wrong password 401; payment idempotency + immutable-field trigger guard; assignment trigger rejects non-OPEN projects (SIGNAL 45000, 0 rows written); rejection-reason requirement enforced by trigger.

Problems: 6.2 (CSRF 500) above; no login rate limiting (Low — acceptable for a simulated coursework environment, note it in the report). No SQL injection or XSS found (prepared statements + `e()` escaping throughout).

## 8. Database compliance (PUSL2019 brief)

| Requirement | Status |
|-------------|--------|
| PKs/FKs incl. composite FK `fk_assignments_proposal(project_id,accepted_proposal_id)` | ✅ verified live |
| CHECK constraints (e.g. `chk_projects_publication`, budget min≤max) | ✅ enforced (tested) |
| 3NF | ✅ schema review; no repeating groups/transitive deps found |
| ≥10 sample records per table | ✅ every table on live DB |
| ≥2 triggers | ✅ 2 (`trg_assignments_ai_project_state`, `trg_payments_bu_decision_guard`) — both fired correctly in tests |
| ≥2 UDFs | ✅ 2 (`fn_platform_fee`, `fn_freelancer_rating`) — both used by PHP |
| ≥2 views | ✅ 3 in the final schema (`v_assignment_payment_summary`, `v_gig_order_payment_summary`, `v_freelancer_project_summary`) — all used by PHP; this snapshot verified the first and third |
| ≥2 stored procedures | ✅ 4 exist & execute (`sp_create_project`, `sp_accept_proposal`, `sp_decide_payment`, `sp_payment_revenue_report`) — ✅ `sp_payment_revenue_report` is called from `/reports` (5.2 resolved); the other three remain DB-layer helpers |
| DB-backed reporting | ✅ manager/admin reports read views + UDF; figures match DB exactly |

## 9. Missing deliverables (submission blockers)

| # | Item | Severity |
|---|------|----------|
| 9.1 | **GitHub repo is PRIVATE.** Brief: report must contain a PUBLIC repository link — non-public = 0 marks. Make `adikarisakindu/aifl` public (GitHub → Settings → Danger Zone → Change visibility) and put the link in the report | **Critical** |
| 9.2 | Written report §1–4: ERD, relational mapping, 3NF normalization steps, data dictionary, SQL screenshots | **Critical** (not yet produced) |
| 9.3 | 15-minute group presentation recording with faces visible | **Critical** (not yet produced) |
| 9.4 | Signed GenAI Declaration (permitted uses A1–A6, A8, A9; A7 code-generation NOT permitted — this audit's CSS fixes are presentation-only; backend patches in §6 are for you to write) | **Critical** (not yet produced) |

Deadline: **10/12/2026, 16:00 Sri Lanka time.** Marking: DB 30 / report 30 / UI 20 / individual 20.

## 10. Exact files to change

Already changed (CSS only, safe to keep): `public/assets/app.css`, `public/assets/marketing/site.css`. New test infra: `compose.audit.yaml`.

For you to implement (all code items 1–3 delivered by 2026-11-30; kept as the historical action list):
1. `public/index.php` ~562–583 — proposal resubmit UPDATE path (6.1) — **done** (now index.php:735–737)
2. `public/index.php` `verify_csrf()` — 403 instead of 500 (6.2) — **done**
3. `public/index.php` ~1116–1128 (reports) — optionally `CALL sp_payment_revenue_report(...)` for the monthly payment table so a procedure is demonstrably used (5.2) — **done** (index.php:1636)
4. Optional (5.1): gig order payments implemented via migration 003 (payments may target `gig_orders`); gig revenue now appears in the ledger and reports — **done**
5. Report document + repo visibility (9.1–9.4)

## 11. Implementation order

1. Make repo public + add link to report (9.1) — do first, zero risk
2. Proposal resubmit fix (6.1, High)
3. CSRF 403 (6.2, Medium)
4. Wire one stored procedure into reports (5.2, Medium)
5. Write report §1–4 using `design/evidence/audit-v1/` screenshots + SQL screenshots you capture yourself
6. Record presentation; sign GenAI declaration
7. Optional polish: duplicate display names, gig-ledger scope note

## 12. Independent testing instructions

Isolated stack (never touches live data):
```bash
cd /c/devs/AIFL
docker compose -p aifl-audit -f compose.audit.yaml up -d   # app on http://localhost:8081, DB aifl_audit
# log in: demo.client|freelancer|admin|manager@example.test / DemoPass123!
# run the full workflow in the UI: create project → publish → propose (freelancer) →
# accept → start → submit → request revisions → resubmit → complete →
# payment submit → admin confirm → both reviews → dispute → admin resolve;
# then gig create → publish → order → start → deliver → revision → redeliver → complete
docker compose -p aifl-audit -f compose.audit.yaml down -v  # removes ONLY the audit volume
```
Verify in DB: `docker exec aifl-audit-db-audit-1 mysql -uroot -paudit-root-password aifl_audit -e "SELECT status FROM projects WHERE id=19; SELECT * FROM v_assignment_payment_summary WHERE project_id=19;"`
Reproduce bug 6.1: withdraw a proposal, then submit again — observe the "already exists" alert.
**Never** run `down -v` against the live `aifl` project. Live stack stays on :8080.