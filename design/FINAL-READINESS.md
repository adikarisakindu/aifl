# AIFL — Final Bug Resolution & Coursework Readiness (v2)

Date: 2026-11-28 · Builds on `design/AUDIT-REPORT-V1.md` · Evidence: `design/evidence/audit-v1/` (52 screenshots)
Live app :8080 (`aifl`) · Isolated audit app :8081 (`aifl-audit`, DB `aifl_audit`). No live data was reset or deleted.
Backend corrections below were **guidance for implementation** at the time of writing. Status update 2026-11-30: tasks 2–7 are implemented and verified (migration 003 live on 2026-11-29, management/messaging work on 2026-11-30; regression 139/139 on the audit stack). This document is retained as a **historical record, not the current specification** — see `docs/TECHNICAL-DOCUMENTATION.md`. AI usage: the guidance-only phase described here was followed by direct AI implementation under the module leader's special permission (technical documentation §12).

---

## Task 1 — Final UI consistency: VERIFIED

Method: real headless-browser sessions for all four roles at **600, 768 and 1024px** (36 page/viewport checks), computed-style extraction, plus visual review of screenshots (not assumptions).

- Every visible primary action measured: **48px height · 22px horizontal padding · 8px radius · `rgb(96,139,255)` = #608BFF · 15px/600**. Small variant: 40px · 17px · 7px · 14px. Hover previously measured `#83A4FF`. Only these two style sets exist app-wide.
- **Zero document overflow on all 36 checks.** Flagged "wide" elements investigated and cleared:
  - Homepage SVG circles/ellipses = decorative hero particles inside the clipped hero (intentional, untouched).
  - Tables at 600px (payments, admin payments/accounts) extend past the viewport **inside `.table-wrap { overflow-x:auto }`** (app.css:996) — the intended scroll pattern; page itself never scrolls sideways.
  - One 0-height `.btn-primary` on homepage = the desktop-nav "Get started" link hidden (`display:none`) below the mobile breakpoint — not a rendered defect.
- Semantic colours intact: CONFIRMED green, SUBMITTED orange, danger red (visually confirmed in `final-admin-payments-600.png`).
- Embedded homepage workspace demonstration dark and consistent at 768px (`final-home-768.png`).
- New screenshots: `final-{home,client-dashboard,client-projects,admin-payments,manager-reports}-{600,768,1024}.png`.

**Remaining polish (Low, optional):** at ≤600px the admin confirm/reject buttons sit in the horizontally scrolled part of the table; consider stacking actions under each row on very narrow screens. Not required for submission.

## Task 2 — Proposal withdraw → resubmit (High) — IMPLEMENTED 2026-11-29 (index.php:735–737)

**Root cause:** `public/index.php:576–581` only ever INSERTs. `uq_proposals_project_freelancer` (`db/src/01_tables.sql:169`) rejects the second row with error 1062, caught at :579 and shown as a 200 "Proposal already exists" page — even when the existing row is WITHDRAWN and the UI offers the form.

**Targeted fix (keep the unique constraint):** in the POST `/projects/{id}/proposals` handler, after the existing validation block (:569–575) and before the INSERT try:

1. `SELECT id, status FROM proposals WHERE project_id = ? AND freelancer_id = ?` (owner-scoped by `$user['id']`).
2. If a row exists **and `status = 'WITHDRAWN'`**: `UPDATE proposals SET status='SUBMITTED', cover_note=?, bid_amount=?, estimated_days=? WHERE id=? AND status='WITHDRAWN'` — the `AND status='WITHDRAWN'` guard makes the change race-safe; check `rowCount() === 1`.
3. If a row exists with any other status (SUBMITTED/ACCEPTED/REJECTED): keep the current "already exists" response — duplicates and decided proposals stay blocked.
4. If no row: existing INSERT path unchanged.

Why this satisfies every requirement:
- Owner-only: query is keyed on the session user id; role gate at :564 unchanged.
- Project must be OPEN: existing check at :569 already fails otherwise.
- Only WITHDRAWN eligible: explicit status guard in SELECT and UPDATE.
- Budget/duration/note validation: unchanged, runs before either path (:572).
- ACCEPTED/REJECTED untouchable: they fall into the "already exists" branch; the composite FK `fk_assignments_proposal` also protects accepted rows.
- Duplicate active proposals: unique key preserved; SUBMITTED rows still hit 1062.
- History: there is **no proposal_status_history table** (only `project_status_history`), so "where supported" = `updated_at` auto-updates on the row. Do not add a history table just for this; note the limitation in your report §4.

