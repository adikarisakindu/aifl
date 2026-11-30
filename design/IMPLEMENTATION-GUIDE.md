# AIFL — Final Implementation Guide (approved decisions)

> **Historical record (superseded):** this guide describes the migration-003 milestone and an earlier AI-usage phase. The changes were subsequently applied directly by AI tools under the module leader's special permission; the final system is specified in `docs/TECHNICAL-DOCUMENTATION.md` (24 tables / 3 views; the counts in this guide refer to the 003-era schema). Not the current specification.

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

## 2. CSRF — dedicated exception type (corrected)

A status-code guard (`if (http_response_code() < 400)`) is wrong: an unexpected exception after some earlier 4xx would keep the 4xx instead of 500. Distinguish **expected** CSRF failures by type instead.

**File 1:** `src/bootstrap.php`, above `verify_csrf()` (line ~69):
```php
final class CsrfException extends RuntimeException {}
```
and inside `verify_csrf()` replace the two lines `http_response_code(403); throw new RuntimeException('Invalid form token.');` with:
```php
        throw new CsrfException('Invalid form token.');
```
`hash_equals` comparison stays exactly as is.

**File 2:** `public/index.php`, catch at **1166–1169** — two catch blocks, expected first:
```php
} catch (CsrfException $error) {
    http_response_code(403);
    layout('Request rejected', '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('shield', 20) . '</span><h2>Invalid form token</h2><p>Reload the page and submit the form again.</p><a class="btn btn-ghost" href="/dashboard">Return to dashboard</a></div>');
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    layout('Something went wrong', /* …existing markup unchanged… */);
}
```
Unexpected exceptions now **always** 500 regardless of any previously set status; only the typed CSRF failure produces 403. Every POST handler calls `verify_csrf()` before any SQL, so rejected requests cannot write.

**Tests:** invalid-token POST → **403** with the new page, and `SELECT COUNT(*)`/`SUM(amount)` snapshots of the target tables identical before/after; valid flows unchanged; (optional) scratch copy pointed at a stopped DB → genuine exception still 500.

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
Verified against the schema: both target columns are `BIGINT UNSIGNED` matching `assignments.project_id` and `gig_orders.id`; **every FK in the schema uses default RESTRICT** (no `ON DELETE/UPDATE` clauses exist), so deleting a referenced assignment/order is already blocked and stays blocked. The trigger `trg_payments_bu_decision_guard` references only memo/status/amount/reference/created_at/decided_by/decision_reason — **not** the target columns — so it survives the ALTER untouched.

