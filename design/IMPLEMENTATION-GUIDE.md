# AIFL — Final Implementation Guide (approved decisions)

Date: 2026-11-28 · Supersedes guidance in AUDIT-REPORT-V1 / FINAL-READINESS · Evidence: `design/evidence/audit-v1/`
**You type and own every code change below** (GenAI policy A7). Each block explains *why* so you can defend it in the presentation.
Order of work: §1 → §2 → §3 (migration on audit DB first) → §4 → §5 regression → §6 evidence. Live DB is never reset; migration applies to live only after audit tests pass.

---

## 1. Proposal resubmission — atomic replacement

**File:** `public/index.php`, replace the whole handler at lines **562–583**.

**Why a transaction, not a bare guarded UPDATE:** the accept handler (`index.php:600`) locks the project row with `SELECT … FOR UPDATE`, and the assignment trigger updates that same row. If resubmission only checks `status='OPEN'` with a plain SELECT, the client can accept another proposal between your check and your UPDATE — leaving a SUBMITTED proposal on an ASSIGNED project. Locking the project row first serializes resubmission against accept/publish/trigger writes; locking the proposal row serializes against concurrent withdraw/accept.

```php
if (preg_match('#^/projects/([1-9][0-9]*)/proposals$#', $path, $match) && $method === 'POST') {
    verify_csrf();
    if ($user['role'] !== 'FREELANCER') { http_response_code(403); exit('Forbidden'); }
    $id = (int) $match[1];
    $bid = (float) ($_POST['bid_amount'] ?? 0);
    $days = (int) ($_POST['estimated_days'] ?? 0);
    $note = trim((string) ($_POST['cover_note'] ?? ''));
    $db = app_db();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT budget_min,budget_max,status FROM projects WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        if (!$project || $project['status'] !== 'OPEN'
            || $bid < (float) $project['budget_min'] || $bid > (float) $project['budget_max']
            || $days < 1 || $days > 365 || mb_strlen($note) < 30) {
            $db->rollBack();
            layout('Proposal not submitted', alert_message('Check that the project is open, your price is within budget, your note has at least 30 characters and your duration is 1–365 days.') . '<p><a href="/projects/' . $id . '">Return to project</a></p>');
            exit;
        }
        $stmt = $db->prepare('SELECT id,status FROM proposals WHERE project_id=? AND freelancer_id=? FOR UPDATE');
        $stmt->execute([$id, $user['id']]);
        $existing = $stmt->fetch();
        if ($existing && $existing['status'] === 'WITHDRAWN') {
            $db->prepare("UPDATE proposals SET status='SUBMITTED', cover_note=?, bid_amount=?, estimated_days=? WHERE id=? AND status='WITHDRAWN'")
                ->execute([$note, number_format($bid, 2, '.', ''), $days, (int) $existing['id']]);
        } elseif ($existing) {
            $db->rollBack();
            layout('Proposal already exists', alert_message('You already submitted a proposal for this project.'));
            exit;
        } else {
            $db->prepare('INSERT INTO proposals(project_id,freelancer_id,cover_note,bid_amount,estimated_days) VALUES(?,?,?,?,?)')
                ->execute([$id, $user['id'], $note, number_format($bid, 2, '.', ''), $days]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $e;
    }
    redirect('/projects/' . $id);
}
```

Guarantees: owner-only (session id in the keyed SELECT); OPEN enforced under lock; only WITHDRAWN rows revived; SUBMITTED/ACCEPTED/REJECTED untouched (unique key `uq_proposals_project_freelancer` preserved); budget/days/note validation unchanged; `updated_at` auto-tracks the change (no proposal history table exists — state this limitation in report §4). The 1062 catch is no longer needed because duplicates are detected under the lock.

**Regression tests (audit DB :8081):**
1. submit → withdraw → resubmit: 303; row SUBMITTED with new bid/note; `updated_at` changed.
2. resubmit again while SUBMITTED: "already exists" page; row count unchanged.
3. **race scenario:** freelancer A withdraws; client accepts freelancer B; A resubmits → validation page (project ASSIGNED), A's row stays WITHDRAWN.
4. bid outside budget / note <30 chars / days 0 → validation page, no write.
5. withdraw an ACCEPTED proposal → 409.
6. second freelancer's proposal unaffected throughout.

## 2. CSRF — preserve the pre-set status

**File:** `public/index.php`, catch block at **1166–1169**. `verify_csrf()` (bootstrap.php:69–75) already sets 403 then throws; the catch overwrites it with 500. Change only the status line:

