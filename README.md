# AIFL — AI Freelance Platform

AIFL is a greenfield AI freelancing marketplace built for the PUSL2019 coursework. Clients post projects and buy packaged gigs; freelancers bid, deliver work and sell services; administrators moderate the platform; managers read database-backed reports. The application is a server-rendered PHP monolith backed by MySQL, orchestrated with Docker Compose.

**Main application URL:** <http://localhost:8080/> · Health check: <http://localhost:8080/healthz>

**Documentation:** [technical documentation](docs/TECHNICAL-DOCUMENTATION.md) (architecture, database, security, testing, AI usage record) and the [coursework report guide](docs/REPORT-GUIDE.md). Files under `design/` are dated historical records, labelled as such; the original planning document was archived privately and is not part of the repository.

## Features

- **Accounts and roles.** Registration and login for clients and freelancers; admin and manager accounts from the seed. Server-side authorization and ownership checks on every route; CSRF tokens on all state-changing forms.
- **Projects (clients).** Create, edit, publish, cancel and delete drafts; locked once proposals or assignments exist; requirements, skills, budgets, status history.
- **Proposals and assignments.** Freelancers submit, withdraw and resubmit proposals; clients accept one, then track delivery through start, submission, revision requests and completion.
- **Project and gig management.** Freelancers edit gigs and pause, republish, archive or delete them as eligibility allows; clients edit or cancel projects under the same rules. Agreed order terms are snapshotted so price edits never change an existing order.
- **Orders.** Gig orders move through accept, delivery, revision and completion states; filters and search on the orders/assignments lists.
- **Messaging.** Private client↔freelancer conversations with inbox, read/unread state, timestamps and contact buttons on gigs, profiles, proposals and orders. Participants only; 1–2000 character UTF-8 messages.
- **Reviews and disputes.** Mutual reviews per assignment; disputes raised, triaged and resolved by administrators.
- **Admin and manager.** Account, service, skill, payment, dispute and announcement administration; reports cover project status, monthly activity, payment status and monthly revenue (via a stored procedure), service performance and client/freelancer volume.
- **Marketing homepage.** Dark, animated landing page with the workspace tour; authenticated areas share the same design system.

**Payments are simulated.** The platform records a local ledger only. It never transfers funds, stores card data or contacts a payment provider.

## Technology stack

- PHP 8.4 (`pdo_mysql`, `mbstring`) served by Apache 2.4 with `mod_rewrite`; no framework, no Composer dependencies.
- MySQL 8.4 / InnoDB with foreign keys, triggers, views, functions and stored procedures.
- Vanilla CSS and JavaScript (no build step).
- Docker Compose v2 for the web and database containers.

## System requirements

- Docker Desktop (or Docker Engine with Compose v2) and roughly 1 GB of free disk.
- Free local ports **8080** (main stack) and optionally **8081** (isolated audit stack).
- PowerShell 7/pwsh is only needed for the optional `scripts/*.ps1` helpers; the SQL files are committed, so no generation step is required to run.

## Installation

```powershell
Copy-Item .env.example .env          # review the local-only credentials
docker compose config --quiet
docker compose up -d --build
Invoke-WebRequest http://localhost:8080/healthz
```

Then open <http://localhost:8080/>. The web container bind-mounts the repository, so PHP/CSS/JS edits are served immediately; rebuild only when the `Dockerfile` changes. Stop with `docker compose down` (the database volume is kept).

### Database initialization

On a **fresh volume**, MySQL automatically imports `db/coursework.sql` and then `db/demo_data.sql` (mounted as `/docker-entrypoint-initdb.d` scripts). `coursework.sql` is generated from the ordered fragments in `db/src/`:

```powershell
.\scripts\build-sql.ps1   # optional: regenerate coursework.sql after editing db/src
```

Existing volumes are not reinitialised. Apply the incremental migrations in order when upgrading an older database, or recreate only a disposable local volume:

```
db/migrations/001_gigs.sql … 004_messages.sql
```

## Demonstration accounts

All seed accounts use the synthetic password `DemoPass123!` and addresses on `example.test`. They are for local demonstration only; never reuse them on a deployed system.

| Role | Email |
| --- | --- |
| Client | `demo.client@example.test` |
| Freelancer | `demo.freelancer@example.test` |
| Admin | `demo.admin@example.test` |
| Manager | `demo.manager@example.test` |

The seed also contains additional synthetic Sri Lankan client and freelancer accounts, projects, proposals, gigs, orders, payments, reviews, disputes and messaging threads so directories and reports look realistic immediately.

## Database architecture

The schema contains **24 tables, 3 views, 2 triggers, 2 user-defined functions and 4 stored procedures**, all defined in `db/src/` (tables → functions → views → triggers → procedures) and combined into `db/coursework.sql` by `scripts/build-sql.ps1`.

- **Views** — `v_assignment_payment_summary`, `v_gig_order_payment_summary` (payment caps/outstanding) and `v_freelancer_project_summary`; used by the ledger, reports and dashboards.
- **Triggers** — assignment insert keeps project state/history consistent; payment updates are guarded against invalid decisions.
- **Functions** — `fn_platform_fee` (revenue share) and `fn_freelancer_rating` (aggregate rating).
- **Procedures** — `sp_create_project`, `sp_accept_proposal`, `sp_decide_payment` and `sp_payment_revenue_report`; the last is executed by the manager/admin reports page.

All tables are in third normal form with InnoDB foreign keys and UTC timestamps. Sample data in `db/demo_data.sql` gives every table at least ten meaningful records where applicable.

## Testing

An isolated stack (separate volume, port 8081, database `aifl_audit`) never touches the main database:

```powershell
docker compose build                     # produces the aifl-web:latest image both stacks use
docker compose -p aifl-audit -f compose.audit.yaml up -d
bash scripts/regression-final.sh        # R1–R26, 139 checks against :8081
pwsh -File scripts/visual-qa.ps1        # 54 read-only UI checks
docker compose -p aifl-audit -f compose.audit.yaml down   # keeps the audit volume
```

`db/smoke_test.sql` (object counts, fee calculations) and `db/regression_test.sql` (proposal totals, report reconciliation, workflow fixtures) can be run against any disposable schema. Final verification records live in `evidence/messaging/` — the verification report, the three live logs (regression, visual QA, SQL schema/counts) and screenshots for all four roles. The audit, implementation and design records are under `design/`.

## Known limitations

- Payments are simulated; gig and project payments share one local ledger with no external settlement.
- No self-service password reset or email verification.
- Proposal changes are tracked by row `updated_at`; only project status has a dedicated history table.
- Display names are not unique, so directories can show duplicates.
- Role-scoped routes answer `404` rather than `403` to avoid disclosing resources (deliberate).
- Organizations are represented by client profile fields; there is no organisation directory.
- Existing Docker volumes are not migrated automatically; apply `db/migrations/` updates manually.