**Files:** `public/index.php` only (~562–583). No schema change.
**Regression tests (isolated DB):** submit→withdraw→resubmit succeeds and row is SUBMITTED with new bid/note; second active submit → "already exists"; resubmit with bid outside budget / note <30 chars / days 0 → validation page; accept a proposal then attempt withdraw → 409; attempt resubmit on ACCEPTED/REJECTED → blocked; non-owner freelancer cannot touch the row; project not OPEN → validation page.

## Task 3 — CSRF 500 → 403 (Medium) — IMPLEMENTED 2026-11-29 (typed CsrfException → 403)

**Root cause found:** `src/bootstrap.php:69–75` — `verify_csrf()` correctly sets `http_response_code(403)` **then throws** `RuntimeException`. The global handler `public/index.php:1166–1169` catches `Throwable` and **unconditionally calls `http_response_code(500)`**, overwriting the 403.

**Targeted fix:** in the catch block, only force 500 when no error status was already set:
```php
} catch (Throwable $error) {
    error_log($error->getMessage());
    if (http_response_code() < 400) { http_response_code(500); }
    layout('Something went wrong', …unchanged…);
}
```
`http_response_code()` with no argument returns the current status (200 by default), so genuine exceptions still become 500 while pre-set 403/404/409/422 survive. All CSRF protection (`hash_equals`, token generation) stays exactly as is.

**No-write guarantee:** every state-changing handler calls `verify_csrf()` as its first statement before any SQL (verified across proposals, payments, reviews, disputes, admin actions, gig/order actions). Regression: POST with `csrf=invalid-token` → **403**, and `SELECT COUNT(*)` on the target table identical before/after; genuine DB error (e.g. temporarily stop audit DB) → still 500.

**Files:** `public/index.php` catch block only.

## Task 4 — Gig payments: analysis & recommended design — IMPLEMENTED 2026-11-29 as Option A (migration 003)

**Why gigs are absent today:** `payments.assignment_project_id` is `NOT NULL` with FK → `assignments(project_id)` (01_tables.sql:204,217). A gig order has no assignment row, so no payment can reference it. Order `complete` (index.php:1021,1033) only updates `gig_orders`. `/my/payments`, `v_assignment_payment_summary` and manager reports read project payments only.

**Options assessed:**

