# AIFL — Technical Documentation

Final technical reference for the implemented AI Freelance Platform (PUSL2019 coursework). It replaces the original planning document (`PRD.md`, archived privately under `backups/documentation/`; never committed). Historical design records remain in `design/` and are labelled as historical.

## 1. System overview

AIFL is a server-rendered PHP monolith with a MySQL database. Clients post projects and order packaged gigs; freelancers bid, deliver and sell services; administrators moderate; managers read database-backed reports. The main demonstration application runs at <http://localhost:8080/> (health: `/healthz`). An optional isolated audit stack runs the same code against a disposable database at <http://localhost:8081/> and is currently stopped with its volume preserved.

## 2. System architecture

- **Entry point.** `public/index.php` is a single front controller: it loads `src/bootstrap.php`, starts the session, resolves the request path, and dispatches through ordered route guards (public pages, authenticated pages, role-restricted pages, POST commands), then renders a layout or redirects (`303`, post/redirect/get).
- **Bootstrap helpers.** `src/bootstrap.php` provides DB access (`app_db()`), authentication (`current_user`, `require_user`), CSRF (`csrf_token`, `verify_csrf`, typed `CsrfException`), escaping (`e()`), navigation model, layout, flash messages, asset cache-busting and shared view helpers.
- **Views.** `src/views/home.php` renders the marketing homepage; authenticated pages are rendered from the router's layout functions in the same design system.
- **Static assets.** `public/assets/` holds the application stylesheet, JavaScript (drawer, sidebar, password reveal, confirmations, neural canvas), profile styles, fonts and brand artwork. The homepage uses `public/assets/marketing/`.
- **Web server.** Apache 2.4 with `mod_rewrite`; `docker/apache-vhost.conf` routes every request to `index.php` except real files.
- **Database.** MySQL 8.4/InnoDB, UTF-8 (`utf8mb4`). PHP connects as a scoped application user; root is used only by the database container and maintenance scripts.
- **Orchestration.** `compose.yaml` defines `db` and `web`; the web container bind-mounts the repository. `compose.audit.yaml` defines an isolated `db-audit`/`web-audit` pair on port 8081 with its own volume `aifl_audit_data`.

## 3. Technology stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.4 (`pdo_mysql`, `mbstring`), no framework or Composer dependencies |
| Server | Apache 2.4 + `mod_rewrite` |
| Database | MySQL 8.4 / InnoDB with FKs, triggers, views, functions, procedures |
| Frontend | Vanilla CSS/JS, server-rendered HTML, no build step |
| Runtime | Docker Compose v2 |

## 4. Database design

### 4.1 Structure

The final schema contains **24 base tables, 3 views, 2 triggers, 2 user-defined functions and 4 stored procedures**, built from fragments in `db/src/` (tables → functions → views → triggers → procedures) into `db/coursework.sql` by `scripts/build-sql.ps1`; sample data is in `db/demo_data.sql`. Incremental changes are recorded in `db/migrations/001–004`.

**Table groups**

- Identity and profiles: `users`, `client_profiles`, `freelancer_profiles`, `organizations`.
- Catalog: `ai_services`, `ai_skills`, `freelancer_skills`, `freelancer_services`, `freelancer_portfolio_items`.
- Projects and proposals: `projects`, `project_requirements`, `project_skills`, `proposals`, `assignments`, `project_status_history`.
- Gigs and orders: `gigs`, `gig_packages`, `gig_orders`.
- Money: `payments` (one ledger for project assignments and gig orders, `CHECK` enforcing exactly one target).
- Feedback and moderation: `reviews`, `disputes`, `announcements`.
- Messaging: `conversations` (unique client/freelancer pair), `messages`.

**Relationships** (1:N unless noted): `users` 1:1 `client_profiles` / `freelancer_profiles`; clients own `projects` and `gig_orders`; projects have requirements, skills, proposals and one accepted `assignment`; proposals belong to one project and freelancer (unique pair); assignments connect project, proposal, client and freelancer; gigs belong to freelancers and have packages; orders reference a gig, package and snapshot price/delivery; payments reference exactly one assignment-project or gig order; assignments receive one review per direction; disputes reference a project; conversations connect one client and one freelancer with many messages; messages reference sender and conversation.