Use **one ALTER statement** for all column/constraint/index changes: MySQL 8 DDL is atomic, so a failure leaves the table exactly as before — no partially applied state (the earlier multi-ALTER version had a window with the FK dropped). Implemented version: the assignment FK is **not** dropped at all — a nullability change (`MODIFY … NULL`) does not require touching it, and MySQL rejects dropping and re-adding a constraint under the same name inside one ALTER (error 1826, observed on the audit DB and rolled back atomically):
```sql
ALTER TABLE payments
  MODIFY assignment_project_id BIGINT UNSIGNED NULL,
  ADD COLUMN gig_order_id BIGINT UNSIGNED NULL AFTER assignment_project_id,
  ADD CONSTRAINT fk_payments_gig_order FOREIGN KEY (gig_order_id) REFERENCES gig_orders(id),
  ADD CONSTRAINT chk_payments_single_target CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL)),
  ADD KEY ix_payments_gig (gig_order_id, status, id);
```
The CHECK validates existing rows during the ALTER (all have a project target → passes). Then, separately (each atomic):
```sql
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
Then mirror the same column/constraint/index/view definitions into `db/src/01_tables.sql` (payments block) and `db/src/03_views.sql`, and run `scripts/build-sql.ps1` so `db/coursework.sql` (fresh installs) matches. In `01_tables.sql` the payments block moves **after** `gig_orders` because it now references it; fresh installs therefore already contain the 003 schema and must NOT have the migration applied on top (duplicate constraint names). Apply to live only after §5 passes: same command against `aifl-db-1` / `aifl`.

**Deployment-order guard (implemented):** both compose stacks mount the repository into the web container, so code edits reach the live app immediately while the live database stays pre-migration until approved. `src/bootstrap.php` therefore defines `gig_payments_enabled()` (one cached `information_schema` lookup per request) and every gig-only query, panel and route is gated on it; pre-migration the live app renders exactly as before, and the project-payment cap/replay fixes (which need no new columns) are active on both stacks. **Remove this helper and its branches after the live migration** — it is a deployment-order guard, not a permanent feature flag.

### 3.3 Rollback plan (dependency-correct order)
**Before migrating:** preserve the original procedure definition — commit the pre-change `db/src/05_procedures.sql` (or copy the current `sp_payment_revenue_report` body into `db/migrations/003_original_procedure.sql`). Rollback restores from that preserved copy, never from memory.

Precondition: **no gig-target rows exist** (`SELECT COUNT(*) FROM payments WHERE gig_order_id IS NOT NULL;` must be 0). On the audit DB you may delete your own test gig payments first; on live, if real gig payments exist, do NOT roll back.

Order matters: the view and the procedure both reference `gig_order_id`, so drop them **before** the column disappears; then one atomic reverse ALTER; then restore the original procedure:
```sql
-- 1. dependents first
DROP VIEW IF EXISTS v_gig_order_payment_summary;
DROP PROCEDURE IF EXISTS sp_payment_revenue_report;
-- 2. single atomic reverse ALTER (fk_payments_assignment survives from the forward migration)
ALTER TABLE payments
  DROP CHECK chk_payments_single_target,
  DROP FOREIGN KEY fk_payments_gig_order,
  DROP KEY ix_payments_gig,
  DROP COLUMN gig_order_id,
  MODIFY assignment_project_id BIGINT UNSIGNED NOT NULL;
-- 3. re-create the ORIGINAL procedure verbatim from the preserved copy
--    (source db/migrations/003_original_procedure.sql)
```
Also revert `db/src/01_tables.sql`, `03_views.sql`, `05_procedures.sql` and rebuild `coursework.sql`.

### 3.4 PHP — new route `POST /orders/{id}/payments`
Add next to the order action handler (~index.php:1011). Mirrors the assignment handler (761–784) with three gig-specific rules: client-owner only, order must be **COMPLETED** (submission never auto-confirms), and amount capped by the view's `available_to_submit`. Transaction + `FOR UPDATE` on the order row makes the cap check race-safe against concurrent submissions.

**Order of checks (corrected):** authorization → reference replay (303/409) → balance cap (422) → INSERT. Replay must precede the cap: after a full-balance payment `available_to_submit` is 0, so an identical legitimate retry would otherwise get 422 instead of 303. The replay SELECT reads **both** target columns, so a reference owned by the other target (or a different order) fails `(int) $replay['gig_order_id'] !== $orderId` → 409; a project-target row's NULL casts to 0 and can never equal a real order id. The 1062 catch resolves **concurrent** same-reference collisions across targets: `uq_payments_reference` lets exactly one INSERT win; the loser re-reads the winner and returns 303 (identical payload, same target) or 409 (anything else).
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
        $stmt = $db->prepare('SELECT assignment_project_id,gig_order_id,amount,memo FROM payments WHERE reference=?');
        $stmt->execute([$reference]);
        $replay = $stmt->fetch();
        if ($replay) {
            if ((int) $replay['gig_order_id'] !== $orderId || (float) $replay['amount'] !== $amount || (string) ($replay['memo'] ?? '') !== (string) ($memo ?? '')) {
                $db->rollBack(); http_response_code(409); exit('Payment reference payload conflict');
            }
            $db->commit(); redirect('/orders/' . $orderId);
        }
        $stmt = $db->prepare('SELECT available_to_submit FROM v_gig_order_payment_summary WHERE gig_order_id=?');
        $stmt->execute([$orderId]);
        if ($amount > (float) $stmt->fetchColumn()) { $db->rollBack(); http_response_code(422); exit('Amount exceeds the outstanding order balance'); }
        try {
            $db->prepare('INSERT INTO payments(gig_order_id,reference,amount,memo) VALUES(?,?,?,?)')
                ->execute([$orderId, $reference, number_format($amount, 2, '.', ''), $memo]);
        } catch (PDOException $e) {
            $db->rollBack();
            if ((int) $e->errorInfo[1] !== 1062) { throw $e; }
            $stmt = $db->prepare('SELECT gig_order_id,amount,memo FROM payments WHERE reference=?');
            $stmt->execute([$reference]);
            $winner = $stmt->fetch();
            if ((int) $winner['gig_order_id'] === $orderId && (float) $winner['amount'] === $amount && (string) ($winner['memo'] ?? '') === (string) ($memo ?? '')) {
                redirect('/orders/' . $orderId);
            }
            http_response_code(409); exit('Payment reference payload conflict');
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $e;
    }
    redirect('/orders/' . $orderId);
}
```
UI: on the order detail page (~996–1006), when the viewer is the client and status is COMPLETED, render a payment form (amount, reference UUID, memo) posting to the new route, plus a ledger panel from `v_gig_order_payment_summary` — copy the markup pattern from the assignment page.