| Option | Shape | Verdict |
|--------|-------|---------|
| A. One ledger, two nullable targets | `payments`: make `assignment_project_id` NULL-able, add `gig_order_id` NULL-able FK → `gig_orders(id)`, add `CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL))` (exactly one) | **Recommended** — minimal disruption, stays 3NF, one admin queue, one duplicate-prevention key |
| B. Separate `gig_payments` table | Mirrors payments schema + a second admin queue + UNION everywhere | Rejected — duplicates logic, more code, weaker reuse |
| C. Keep as-is, document scope | Gig revenue explicitly out of ledger | Acceptable fallback (brief's payment examples are project-centric), but leaves the gap |

**Option A details (for your implementation, after approval):**
- Migration `db/migrations/003_gig_payments.sql`: ALTER payments (drop FK, modify column NULL, add column + FK + XOR CHECK, re-add FK). Existing rows unaffected (all have project target).
- ERD effect: new relationship **GigOrder 1 — 0..* Payment**; Payment becomes a weak entity dependent on exactly one of {Assignment, GigOrder}. Relational mapping: add `gig_order_id` FK column; document the XOR participation constraint. Normalization: unchanged 3NF — every non-key attribute still depends only on the payment key; the CHECK is an integrity constraint, not a new dependency. Data dictionary: update `payments` rows (nullability, new column, new constraint).
- PHP: new POST `/orders/{id}/payments` mirroring the assignment payment handler (index.php:761–784): client-only, order must be COMPLETED (or DELIVERED — your business rule), amount ≤ `agreed_price`, UUID reference idempotency reused unchanged. Admin confirm/reject, trigger guard, `chk_payments_decision` all work without modification because they key on `payments.id/status`.
- Views/reports: add `v_gig_order_payment_summary` (mirror of the assignment view keyed on `gig_orders.agreed_price`); extend `sp_payment_revenue_report` to LEFT JOIN both targets (or UNION) so monthly revenue includes gigs; manager page queries at index.php:1116–1122 read `payments` directly, so confirmed gig volume appears automatically once rows exist.
- **No auto-confirmation:** completion never creates or confirms a payment; the client submits, admin decides — identical to projects. All payments remain simulated.
- Duplicate prevention: `uq_payments_reference` unchanged; replay/conflict logic reused.

**Effort:** ~1 migration + 1 route + 1 view + procedure/report edits. If you prefer zero schema risk before the deadline, choose C and state the scope decision in report §4 — both are defensible; A is the stronger coursework answer.

## Task 5 — Stored procedure integration review — RESOLVED 2026-11-29 (sp_payment_revenue_report called at index.php:1636)

| Procedure | Current PHP equivalent | Recommendation |
|-----------|------------------------|----------------|
| `sp_create_project` | POST /projects (validates + inserts + DRAFT history) | **Leave as-is.** PHP validates more (budget order, dates); swapping adds risk, no integrity gain |
| `sp_accept_proposal` | POST accept with `FOR UPDATE` transaction + trigger history | **Leave as-is.** Stable, tested; procedure duplicates logic |
| `sp_decide_payment` | Admin confirm/reject UPDATE | **Leave as-is.** Trigger already enforces decision rules |
| `sp_payment_revenue_report` | Manager monthly table built by direct query (index.php:1121) | **Integrate this one (optional but recommended):** replace the monthly query with `CALL sp_payment_revenue_report(?, ?, NULL)` (range: first day of earliest month → now+1 day). Read-only, low risk, demonstrates meaningful DB integration and gives you a genuine procedure-execution screenshot from the app |

**Mandatory vs optional:** the brief requires ≥2 stored procedures to *exist and be demonstrated* (you have 4, all execute). Calling them from PHP is **not** explicitly mandatory — one integration strengthens the "database integration" story without rewriting stable functionality.

## Task 6 — Regression testing plan (executed 2026-11-30: 139/139 on pristine aifl_audit)

Use the isolated stack only: `docker compose -p aifl-audit -f compose.audit.yaml up -d` (already running; DB `aifl_audit`). Never `down -v` the live `aifl` project.

1. **Proposal resubmit:** the Task 2 test list above (curl or UI; expect 303 on resubmit, row SUBMITTED).
2. **Duplicate prevention:** second active proposal → "already exists"; DB count unchanged.
3. **CSRF:** invalid token → 403 + zero row changes; valid flows unaffected.
4. **Project lifecycle:** create→publish→propose→accept→start→submit→revisions→resubmit→complete (audit project 19 pattern; trigger + history rows).
5. **Gig lifecycle:** create→publish→order→start→deliver→revision→redeliver→complete; if Option A implemented: order payment submit→replay 303/conflict 409→admin confirm→`v_gig_order_payment_summary` PAID.
6. **Payments & reports:** `v_assignment_payment_summary` reconciliation; manager `/reports` totals == `SELECT SUM(amount)…` and `SUM(fn_platform_fee(amount))`; procedure CALL output matches page.
7. **All four roles:** route sweep + role-isolation probes (freelancer→/projects POST 403, client→/gigs POST 404, manager→admin confirm 404, guest→/dashboard 303).
8. **Responsive:** repeat the 600/768/1024/1440/390 checks (script pattern in audit evidence; zero overflow expected).
9. **Constraints:** trigger SIGNAL on non-OPEN assignment; rejection without reason blocked; `chk_projects_publication` enforced.

The curl harness used for v1 is reproducible from `design/AUDIT-REPORT-V1.md` §12; re-run it after your changes and diff the outputs.

## Task 7 — Coursework evidence inventory (brief re-read 2026-11-28)

| Required evidence | Available now | Still missing / how to obtain |
|---|---|---|
| ER/EER diagram | Entities/relations fully defined in `db/src/01_tables.sql`; `docs/TECHNICAL-DOCUMENTATION.md` §4 | **Diagram itself missing.** Draw in draw.io or MySQL Workbench (Database → Reverse Engineer from live DB gives a head start); add cardinality + participation |
| Design assumptions | `docs/TECHNICAL-DOCUMENTATION.md` §4–5 (original PRD archived privately) | Transfer/expand into report §1; distinguish brief requirements vs assumptions |
| Relational mapping | 01_tables.sql (PKs/FKs explicit) | **Write the step-by-step ER→table mapping** in report §1 |
| Normalization to 3NF | Schema is 3NF (audit verified) | **Write the 1NF→2NF→3NF steps** with 2–3 worked examples (e.g. freelancer skills junction, payments decision fields) |
| Data dictionary | `db/report_section_evidence.sql` (SHOW CREATE TABLE for every table) | **Format into dictionary tables** (field/type/constraint/description); run the file and screenshot |
| CREATE TABLE screenshots | SQL text in `db/src/01_tables.sql`, `db/coursework.sql` | **Screenshots missing:** `docker exec aifl-db-1 mysql -uroot -p… aifl -e "SHOW CREATE TABLE projects\G"` etc., capture terminal |
| Database implementation diagram | Live DB | Workbench reverse-engineer screenshot |
| ≥10 sample records/table | Live DB verified (all tables); seeds `db/demo_data.sql`, `db/targeted_sample_data.sql` | **Screenshots missing:** `SELECT * FROM <table> LIMIT 12;` per table |
| Trigger execution | Proven on audit DB (ASSIGNED + history; SIGNAL 1644) | **Screenshot:** insert assignment via UI, then `SELECT * FROM project_status_history WHERE project_id=…;` and the SIGNAL error in mysql CLI |
| UDF execution | `fn_platform_fee`, `fn_freelancer_rating` used by PHP + CLI | **Screenshot:** `SELECT fn_platform_fee(300), fn_freelancer_rating(6);` |
| View results | Both views used by PHP | **Screenshot:** `SELECT * FROM v_assignment_payment_summary;` |
| Procedure execution | All 4 execute via CLI (`CALL sp_payment_revenue_report(…)`) | **Screenshot** of CALL + result; stronger after Task 5 integration |
| DDL + DML list | `db/src/*`, `coursework.sql`, `report_section_evidence.sql`, migrations | Compile list + screenshots into report §4 appendix |
| System evaluation | `design/AUDIT-REPORT-V1.md` (strengths/weaknesses/bugs) | **Write report §4** from it + future-expansion list |
| Application screenshots | **52 PNGs** in `design/evidence/audit-v1/` (all roles, 390–1440 + intermediate) | Done — pick the best per feature for the report |
| Individual contribution | Git history (currently 1 commit) | **Missing:** commit your fixes incrementally (versioning is explicitly assessed); allocate presentation segments per member |
| GenAI declaration | Brief appendix template | **Missing:** complete + sign; declare permitted uses (A1–A6, A8, A9); CSS-only assistance + guidance, code written by you |

**Submission blockers (unchanged, Critical):** repo must be **PUBLIC** with link in report (0 marks otherwise); report §1–4 soft copy to DLE; 15-min recording with faces on cloud drive + link in report; signed declaration appendix. Deadline **10/12/2026 16:00 SL**.

## Task 8 — Repository readiness

Checked: tracked files (160), `.gitignore`, compose files, README, scripts, SQL init.

**Clean / safe:**
- `.env` ignored; `.env.example` contains only `change-local-*` placeholders — no real secrets tracked.
- `backups/` (cookie jars, chrome profiles, SQL dump, `.bak`) fully gitignored — keep locally, never commit.
- No temp test scripts in the repo (all harnesses live in OS temp).
- `db/coursework.sql` was complete at this date (22 tables, 2 triggers, 2 UDFs, 2 views, 4 procedures; the final schema after migrations 003–004 has 24 tables and 3 views) and matches `db/src` via `scripts/build-sql.ps1`; fresh-volume init imports it + demo seed → clean install path documented in README and verified by the audit stack.
- `design/prototype/` and `evidence/` duplicate some assets — **keep**: the brief explicitly rewards visible development history ("show your working"). Do not delete.

**Actions (your decision, nothing deleted automatically):**
1. **Commit pending work** as separate commits (CSS unification; audit report + evidence; compose.audit.yaml) — demonstrates versioning. `compose.audit.yaml` contains only disposable audit passwords; safe and useful to commit for marker reproducibility.
2. README: add a short "Isolated audit stack" section (commands from AUDIT-REPORT-V1 §12) and an "Evidence" pointer to `design/evidence/audit-v1/`.
3. After your Task 2/3 fixes: re-run `scripts/build-sql.ps1` only if SQL changed (it won't for these PHP fixes).
4. **Make repo public** (GitHub → Settings → Danger Zone) and paste the link into the report — do this before submission, not now unless you choose.
5. Optional Low polish: narrow-screen admin table actions (Task 1).

## Prioritized final task list

| # | Priority | Task | Files | Acceptance test |
|---|----------|------|-------|-----------------|
| 1 | Critical | Public repo + link in report | GitHub settings | Anonymous browser opens repo URL |
| 2 | Critical | Report §1–4 (ERD, mapping, 3NF, dictionary, SQL screenshots, evaluation) | new report doc | All brief §1–4 bullets present with genuine screenshots |
| 3 | Critical | Presentation recording + GenAI declaration | cloud drive + appendix | 15 min, faces visible, links in report |
| 4 | High | Proposal resubmit fix — **done** | public/index.php:735–737 | Task 2 regression list passes on :8081 |
| 5 | Medium | CSRF catch-block fix — **done** | public/index.php ~1166–1169 | Invalid token → 403, no writes; real errors → 500 |
| 6 | Medium | Integrate sp_payment_revenue_report into manager reports — **done** | public/index.php:1636 | Page figures == CALL output |
| 7 | Medium (optional) | Gig payments Option A — **done** | db/migrations/003…, index.php, 03_views.sql, 05_procedures.sql | Task 6 gig-payment tests pass; ERD/dictionary updated |
| 8 | Low | Incremental commits + README audit section | repo | git log shows iterations; fresh `docker compose up` works |
| 9 | Low | Narrow-screen admin actions polish | public/assets/app.css | Actions reachable without horizontal scroll at 390px |