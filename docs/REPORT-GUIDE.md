# Report Guide — mapping coursework sections to the repository

For the group member preparing the PUSL2019 report. It lists the authoritative files and evidence for each section. Only cite results that appear in the referenced files; do not invent measurements, and do not describe yourself as author of earlier implementation work (see "Accuracy rules" at the end).

Start with [docs/TECHNICAL-DOCUMENTATION.md](TECHNICAL-DOCUMENTATION.md) — the single current technical reference. The `design/` documents are historical records, labelled as such.

## Section 1 — Database Design

| Report topic | Authoritative files / evidence |
| --- | --- |
| System introduction | [docs/TECHNICAL-DOCUMENTATION.md](TECHNICAL-DOCUMENTATION.md) §1–3; [README.md](../README.md); homepage screenshots in `evidence/phase1/01-home-*.png` |
| ER/EER diagram | Not yet drawn — generate it yourself from the final schema (MySQL Workbench → Database → Reverse Engineer against `localhost:8080`, or from `db/src/01_tables.sql`). Do not reuse an invented diagram |
| Assumptions | Technical documentation §4–5 (simulated payments, single ledger, UTC, one conversation per pair, snapshot order terms) |
| Cardinality and participation | Technical documentation §4.1; foreign keys in [db/src/01_tables.sql](../db/src/01_tables.sql); migrations [003](../db/migrations/003_gig_payments.sql) and [004](../db/migrations/004_messages.sql) |
| Relational mapping | [db/src/01_tables.sql](../db/src/01_tables.sql) (all 24 tables), [db/src/03_views.sql](../db/src/03_views.sql) |
| Primary and foreign keys | `01_tables.sql`; constraint inventory in `evidence/messaging/live/sql-evidence.log` |
| Normalization to 3NF | Technical documentation §4.3 (justification you can expand with examples) |
| Data dictionary | Column definitions in `01_tables.sql`; read-only queries in [db/report_section_evidence.sql](../db/report_section_evidence.sql) |

## Section 2 — Database Implementation

| Report topic | Authoritative files / evidence |
| --- | --- |
| CREATE TABLE statements | [db/coursework.sql](../db/coursework.sql) (combined, build order) or `db/src/01_tables.sql`; migration files for incremental changes |
| Constraints | `01_tables.sql`; live constraint counts and `SHOW CREATE TABLE` output in `evidence/messaging/live/sql-evidence.log` |
| Implemented database diagram | The ERD you reverse-engineer from the running final DB; screenshot the Workbench model |
| Sample records | [db/demo_data.sql](../db/demo_data.sql); live row counts in the technical documentation §9 and the SQL evidence log. Capture fresh `SELECT … LIMIT` screenshots yourself |
| SQL execution evidence | [README.md](../README.md) install commands; `evidence/messaging/live/sql-evidence.log`; `evidence/messaging/regression-final-live.log`; screenshots in `evidence/messaging/live/` |

## Section 3 — Advanced SQL

| Object | Definition | Purpose | Execution evidence |
| --- | --- | --- | --- |
| `trg_assignments_ai_project_state` | [db/src/04_triggers.sql](../db/src/04_triggers.sql) | Assignment row keeps project state/history consistent | Trigger tests in `evidence/messaging/regression-final-live.log`; screenshot `SHOW TRIGGERS` / workflow |
| `trg_payments_bu_decision_guard` | same file | Blocks invalid payment decisions and immutable-field edits | Regression payment tests; audit report §5 |
| `fn_platform_fee` | [db/src/02_functions.sql](../db/src/02_functions.sql) | Platform revenue share | [db/smoke_test.sql](../db/smoke_test.sql) fee checks; used by the report procedure |
| `fn_freelancer_rating` | same file | Aggregate rating for profiles/directory | Live profile screenshots (`evidence/messaging/live/`) |
| `v_assignment_payment_summary` | [db/src/03_views.sql](../db/src/03_views.sql) | Project payment caps/outstanding | Ledger pages; regression cap tests |
| `v_gig_order_payment_summary` | same file | Gig order ledger/caps | `/my/payments` gig ledger, [public/index.php](../public/index.php) |
| `v_freelancer_project_summary` | same file | Freelancer workload/rating aggregates | Dashboard/profile pages |
| `sp_create_project` | [db/src/05_procedures.sql](../db/src/05_procedures.sql) | DB-layer project helper | Demonstrate with `CALL` + output screenshot |
| `sp_accept_proposal` | same file | DB-layer acceptance helper | `CALL` + output screenshot |
| `sp_decide_payment` | same file | DB-layer decision helper | `CALL` + output screenshot |
| `sp_payment_revenue_report` | same file | Monthly revenue report | Executed by `/reports` ([public/index.php](../public/index.php)); manager report screenshot `evidence/messaging/live/manager-reports.png` |

Capture your own `SHOW CREATE TRIGGER/FUNCTION/VIEW/PROCEDURE` and `CALL` output screenshots for the report; explain that the first three procedures are database-layer helpers while `sp_payment_revenue_report` is integrated into the web application.

## Section 4 — Critical Evaluation

| Report topic | Authoritative files / evidence |
| --- | --- |
| Strengths | Technical documentation §5–8; feature screenshots in `evidence/messaging/live/` and `evidence/messaging/` |
| Genuine limitations | Technical documentation §10 (same list as README) — use these, do not invent others or repeat resolved audit findings |
| Database design evaluation | Technical documentation §4.3, §7; [design/AUDIT-REPORT-V1.md](../design/AUDIT-REPORT-V1.md) "Post-audit status" for what was fixed |
| Security and integrity | Technical documentation §7–8; negative probes summarised in §9 (403/404/422) |
| Testing results | 139/139 (`evidence/messaging/regression-final-live.log`), 54/54 (`evidence/messaging/visual-qa-live-final.log`), clean-install summary in §9; earlier milestone logs in `design/evidence/payments-v1/` — quote them as dated results |
| Future improvements | The limitations list plus optional ideas (password reset, rate limiting, organization directory, proposal history table) framed as future work only |

## Evidence map

- `evidence/messaging/live/` — final live screenshots for all four roles (inbox, conversation, contact button, project/gig actions, order filters, admin, manager) + `sql-evidence.log`.
- `evidence/messaging/` — earlier functional screenshots and `verification-report.md` (superseded counts inside; use the final logs for current numbers).
- `evidence/phase1/`, `evidence/baseline/`, `evidence/design-v1/` — homepage/UI evolution.
- `design/evidence/audit-v1/` — 52 audit screenshots; `design/evidence/payments-v1/` — migration-003 evidence and logs; `design/evidence/redesign-v1/` — redesign review shots.

## Accuracy rules

- Historical docs (`ART-DIRECTION`, `AUDIT-REPORT-V1`, `FINAL-READINESS`, `IMPLEMENTATION-GUIDE`, `INTEGRATION-NOTES`, `REDESIGN-MAP`) describe earlier states and plans. Cite them as history, not as the current specification; current counts and behaviour come from the technical documentation and the final logs.
- Do not claim the new member wrote earlier code or produced earlier evidence. The AI usage record in the technical documentation §12 must be reflected accurately in the GenAI declaration: an initial guidance-only phase, then direct AI implementation under the module leader's special permission.