**Consistent payment limits for projects (required correction, issue 2):** verified — the assignment handler (761–784) enforces only `amount > 0` and ownership. `chk_payments_amount` bounds a single row (≤ 999999999.99), the BEFORE UPDATE trigger guards decisions/immutable fields only, and no INSERT trigger limits totals; `available_to_submit` is used solely to *show* the form (index.php:648). Overpayment and submissions after PAID are possible today. Apply the identical structure there: `beginTransaction()` → `SELECT … FROM assignments WHERE project_id=? FOR UPDATE` → owner check → replay SELECT comparing `assignment_project_id` → cap via `v_assignment_payment_summary.available_to_submit` (422) → INSERT with the same 1062 catch. Counting SUBMITTED in the cap blocks concurrent double-submission overflow; REJECTED amounts free the balance again because the view sums only CONFIRMED+SUBMITTED. Both ledgers then share one rule: **0 < amount ≤ agreed − (confirmed + submitted)**.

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
- **Manager client/freelancer breakdowns** (1122–1123): **aggregate payments per user BEFORE joining** (issue 3). The outer query already LEFT JOINs `projects p` (many rows per client); joining un-aggregated payment rows there creates a project×payment cross product and `SUM(pay.amount)` multiplies by the project count. The original query avoided this only because payments joined through their own project row. Correct shape — one row per user from the derived table, and **no outer SUM**:
```sql
SELECT u.display_name, COUNT(DISTINCT p.id) projects, COALESCE(pay.confirmed_volume,0) AS confirmed_volume
FROM users u JOIN client_profiles cp ON cp.user_id=u.id
LEFT JOIN projects p ON p.client_id=u.id
LEFT JOIN (
  SELECT t.client_id, SUM(CASE WHEN t.status='CONFIRMED' THEN t.amount ELSE 0 END) AS confirmed_volume
  FROM (
    SELECT COALESCE(pj.client_id,o.client_id) AS client_id, pay.status, pay.amount
    FROM payments pay
    LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id
    LEFT JOIN projects pj ON pj.id=a.project_id
    LEFT JOIN gig_orders o ON o.id=pay.gig_order_id
  ) t GROUP BY t.client_id
) pay ON pay.client_id=u.id
GROUP BY u.id,u.display_name,pay.confirmed_volume
ORDER BY projects DESC,u.display_name
```
  (Inner joins are all 1:1 — assignments PK, projects PK, gig_orders PK — so `t` has exactly one row per payment; the GROUP BY collapses to one row per client.) Freelancer version: resolve `COALESCE(pr.freelancer_id,o.freelancer_id)` with `LEFT JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id`, group by freelancer_id, and keep the existing proposal/assignment counts with `COALESCE(pay.confirmed_volume,0)` instead of the outer SUM. Add `pay.confirmed_volume` to GROUP BY to satisfy ONLY_FULL_GROUP_BY.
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
$stmt->closeCursor();
```
**`closeCursor()` is mandatory (issue 5):** a CALL leaves the procedure's extra result sets pending on the connection; the manager page runs several more queries afterwards on the same PDO handle, which would fail with SQLSTATE HY000 / driver error 2014 ("cannot execute queries while other … active") until all result sets are released. `closeCursor()` discards the remaining sets. Verified: no `closeCursor`/`nextRowSet` exists anywhere in the current codebase, so this is new required code, not an existing pattern.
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
| R18 | full-balance replay **after confirmation** (gig and project): identical payload resubmitted | 303 both times; one row per reference |
| R19 | cross-target reference conflict: gig reference posted to `/assignments/{id}/payments` and vice versa | 409 |
| R20 | overflow on **both** routes: new reference, amount > available_to_submit | 422; payments count unchanged |
| R21 | aggregation accuracy: manager client/freelancer confirmed volume == independent per-user correlated-subquery SUM | exact match |
| R22 | genuine concurrency (below) | invariants hold |

**R22 — concurrent transaction tests (issue 7).** Sequential requests cannot prove race safety; fire pairs with background curl and `wait`:
```bash
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=150" "reference=$REFX" "memo=M" >"$J/c1" &
p=$!
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=150" "reference=$REFX" "memo=M" >"$J/c2"
wait $p
```
- (a) identical full-balance pair → both 303, `COUNT(*) WHERE reference=…` = 1.
- (b) same reference, different amounts → {303, 409} in either order.
- (c) two **different** references each for the full outstanding balance (project route) → {303, 422}; confirmed+submitted never exceeds agreed.
- (d) **resubmit vs accept**, 3 rounds on fresh projects: A submits+withdraws, B submits; fire `accept(B)` and `resubmit(A)` concurrently; invariant: project ASSIGNED ⇒ A's row WITHDRAWN (never SUBMITTED on a closed project).
- (e) two concurrent resubmits of the same WITHDRAWN row → exactly one 303 and one 200 "already exists"; single SUBMITTED row.
The CSRF token is session-stable, so parallel posts from one jar are valid. `scripts/regression-final.sh` implements R18–R22.

**Rejected-request immutability (issue 8):** snapshot `SELECT COUNT(*), COALESCE(SUM(amount),0) FROM payments` and `COUNT(*) FROM proposals` before each 403/409/422/invalid-CSRF probe and assert equality afterwards (harness does this around R2 and the payment probes).

Only after R1–R22 pass: apply migration + code to live, re-run R3–R14 smoke on live with **new** records, never resetting the volume.

## 6. Coursework evidence — final inventory (post-migration schema)

| Brief item | Source now | Action |
|---|---|---|
| ER/EER diagram | 01_tables.sql incl. payments dual FK | Draw (draw.io/Workbench); show exclusive arc Payment→{Assignment,GigOrder} |
| Assumptions | `docs/TECHNICAL-DOCUMENTATION.md` §4–5 | Expand into report §1 (simulated payments, single ledger, UTC) |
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
| GenAI declaration | brief appendix | Sign; declare assistance accurately: guidance-only phase, then direct implementation under the module leader's special permission (granted 2026-11-28) |

**Submission checklist (Critical):** public repo link in report · report §1–4 to DLE · 15-min faces-on recording on cloud drive + link · signed declaration · deadline 10/12/2026 16:00 SL.

## 7. Prioritized file list

1. `public/index.php` — §1 handler (562–583), §2 catch (1166–1169), §3.4 route + order UI, §3.5 queries (701–722, 1038, 1122–1123), §4 CALL (1121, 1128)
2. `db/migrations/003_gig_payments.sql` — new (§3.2 + §4 procedure)
3. `db/src/01_tables.sql`, `03_views.sql`, `05_procedures.sql` — mirror final schema; run `scripts/build-sql.ps1`
4. Report document — §6 documentation updates
5. Commits per fix; README audit-stack note; repo public + links (last, before submission)

## 8. Implementation record (2026-11-28, direct implementation under special permission)

All of §1–§4 is implemented in the working tree (uncommitted, pending review). Verified results:

- `bash scripts/regression-final.sh` on the audit stack: **73 passed, 0 failed** (R1–R22 including real parallel-curl concurrency). Log: `design/evidence/payments-v1/regression-R1-R22.log`. Race rounds observed both interleavings (withdrawn row stays WITHDRAWN when accept wins; becomes REJECTED when resubmit commits first) — never SUBMITTED after assignment.
- `scripts/visual-qa.ps1` (read-only, 54 checks): **PASS on live :8080 (pre-migration) and audit :8081 (post-migration)**. Logs in the same evidence directory. Its CSRF assertion now expects the corrected 403, and its landmarks/cache-version probe were updated to the approved UI copy and `marketing/site.css`.
- Migration 003 applied to `aifl_audit` only. Live `aifl` verified unchanged afterwards (12 payments / 5925.00, no `gig_order_id` column). Fresh-install path validated by loading rebuilt `db/coursework.sql` into a scratch schema (25 tables) which was then dropped.
- Harness fixes made during testing: ID extraction now uses deterministic DB lookups by title (the old `grep -o 'projects/[0-9]*'` also matched `/projects/new` and yielded empty ids); race rounds and the double-resubmit round now add the requirement+skill rows the publish gate demands; the race invariant requires `ASSIGNED` + a non-SUBMITTED withdrawn row so it cannot pass vacuously; R17 excludes all harness references.
- Screenshots (same evidence directory): audit order payment form + UNPAID ledger, PAID ledger, client/freelancer `/my/payments` gig panels, manager `/reports`, admin payment queue with gig row, and live pre-migration `/reports` + `/my/payments` proving the deployment-order guard keeps live intact.
- **Stop point honoured:** no live migration, no commits, no cleanup. Next steps after review: apply 003 to live, remove `gig_payments_enabled()` and its branches, re-run both harnesses, then commit per fix.

## 9. Live deployment record (2026-11-29, user-approved)

- Schema-discrepancy check before migration: `information_schema.TABLES` counts views — live backup = 22 BASE TABLE + 2 VIEW; fresh `db/coursework.sql` = 22 BASE TABLE + 3 VIEW (=25). Triggers (2), functions (2), procedures (4) match `db/src` exactly. No missing objects or migrations.
- Verified backup `backups/aifl-20261129-132241.sql` (111,090 bytes, 22 tables, 22 INSERT groups) restore-tested into a scratch schema on the audit container (12 payments / 5925.00 preserved) and dropped afterwards.
- Migration 003 applied to live `aifl` without reset. Preservation verified: 12 payments / $5,925.00 (11 CONFIRMED $5,295.00 + 1 SUBMITTED $630.00), 17 projects, 13 gig orders, 28 users. New `fk_payments_gig_order`, XOR CHECK, `ix_payments_gig`, `v_gig_order_payment_summary` (13 rows) and gig-aware `sp_payment_revenue_report` all verified. Evidence: `design/evidence/payments-v1/live-post-migration-schema.log`.
- `gig_payments_enabled()` and all its branches removed from `src/bootstrap.php` / `public/index.php` after both environments were confirmed migrated; `php -l` clean.
- Final re-runs after helper removal: regression on audit **73/73** (`regression-R1-R22-final.log`); visual-qa **54/54 on both stacks** (`visual-qa-live-final.log`, `visual-qa-audit-final.log`). Live negative probes: gig over-cap 422, gig bad-CSRF 403, project over-cap 422 — no live writes; payments recount unchanged. Fresh-install re-validated (22 tables + 3 views).
- Live four-account screenshots: `live-client-order-gig-ledger.png`, `live-client-my-payments-postmigration.png`, `live-manager-reports-postmigration.png`, `live-admin-payments-postmigration.png`.
- Development frozen. Remaining deliverables are coursework-only: report §1–4, presentation recording, GenAI declaration, public repo flip before 10/12/2026 16:00 SL.
- Clarification: the assignment (project) payment handler DOES enforce the outstanding cap (`v_assignment_payment_summary.available_to_submit`, 422 on excess — index.php ~819–825); the earlier "no cap" note described the pre-implementation state and is superseded by task 3.