```php
} catch (Throwable $error) {
    error_log($error->getMessage());
    if (http_response_code() < 400) { http_response_code(500); }
    layout('Something went wrong', /* …existing markup unchanged… */);
}
```

`http_response_code()` with no argument returns the current status (200 default), so unexpected exceptions still become 500 while 403/404/409/422 set earlier survive. `hash_equals` validation is untouched. Every POST handler calls `verify_csrf()` before any SQL, so rejected requests cannot write.

**Tests:** invalid-token POST → **403** and `SELECT COUNT(*)` of the target table identical before/after; valid flows unchanged; (optional) point a scratch copy at a stopped DB → genuine exception still 500.

## 3. Gig payments — Option A, finalized

### 3.1 Schema decision
One `payments` ledger; each row targets **exactly one** of {assignment, gig order}:
- `assignment_project_id` becomes NULL-able (FK retained).
- new `gig_order_id` NULL-able FK → `gig_orders(id)`.
- `CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL))` — boolean XOR: exactly one target non-NULL.
- existing rows all have a project target → migration preserves them untouched.
- `uq_payments_reference`, `chk_payments_amount`, `chk_payments_status`, `chk_payments_decision` and trigger `trg_payments_bu_decision_guard` unchanged — they key on id/status/immutable fields, not the target, so admin decisions, idempotency and rejection-reason rules work for gig payments with zero changes.
- Normalization: still 3NF (non-key attributes depend only on the payment key); the XOR is a participation constraint, documented in the ERD as exclusive arc.

### 3.2 Migration — new file `db/migrations/003_gig_payments.sql`
```sql
ALTER TABLE payments DROP FOREIGN KEY fk_payments_assignment;
ALTER TABLE payments MODIFY assignment_project_id BIGINT UNSIGNED NULL;
ALTER TABLE payments ADD COLUMN gig_order_id BIGINT UNSIGNED NULL AFTER assignment_project_id;
ALTER TABLE payments ADD CONSTRAINT fk_payments_assignment FOREIGN KEY (assignment_project_id) REFERENCES assignments(project_id);
ALTER TABLE payments ADD CONSTRAINT fk_payments_gig_order FOREIGN KEY (gig_order_id) REFERENCES gig_orders(id);
ALTER TABLE payments ADD CONSTRAINT chk_payments_single_target CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL));
ALTER TABLE payments ADD KEY ix_payments_gig (gig_order_id, status, id);

CREATE OR REPLACE VIEW v_gig_order_payment_summary AS
SELECT o.id AS gig_order_id, o.agreed_price AS agreed_total,
  COALESCE(SUM(CASE WHEN pay.status='CONFIRMED' THEN pay.amount ELSE 0 END),0.00) AS confirmed_total,
  COALESCE(SUM(CASE WHEN pay.status='SUBMITTED' THEN pay.amount ELSE 0 END),0.00) AS pending_total,
  o.agreed_price - COALESCE(SUM(CASE WHEN pay.status='CONFIRMED' THEN pay.amount ELSE 0 END),0.00) AS outstanding,
  o.agreed_price - COALESCE(SUM(CASE WHEN pay.status IN ('CONFIRMED','SUBMITTED') THEN pay.amount ELSE 0 END),0.00) AS available_to_submit,
  CASE
    WHEN COALESCE(SUM(CASE WHEN pay.status='CONFIRMED' THEN pay.amount ELSE 0 END),0.00) = o.agreed_price THEN 'PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status='CONFIRMED' THEN pay.amount ELSE 0 END),0.00) > 0 THEN 'PARTIALLY_PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status='SUBMITTED' THEN pay.amount ELSE 0 END),0.00) > 0 THEN 'PENDING'
    ELSE 'UNPAID'
  END AS payment_status
FROM gig_orders o LEFT JOIN payments pay ON pay.gig_order_id = o.id
GROUP BY o.id, o.agreed_price;
```
Apply to **audit first**: `docker exec -i aifl-audit-db-audit-1 mysql -uroot -paudit-root-password aifl_audit < db/migrations/003_gig_payments.sql`
Then mirror the same column/constraint/index/view definitions into `db/src/01_tables.sql` (payments block) and `db/src/03_views.sql`, and run `scripts/build-sql.ps1` so `db/coursework.sql` (fresh installs) matches. Apply to live only after §5 passes: same command against `aifl-db-1` / `aifl`.