**Keys and integrity.** Every table has a surrogate `BIGINT UNSIGNED` primary key, InnoDB foreign keys with deliberate `ON DELETE` behaviour, unique keys protecting business rules (email, service/provider pairs, proposal per project/freelancer, review per direction, conversation pair, gig slug, package code), and `CHECK` constraints for amounts, ratings and message length. Timestamps are UTC.

### 4.2 Database objects

| Object | Purpose |
| --- | --- |
| `v_assignment_payment_summary` | Agreed/confirmed/pending/outstanding totals and cap for project assignments |
| `v_gig_order_payment_summary` | Same ledger view for gig orders, incl. available-to-submit |
| `v_freelancer_project_summary` | Freelancer workload/rating/project aggregates |
| `trg_assignments_ai_project_state` | Keeps project state and `project_status_history` consistent when an assignment is created |
| `trg_payments_bu_decision_guard` | Prevents invalid payment decision transitions and immutable-field changes |
| `fn_platform_fee` | Platform revenue share used by payments and reports |
| `fn_freelancer_rating` | Aggregate rating used by profiles and directory |
| `sp_create_project` | Database-layer project creation helper |
| `sp_accept_proposal` | Database-layer acceptance helper |
| `sp_decide_payment` | Database-layer payment decision helper |
| `sp_payment_revenue_report` | Monthly confirmed volume and estimated revenue; executed by `/reports` |

### 4.3 Normalization

All tables are in third normal form: no repeating groups (requirements/skills/portfolio are separate rows), no partial dependencies (surrogate keys), and no transitive dependencies (profile attributes live in profile tables; order terms are snapshotted deliberately for historical accuracy).

## 5. Implemented functionality

- **Public:** marketing homepage, login, registration (client or freelancer), gig/profile browse redirected to login when authentication is required.
- **Projects:** clients create drafts, edit while eligible, publish, cancel, and delete only empty drafts; proposals lock editing. Freelancers submit, withdraw and resubmit proposals; clients accept exactly one; assignments progress through start, submission, revision requests and completion.
- **Project and gig management:** gig owners edit and pause/unpublish, republish, archive or delete eligible gigs; agreed order price and delivery days are snapshotted so later edits never change existing orders. Project editing is blocked with an explicit reason once proposals or assignments exist.
- **Gig ordering:** clients order a package, track orders, and both parties progress accept → deliver → revision → complete using the same order pages and filters.
- **Payments:** simulated project and gig payments share one ledger; cap enforcement, idempotent submission, admin confirmation/rejection with reasons, breakdowns and monthly reports.
- **Messaging:** private client↔freelancer inbox with unread badges, read receipts, timestamps, contact actions on gigs, profiles, proposals, assignments and orders; participants only.
- **Reviews and disputes:** mutual reviews per assignment, aggregate ratings, dispute opening, admin triage and resolution.
- **Administration:** accounts, services, skills, payments, disputes, announcements, platform activity.
- **Reporting:** manager/admin reports over projects, services, payment status, monthly revenue (stored procedure) and client/freelancer volume.

## 6. Role-based access control

| Role | Access |
| --- | --- |
| Guest | Homepage, login, registration (catalog pages require sign-in) |
| CLIENT | Projects, proposals on own projects, assignments, gig orders, own payments, messages, reviews, disputes |
| FREELANCER | Projects, own proposals, assignments, gigs/orders, own payments, messages, reviews, disputes |
| ADMIN | All operational administration and reports; no personal messaging inbox |
| MANAGER | Dashboard and reports only |

Enforcement is server-side on every route: `require_user()` re-reads the account status, role guards restrict route groups, and handlers verify ownership (resource IDs are always scoped by the session user). Restricted resources return `404` rather than `403` to avoid disclosing their existence; explicit role denials use `403`. Status guards (project/gig/order/payment state machines) reject impossible transitions server-side.

## 7. Database integrity

