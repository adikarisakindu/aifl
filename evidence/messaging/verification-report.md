# Marketplace messaging — verification report

Date: 2026-11-29
Branch: `feature/marketplace-messaging`
Base commit before this pass: `3bd99b2`

This report records the checks actually run against the isolated audit stack
(`localhost:8081`, database `aifl_audit`). The live stack (`localhost:8080`,
database `aifl`) was only read and guarded; migration 004 was **not** applied to it.

## 1. Reported bug and fix

Symptom: `POST /messages/{id}` returned HTTP 500 for some message bodies.

Server log evidence:

```
SQLSTATE[HY000]: General error: 1366 Incorrect string value: '\x97 ...'
for column 'body' at row 1
```

Cause: the request body was trimmed and length-checked but never validated as
UTF-8. Invalid bytes reached the `utf8mb4` `body` column and MySQL raised 1366,
which the app surfaced as 500.

Fix in `public/index.php`:

```php
$rawBody = (string) ($_POST['body'] ?? '');
if (!mb_check_encoding($rawBody, 'UTF-8')) {
    http_response_code(422);
    exit('Messages must use valid UTF-8 text.');
}
$body = trim($rawBody);
```

Invalid UTF-8 now returns a clean 422 and never writes a row.

## 2. Test-harness corrections (no assertion weakened)

`scripts/regression-final.sh` had defects that made real behaviour look broken:

- Three requests used `/my/my/gigs` (404); corrected to `/my/gigs`.
- The reply test embedded an em dash that Windows argv converted to CP1252,
  producing invalid UTF-8. Replaced with ASCII `-`.
- The invalid-UTF-8 test built its body in argv, which could not carry raw
  bytes. It now writes `\x97` to a file and posts it with
  `--data-urlencode body@file`.
- Temp directory made overridable via `REGRESSION_TMP` for native Windows curl.
- Script now exits non-zero on failure (`exit 1`) instead of relying on the
  last test's status.

## 3. Full regression result

Command (fresh audit volume each run):

```bash
REGRESSION_TMP='C:/devs/AIFL/.tmp-regression/final' \
  bash scripts/regression-final.sh
```

Result: **139 passed, 0 failed** (exit code 0).

| Section | Passed |
|---|---|
| R1 proposal resubmission + atomicity | 12 |
| R2 CSRF no-write | 3 |
| R3 project lifecycle | 6 |
| R4 gig lifecycle + R5–R8 gig payments | 19 |
| R9 project payment + rejection rules | 4 |
| R11 XOR / FK integrity probes | 3 |
| R12 reviews | 3 |
| R13/R14 reports and ledgers | 7 |
| R15 role isolation | 3 |
| R22 genuine concurrency | 13 |
| R23 gig edit / ownership / archive / delete | 20 |
| R24 project edit / cancel / delete | 19 |
| R25 messaging | 19 |
| R26 management UI consistency | 8 |
| R17 seeded project payments preserved | 10 rows / $5,525.00 |
| **Total** | **139 / 139** |

No HTTP 500 was logged during the run.

## 4. Schema guard on the live stack

`.tmp-regression/guard-check.sh` result: **28 passed, 0 failed**.

- All four demo accounts log in on 8080 and 8081 with `DemoPass123!`.
- Live `/messages` → 404 (no `conversations` table, guard active).
- Live navigation has no `/messages` link.
- Live gig page has no "Message freelancer" button.
- Live homepage 200, `/healthz` = `ok`, CSS still uses `#608BFF`.
- Audit stack: client inbox 200, nav link present, seeded conversation visible,
  contact button present; admin and manager `/messages` → 404.

## 5. Database verification

### Migration 004 matches fresh install

Applied `db/migrations/004_messages.sql` to a copy of the live pre-004 schema
(no `conversations`/`messages` tables) in a temporary database. The resulting
DDL was byte-identical (ignoring `AUTO_INCREMENT`) to the same tables created by
`db/coursework.sql` on a fresh database.

### Constraints enforced (audit database)