### 3.3 Rollback plan
Precondition: **no gig-target rows exist** (check `SELECT COUNT(*) FROM payments WHERE gig_order_id IS NOT NULL;`). On the audit DB you may delete test gig payments first; on live, if real gig payments exist, do NOT roll back — keep the column.
```sql
ALTER TABLE payments DROP CHECK chk_payments_single_target;
ALTER TABLE payments DROP FOREIGN KEY fk_payments_gig_order;
ALTER TABLE payments DROP KEY ix_payments_gig;
ALTER TABLE payments DROP COLUMN gig_order_id;
ALTER TABLE payments MODIFY assignment_project_id BIGINT UNSIGNED NOT NULL;
DROP VIEW IF EXISTS v_gig_order_payment_summary;
-- then re-import the original sp_payment_revenue_report from db/src/05_procedures.sql
```
(`fk_payments_assignment` was re-added by the migration, so it survives rollback.)

### 3.4 PHP — new route `POST /orders/{id}/payments`
Add next to the order action handler (~index.php:1011). Mirrors the assignment handler (761–784) with three gig-specific rules: client-owner only, order must be **COMPLETED** (submission never auto-confirms), and amount capped by the view's `available_to_submit`. Transaction + `FOR UPDATE` on the order row makes the cap check race-safe against concurrent submissions.
```php
if (preg_match('#^/orders/([1-9][0-9]*)/payments$#', $path, $match) && $method === 'POST') {
    verify_csrf();
    $orderId = (int) $match[1];
    $amount = round((float) ($_POST['amount'] ?? 0), 2);
    $memo = trim((string) ($_POST['memo'] ?? '')) ?: null;
    $reference = trim((string) ($_POST['reference'] ?? ''));
    if (!preg_match('/^[0-9a-f-]{36}$/i', $reference)) { http_response_code(422); exit('Invalid payment reference'); }
    $db = app_db();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT client_id,status FROM gig_orders WHERE id=? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order || (int) $order['client_id'] !== (int) $user['id'] || $order['status'] !== 'COMPLETED' || $amount <= 0) {
            $db->rollBack(); http_response_code(403); exit('Payment is not allowed');
        }
        $stmt = $db->prepare('SELECT available_to_submit FROM v_gig_order_payment_summary WHERE gig_order_id=?');
        $stmt->execute([$orderId]);
        if ($amount > (float) $stmt->fetchColumn()) { $db->rollBack(); http_response_code(422); exit('Amount exceeds the outstanding order balance'); }
        $stmt = $db->prepare('SELECT gig_order_id,amount,memo FROM payments WHERE reference=?');
        $stmt->execute([$reference]);
        $replay = $stmt->fetch();
        if ($replay) {
            if ((int) $replay['gig_order_id'] !== $orderId || (float) $replay['amount'] !== $amount || (string) ($replay['memo'] ?? '') !== (string) ($memo ?? '')) {
                $db->rollBack(); http_response_code(409); exit('Payment reference payload conflict');
            }
            $db->commit(); redirect('/orders/' . $orderId);
        }
        $db->prepare('INSERT INTO payments(gig_order_id,reference,amount,memo) VALUES(?,?,?,?)')
            ->execute([$orderId, $reference, number_format($amount, 2, '.', ''), $memo]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $e;
    }
    redirect('/orders/' . $orderId);
}
```
UI: on the order detail page (~996–1006), when the viewer is the client and status is COMPLETED, render a payment form (amount, reference UUID, memo) posting to the new route, plus a ledger panel from `v_gig_order_payment_summary` — copy the markup pattern from the assignment page. Note: the *assignment* payment handler currently has no outstanding-balance cap; adding the same view-based check there is an optional consistency improvement, not required.

### 3.5 Existing queries that must become target-aware
- **Admin payment queue** (`index.php:1038`): inner join on projects would hide gig rows. Replace with:
```sql
SELECT pay.id,pay.amount,pay.status,pay.created_at,COALESCE(p.title,g.title) AS title,u.display_name
FROM payments pay
LEFT JOIN projects p ON p.id=pay.assignment_project_id
LEFT JOIN gig_orders o ON o.id=pay.gig_order_id
LEFT JOIN gigs g ON g.id=o.gig_id
JOIN users u ON u.id=COALESCE(p.client_id,o.client_id)
ORDER BY pay.created_at DESC LIMIT 50
```
- **`/my/payments`** (701–722): keep the assignment query; add a parallel gig query and a second "Gig order ledger" panel, including its rows in the totals loop:
  - client: `SELECT v.*,g.title FROM v_gig_order_payment_summary v JOIN gig_orders o ON o.id=v.gig_order_id JOIN gigs g ON g.id=o.gig_id WHERE o.client_id=?`
  - freelancer: same with `o.freelancer_id=?`