- Foreign keys protect every relationship; deliberate `ON DELETE` rules avoid orphaning history (orders, payments and reviews are preserved).
- Unique keys implement business rules (one proposal per freelancer/project, one review per direction, one conversation per pair).
- `CHECK` constraints validate amounts, decision reasons, ratings and message length (1–2000 characters).
- Triggers enforce cross-row invariants (assignment → project state; payment decision guard).
- Payment submission uses transactions with row locking, an idempotency trap for replayed requests, and an outstanding-cap check.
- Order terms and payment amounts are snapshotted; editing a gig never rewrites an existing order.

## 8. Security mechanisms

- Password hashing (`password_hash`/`password_verify`), `session_regenerate_id(true)` on login, session destruction on logout and suspended accounts.
- CSRF tokens on every state-changing form; `verify_csrf()` throws a typed `CsrfException` handled as **403**; unexpected exceptions return 500 ([public/index.php](../public/index.php)).
- Prepared statements for all SQL; output escaped through `e()`.
- Ownership and role checks in every handler; parameterised list filters.
- Validation for message length/UTF-8, proposal budgets/notes, payment caps, status transitions.
- Secrets: `.env` (ignored), `.env.example` placeholders only; demo accounts use a documented synthetic password and `example.test` addresses.
- **Payments are simulated only** — no funds, cards or external providers.

## 9. Testing and verification

- Full regression suite on a pristine isolated rebuild: **139 checks passed, 0 failed** (`scripts/regression-final.sh`, R1–R26) — log: `evidence/messaging/regression-final-live.log`.
- Read-only UI contract/visual harness: **54/54 checks passed** on the live application (`scripts/visual-qa.ps1`) — log: `evidence/messaging/visual-qa-live-final.log`.
- Live migration 004 was applied after a verified, restore-tested backup; pre-migration row counts were preserved (users 28, projects 17, gigs 12, orders 13, assignments 12, payments 12, reviews 21) — schema/count snapshot: `evidence/messaging/live/sql-evidence.log`, procedure: `evidence/messaging/live-migration-runbook.md`.
- Fresh-checkout install verified in an isolated stack: Docker build, database init from `coursework.sql` + `demo_data.sql`, 24/3/2/2/4 objects, all four roles, messaging send, CSRF 403, admin messaging 404, payments and reports.
- Security probes: invalid CSRF → 403; non-participant conversation → 404; admin `/messages` → 404; over-cap payment → 422 with no writes.
- SQL self-checks: `db/smoke_test.sql` (object counts, fees) and `db/regression_test.sql` (proposal totals, report reconciliation).

## 10. Genuine limitations

- Payments are simulated; there is no settlement, card handling or provider integration.
- No self-service password reset or email verification.
- Proposal changes are tracked by `updated_at`; only project status has a dedicated history table.
- Display names are not unique, so directories can show duplicates.
- Role-scoped routes answer `404` rather than `403` for non-disclosure (deliberate).
- Organizations exist as client profile fields; there is no separate organization directory.
- Existing Docker volumes are not migrated automatically; apply `db/migrations/` manually.

## 11. Installation and operation

See the README for commands: copy `.env.example` to `.env`, `docker compose up -d --build`, open <http://localhost:8080/>. On a fresh volume MySQL imports `db/coursework.sql` then `db/demo_data.sql`. Regenerate `coursework.sql` after editing `db/src` with `scripts/build-sql.ps1`. Stop with `docker compose down` (volume retained). The optional audit stack is started with `docker compose -p aifl-audit -f compose.audit.yaml up -d` and stopped with `down` (never `-v` unless the disposable audit data is truly unwanted).

## 12. AI usage record

Two distinct phases must be described accurately in the GenAI declaration:

1. **Guidance/planning phase (2026-11-28).** AI audits and documents proposed fixes (`design/AUDIT-REPORT-V1.md`, `design/FINAL-READINESS.md`, `design/IMPLEMENTATION-GUIDE.md`) were produced as guidance; the documents of that date state that PHP/SQL was not changed at that time.
2. **Direct implementation phase (2026-11-29/30).** Following the module leader's special permission for direct AI coding, AI tools implemented and tested the backend, messaging, management features, migrations and evidence. Commit history (`git log`) records these changes.

Historical documents are retained unaltered except for dated clarification notes; nothing was removed to obscure AI involvement. The signed declaration must describe both phases.