| Probe | Error |
|---|---|
| Duplicate client/freelancer pair | 1062 `uq_conversations_pair` |
| Invalid `client_id` | 1452 `fk_conversations_client` |
| Invalid `conversation_id` | 1452 `fk_messages_conversation` |
| Empty body | 3819 `chk_messages_body` |
| Body > 2000 chars | 3819 `chk_messages_body` |
| Valid Unicode insert | 1 row |

### Fresh install

`coursework.sql` then `demo_data.sql` loaded into an empty database with the
server default collation:

```
COURSEWORK_OK
DEMO_DATA_OK
users 22, projects 14, gigs 10, gig_orders 10, payments 10,
conversations 3, messages 8
4 foreign keys, 1 check constraint on messaging tables
```

Re-running `demo_data.sql` left conversations/messages at 3/8, confirming the
sample data is idempotent.

### Messaging seed

| Conversation | Participants | Messages | Unread (last inbound) |
|---|---|---|---|
| 1 | Demo Client ↔ Demo Freelancer | 4 | 1 |
| 2 | Nethmi Perera ↔ Demo Freelancer | 2 | 1 |
| 3 | Demo Client ↔ Sachini Ranasinghe | 2 | 1 |

## 6. UI checks

Screenshots in this folder:

- `client-dashboard.jpeg`, `client-my-projects.jpeg`, `client-my-orders.jpeg`,
  `client-my-assignments.jpeg`
- `client-messages-inbox.jpeg`, `client-conversation-read-receipt.jpeg`
- `freelancer-my-gigs.jpeg`, `freelancer-gig-detail.jpeg`,
  `freelancer-gig-edit.jpeg`, `freelancer-my-orders.jpeg`,
  `freelancer-my-assignments.jpeg`, `freelancer-messages-inbox.jpeg`

Verified in the running app:

- Inbox lists conversations newest first with unread badges.
- Opening a conversation marks inbound messages read; the sender sees `Read`.
- Sending a message from the UI stores it and shows `Delivered`.
- Orders and Assignments filter bars render as one horizontal control group on
  desktop and stack cleanly at the mobile breakpoint.

UI fix in this pass: the Orders/Assignments filter used a nested
`<form class="cluster">` inside `.filter-bar`, which broke the flex layout.
Both now use the established `form.filter-bar` pattern, with mobile rules in
`public/assets/app.css`.

## 7. Live migration status

*Dated note: this section described the pre-deployment state. Migration 004 was
subsequently applied on 2026-11-30 after a verified, restore-tested backup; the
live database now has `conversations` and `messages`, the temporary schema guard
was removed, and `/messages` is live for clients and freelancers. See §8 below and
`evidence/messaging/live-migration-runbook.md` (now marked executed).*

Not applied at the time of writing. The live database had no `conversations`/`messages` tables,
so the app guard kept `/messages` at 404.

## 8. Live deployment (2026-11-30)

Migration 004 was applied to the live database after a verified backup
(`backups/aifl-pre-004-final-20261130.sql`, restore-tested against a scratch
schema). Results:

- Live schema: `conversations` + `messages` created; 4 FOREIGN KEY, 1 CHECK,
  2 PRIMARY KEY, 1 UNIQUE constraint (verified via information_schema).
- Seed: 11 conversations / 41 messages inserted with only the messaging block
  of `db/demo_data.sql`; no unrelated rows created.
- Preservation: users 28, projects 17, proposals 17, gigs 12, gig_packages 32,
  gig_orders 13, assignments 12, payments 12, reviews 21, disputes 12 — all
  identical to pre-migration counts.
- Guard `messaging_enabled()` removed after both live and audit databases had
  the tables; `php -l` clean on modified files.
- Live authz: admin `/messages` 404; non-participant conversation 404; bad CSRF
  on send 403; empty/>2000/non-UTF-8 body 422.
- Regression suite on a pristine `aifl_audit` rebuild: 139 passed, 0 failed
  (`regression-final-live.log`). Visual QA on live: 54/54 PASS
  (`visual-qa-live-final.log`).
- Screenshots for all four roles: `live/` (client inbox, conversation, project
  actions, order filters, gig contact button; freelancer gig actions, gig edit,
  inbox; admin dashboard/payments; manager reports). SQL snapshot:
  `live/sql-evidence.log`.