- **Manager client/freelancer breakdowns** (1122–1123): replace the `LEFT JOIN payments pay ON pay.assignment_project_id=a.project_id` with a target-resolving subquery, e.g. for clients:
```sql
LEFT JOIN (
  SELECT COALESCE(pj.client_id,o.client_id) AS client_id, pay.status, pay.amount
  FROM payments pay
  LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id
  LEFT JOIN projects pj ON pj.id=a.project_id
  LEFT JOIN gig_orders o ON o.id=pay.gig_order_id
) pay ON pay.client_id=u.id
```
  Freelancer version: `COALESCE(pr.freelancer_id,o.freelancer_id)` with `LEFT JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id`.
- **Summary tiles / payment-status table** (1116, 1119): read `payments` directly → gig volume included automatically, no change.

### 3.6 Documentation updates required (report §1–2)
ERD: add `GigOrder 1 — 0..* Payment` and mark Payment's two FKs as an exclusive arc. Relational mapping: new `gig_order_id` FK column + XOR CHECK. Data dictionary: `payments` rows updated (nullability, new column, `chk_payments_single_target`, `ix_payments_gig`); new view `v_gig_order_payment_summary` (views now 3). 3NF argument unchanged. Regenerate any Workbench diagram after migration.

## 4. Stored procedure integration

`sp_payment_revenue_report`'s definitions (CONFIRMED only, month of `decided_at`, principal + `fn_platform_fee` 5%) **exactly match** the manager monthly table at index.php:1121 — verified column-by-column. Extend it for gig targets (same migration file, after the view):
```sql
DROP PROCEDURE IF EXISTS sp_payment_revenue_report;
DELIMITER $$
CREATE PROCEDURE sp_payment_revenue_report(IN p_start_utc DATETIME(6), IN p_end_exclusive_utc DATETIME(6), IN p_service_id BIGINT UNSIGNED)
BEGIN
  IF p_start_utc IS NULL OR p_end_exclusive_utc IS NULL OR p_start_utc >= p_end_exclusive_utc THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid report range';
  END IF;
  SELECT DATE_FORMAT(pay.decided_at,'%Y-%m') AS month_key,
         COUNT(*) AS confirmed_count,
         CAST(SUM(pay.amount) AS DECIMAL(11,2)) AS payment_volume,
         CAST(SUM(fn_platform_fee(pay.amount)) AS DECIMAL(11,2)) AS estimated_platform_revenue
  FROM payments pay
  LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id
  LEFT JOIN projects p ON p.id=a.project_id
  LEFT JOIN gig_orders o ON o.id=pay.gig_order_id
  LEFT JOIN gigs g ON g.id=o.gig_id
  WHERE pay.status='CONFIRMED'
    AND pay.decided_at >= p_start_utc AND pay.decided_at < p_end_exclusive_utc
    AND (p_service_id IS NULL OR p.service_id=p_service_id OR g.service_id=p_service_id)
  GROUP BY DATE_FORMAT(pay.decided_at,'%Y-%m')
  ORDER BY month_key;
END$$
DELIMITER ;
```
Mirror into `db/src/05_procedures.sql` + rebuild coursework.sql. Then replace the query at **index.php:1121** with:
```php
$stmt = $db->prepare('CALL sp_payment_revenue_report(?, ?, NULL)');
$stmt->execute(['2000-01-01 00:00:00', gmdate('Y-m-d H:i:s', strtotime('+1 day'))]);
$paymentMonthly = $stmt->fetchAll();
```
and update the table mapper (1128) to the procedure's column names (`confirmed_count`). **Verification:** `CALL` output must equal the direct `SELECT … FROM payments WHERE status='CONFIRMED' GROUP BY month` row-for-row (run both, diff). Keep `sp_create_project`, `sp_accept_proposal`, `sp_decide_payment` untouched — their PHP equivalents are stable and tested.

## 5. Final regression suite (isolated :8081, after your implementation)

Start: `docker compose -p aifl-audit -f compose.audit.yaml up -d`. Logins: `demo.{role}@example.test` / `DemoPass123!`. Use the curl pattern from AUDIT-REPORT-V1 §12 (per-field `--data-urlencode`, CSRF scraped from the form).

| # | Test | Expected |
|---|------|----------|
| R1 | §1 tests 1–6 (resubmit, duplicate, race, validation, withdraw-accepted) | as listed |
| R2 | invalid CSRF on project create + gig payment | 403; table counts unchanged |
| R3 | project lifecycle create→publish→propose→accept→start→submit→revisions→resubmit→complete | COMPLETED; trigger history rows |
| R4 | gig lifecycle create→publish→order→start→deliver→revision→redeliver→complete | COMPLETED; **no payment row created** |
| R5 | gig payment: submit ≤ agreed_price | 303; row with gig_order_id set, assignment_project_id NULL |
| R6 | replay same payload / changed amount | 303 idempotent / 409 |
| R7 | amount > outstanding | 422 |
| R8 | payment before completion / by freelancer / by other client | 403 |
| R9 | admin confirm then reject another (reason required) | CONFIRMED / REJECTED; trigger blocks reason-less rejection |
| R10 | `v_gig_order_payment_summary` | agreed/confirmed/outstanding reconcile; PAID when fully confirmed |
| R11 | XOR + FK probes: INSERT both targets / neither / gig_order_id 999999 | CHECK error / CHECK error / 1452 |
| R12 | mutual reviews + duplicate | 201/303 then 409; `fn_freelancer_rating` updates |
| R13 | manager `/reports` | monthly table == `CALL sp_payment_revenue_report` == direct SELECT; client/freelancer breakdowns include gig volume; fee = 5% |
| R14 | `/my/payments` both roles | project + gig ledgers, totals = sum of rows |
| R15 | role sweep + isolation probes + guest redirect | as v1 (403/404/303) |
| R16 | UI spot check 390/600/768/1024/1440 on changed pages (order detail, my/payments, admin payments, reports) | zero overflow, button standard unchanged |
| R17 | existing project payments (seeded rows) | untouched amounts/statuses; assignment ledger unchanged |

Only after R1–R17 pass: apply migration + code to live, re-run R3–R14 smoke on live with **new** records, never resetting the volume.

## 6. Coursework evidence — final inventory (post-migration schema)

| Brief item | Source now | Action |
|---|---|---|
| ER/EER diagram | 01_tables.sql incl. payments dual FK | Draw (draw.io/Workbench); show exclusive arc Payment→{Assignment,GigOrder} |
| Assumptions | PRD.md §2 | Expand into report §1 (simulated payments, single ledger, UTC) |
| Relational mapping | 01_tables.sql | Write ER→table steps incl. gig_order_id |
| 3NF steps | schema | Write 1NF→3NF with junction-table + payments examples |
| Data dictionary | `db/report_section_evidence.sql` | Run + format; **update payments entry + new view** |
| CREATE TABLE screenshots | coursework.sql / live DB | `SHOW CREATE TABLE payments\G` etc. after migration |
| Implementation diagram | live DB | Workbench reverse-engineer post-migration |
| ≥10 rows/table | live DB verified | Screenshot `SELECT * … LIMIT 12` per table (payments now incl. gig rows) |
| Triggers (2) | 04_triggers.sql | Screenshot assignment insert → history; SIGNAL error |
| UDFs (2) | 02_functions.sql | Screenshot `SELECT fn_platform_fee(300), fn_freelancer_rating(6);` |
| Views (3) | 03_views.sql | Screenshot all three views' results |
| Procedures (4) | 05_procedures.sql | Screenshot `CALL sp_payment_revenue_report(...)` **from the app flow** + CLI |
| DDL+DML list | db/src, migrations, coursework.sql | Appendix with screenshots |
| Evaluation | AUDIT-REPORT-V1 + this guide | Report §4 strengths/weaknesses/future work |
| App screenshots | 52 in design/evidence/audit-v1 | Add post-fix shots of order payment + reports |
| Individual contribution | git log | Commit each fix separately; presentation segments per member |
| GenAI declaration | brief appendix | Sign; declare guidance-only assistance |

**Submission checklist (Critical):** public repo link in report · report §1–4 to DLE · 15-min faces-on recording on cloud drive + link · signed declaration · deadline 10/12/2026 16:00 SL.

## 7. Prioritized file list

1. `public/index.php` — §1 handler (562–583), §2 catch (1166–1169), §3.4 route + order UI, §3.5 queries (701–722, 1038, 1122–1123), §4 CALL (1121, 1128)
2. `db/migrations/003_gig_payments.sql` — new (§3.2 + §4 procedure)
3. `db/src/01_tables.sql`, `03_views.sql`, `05_procedures.sql` — mirror final schema; run `scripts/build-sql.ps1`
4. Report document — §6 documentation updates
5. Commits per fix; README audit-stack note; repo public + links (last, before submission)