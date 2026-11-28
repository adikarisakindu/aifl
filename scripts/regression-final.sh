#!/bin/bash
# Final regression suite R1-R15 (see design/IMPLEMENTATION-GUIDE.md §5).
# Runs ONLY against the isolated audit stack: localhost:8081 / aifl_audit.
# Run AFTER implementing guide §1-§4 and applying db/migrations/003_gig_payments.sql to the audit DB.
# Usage: bash scripts/regression-final.sh   (from repo root; requires docker + curl)
cd "$(dirname "$0")/.." || exit 1
B=http://localhost:8081
MYSQL='docker exec aifl-audit-db-audit-1 mysql -uroot -paudit-root-password aifl_audit -N -e'
J=$(mktemp -d)
pass=0; fail=0
ok() { if [ "$2" = "$3" ]; then pass=$((pass+1)); echo "PASS $1 ($2)"; else fail=$((fail+1)); echo "FAIL $1 expected=$3 got=$2"; fi; }
has() { if echo "$2" | grep -q "$3"; then pass=$((pass+1)); echo "PASS $1"; else fail=$((fail+1)); echo "FAIL $1 missing: $3"; fi; }

csrf() { curl -s -b "$1" -c "$1" "$B$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { local jar=$1 path=$2; shift 2; local args=() a; for a in "$@"; do args+=(--data-urlencode "$a"); done
  curl -s -b "$jar" -c "$jar" -o "$J/body" -w '%{http_code}' "${args[@]}" "$B$path"; }
login() { local jar="$J/$1.txt"; local t=$(csrf "$jar" /login)
  post "$jar" /login "csrf=$t" "email=$2" 'password=DemoPass123!' >/dev/null; }
login client demo.client@example.test
login freeA demo.freelancer@example.test
login freeB sachini.ranasinghe@example.test
login admin demo.admin@example.test
login manager demo.manager@example.test

echo "--- R1 proposal resubmission + atomicity ---"
C0=$($MYSQL "SELECT COUNT(*) FROM proposals;")
T=$(csrf "$J/client.txt" /projects/new)
R=$(post "$J/client.txt" /projects "csrf=$T" "title=Final regression project" "description=Regression suite project created on the isolated audit database only." "service_id=1" "budget_min=200" "budget_max=400" "target_date=2026-12-20")
P=$(curl -s -b "$J/client.txt" "$B/my/projects" | grep -o 'projects/[0-9]*' | head -1 | cut -d/ -f2)
T=$(csrf "$J/client.txt" /projects/$P); post "$J/client.txt" /projects/$P/requirements/add "csrf=$T" "requirement_text=Deliver a labelled evaluation report with reproducible steps." >/dev/null
T=$(csrf "$J/client.txt" /projects/$P); post "$J/client.txt" /projects/$P/skills/add "csrf=$T" "skill_id=1" >/dev/null
T=$(csrf "$J/client.txt" /projects/$P); ok "publish" "$(post "$J/client.txt" /projects/$P/publish "csrf=$T")" 303
NOTE="I will deliver a complete evaluation with benchmarks, error analysis and a reproducible notebook within one week."
T=$(csrf "$J/freeA.txt" /projects/$P); ok "A submit" "$(post "$J/freeA.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7")" 303
PA=$($MYSQL "SELECT id FROM proposals WHERE project_id=$P AND freelancer_id=(SELECT id FROM users WHERE email='demo.freelancer@example.test');")
T=$(csrf "$J/freeA.txt" /projects/$P); ok "A withdraw" "$(post "$J/freeA.txt" /projects/$P/proposals/$PA/withdraw "csrf=$T")" 303
T=$(csrf "$J/freeA.txt" /projects/$P); ok "A resubmit" "$(post "$J/freeA.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=320" "estimated_days=6")" 303
ok "resubmitted row SUBMITTED with new bid" "$($MYSQL "SELECT CONCAT(status,'/',bid_amount) FROM proposals WHERE id=$PA;")" "SUBMITTED/320.00"
T=$(csrf "$J/freeA.txt" /projects/$P); post "$J/freeA.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >/dev/null
has "duplicate active blocked" "$(cat "$J/body")" "already exists"
T=$(csrf "$J/freeA.txt" /projects/$P); post "$J/freeA.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=999" "estimated_days=7" >/dev/null
has "budget validation on resubmit" "$(cat "$J/body")" "Proposal not submitted"
T=$(csrf "$J/freeA.txt" /projects/$P); post "$J/freeA.txt" /projects/$P/proposals/$PA/withdraw "csrf=$T" >/dev/null
T=$(csrf "$J/freeB.txt" /projects/$P); ok "B submit" "$(post "$J/freeB.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=310" "estimated_days=7")" 303
PB=$($MYSQL "SELECT id FROM proposals WHERE project_id=$P AND status='SUBMITTED' ORDER BY id DESC LIMIT 1;")
T=$(csrf "$J/client.txt" /projects/$P); ok "client accepts B" "$(post "$J/client.txt" /projects/$P/proposals/$PB/accept "csrf=$T")" 303
T=$(csrf "$J/freeA.txt" /projects/$P); post "$J/freeA.txt" /projects/$P/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >/dev/null
has "race: resubmit after assignment blocked" "$(cat "$J/body")" "Proposal not submitted"
ok "A row still WITHDRAWN" "$($MYSQL "SELECT status FROM proposals WHERE id=$PA;")" "WITHDRAWN"
T=$(csrf "$J/freeA.txt" /projects/$P); ok "withdraw accepted proposal 409" "$(post "$J/freeA.txt" /projects/$P/proposals/$PB/withdraw "csrf=$T")" 409

echo "--- R2 CSRF no-write ---"
C1=$($MYSQL "SELECT COUNT(*) FROM projects;")
post "$J/client.txt" /projects "csrf=invalid-token" "title=X" "service_id=1" "budget_min=1" "budget_max=2" >/dev/null
ok "invalid CSRF status" "$(post "$J/client.txt" /projects "csrf=invalid-token" "title=X" "service_id=1" "budget_min=1" "budget_max=2")" 403
ok "no project written" "$($MYSQL "SELECT COUNT(*) FROM projects;")" "$C1"

echo "--- R3 project lifecycle (B) ---"
ok "start" "$(post "$J/freeB.txt" /assignments/$P/start "csrf=$(csrf "$J/freeB.txt" /assignments/$P)")" 303
ok "submit" "$(post "$J/freeB.txt" /assignments/$P/submit "csrf=$(csrf "$J/freeB.txt" /assignments/$P)" "note=Delivery one: evaluation report and benchmark tables attached for client review.")" 303
ok "revisions" "$(post "$J/client.txt" /assignments/$P/request-revisions "csrf=$(csrf "$J/client.txt" /assignments/$P)" "reason=Please add a confusion matrix and clarify the sampling method used.")" 303
ok "resubmit delivery" "$(post "$J/freeB.txt" /assignments/$P/submit "csrf=$(csrf "$J/freeB.txt" /assignments/$P)" "note=Delivery two: confusion matrix added and sampling method documented.")" 303
ok "complete" "$(post "$J/client.txt" /assignments/$P/complete "csrf=$(csrf "$J/client.txt" /assignments/$P)")" 303
ok "project COMPLETED" "$($MYSQL "SELECT status FROM projects WHERE id=$P;")" "COMPLETED"

echo "--- R4 gig lifecycle + R5-R8 gig payments ---"
T=$(csrf "$J/freeA.txt" /gigs/new)
R=$(post "$J/freeA.txt" /gigs "csrf=$T" "title=Final regression gig" "description=I will evaluate your AI model with a structured benchmark suite, error analysis and a written report your team can act on." "service_id=1" "starting_price=150" "delivery_days=5" "basic_description=Core evaluation report" "basic_price=150" "basic_days=5")
G=$(curl -s -b "$J/freeA.txt" "$B/my/gigs" | grep -o 'gigs/[0-9]*' | head -1 | cut -d/ -f2)
post "$J/freeA.txt" /gigs/$G/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G)" "status=PUBLISHED" >/dev/null
PKG=$(curl -s -b "$J/client.txt" $B/gigs/$G | grep -o 'name="package_id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
post "$J/client.txt" /gigs/$G/order "csrf=$(csrf "$J/client.txt" /gigs/$G)" "package_id=$PKG" "requirements=Please evaluate the supplied classifier and return a written report with metrics." >/dev/null
O=$($MYSQL "SELECT id FROM gig_orders ORDER BY id DESC LIMIT 1;")
REF1=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0002
ok "payment before completion 403" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=150" "reference=$REF1" "memo=Early")" 403
ok "order start" "$(post "$J/freeA.txt" /orders/$O/action "csrf=$(csrf "$J/freeA.txt" /orders/$O)" "action=start")" 303
ok "order deliver" "$(post "$J/freeA.txt" /orders/$O/action "csrf=$(csrf "$J/freeA.txt" /orders/$O)" "action=deliver" "delivery_note=Here is the evaluation report with all requested metrics and analysis.")" 303
ok "order revision" "$(post "$J/client.txt" /orders/$O/action "csrf=$(csrf "$J/client.txt" /orders/$O)" "action=revision" "revision_reason=Please include per-class precision and recall in the report table.")" 303
ok "order redeliver" "$(post "$J/freeA.txt" /orders/$O/action "csrf=$(csrf "$J/freeA.txt" /orders/$O)" "action=deliver" "delivery_note=Updated report now includes per-class precision and recall as requested.")" 303
ok "order complete" "$(post "$J/client.txt" /orders/$O/action "csrf=$(csrf "$J/client.txt" /orders/$O)" "action=complete")" 303
ok "no auto payment on completion" "$($MYSQL "SELECT COUNT(*) FROM payments WHERE gig_order_id=$O;")" 0
ok "gig payment submit" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=150" "reference=$REF1" "memo=Simulated gig payment")" 303
ok "replay idempotent" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=150" "reference=$REF1" "memo=Simulated gig payment")" 303
ok "replay conflict 409" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=999" "reference=$REF1" "memo=Simulated gig payment")" 409
ok "over-cap 422" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=1" "reference=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0003" "memo=Extra")" 422
ok "freelancer cannot pay 403" "$(post "$J/freeA.txt" /orders/$O/payments "csrf=$(csrf "$J/freeA.txt" /orders/$O)" "amount=150" "reference=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0004" "memo=X")" 403
ok "invalid CSRF gig payment 403" "$(post "$J/client.txt" /orders/$O/payments "csrf=bad" "amount=150" "reference=$REF1" "memo=X")" 403
GP=$($MYSQL "SELECT id FROM payments WHERE reference='$REF1';")
ok "admin confirm gig payment" "$(post "$J/admin.txt" /admin/payments/$GP/confirm "csrf=$(csrf "$J/admin.txt" /admin/payments)")" 303
ok "gig view PAID" "$($MYSQL "SELECT CONCAT(confirmed_total,'/',outstanding,'/',payment_status) FROM v_gig_order_payment_summary WHERE gig_order_id=$O;")" "150.00/0.00/PAID"

echo "--- R9 project payment + rejection rules ---"
REF2=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0005
ok "project payment submit" "$(post "$J/client.txt" /assignments/$P/payments "csrf=$(csrf "$J/client.txt" /assignments/$P)" "amount=310" "reference=$REF2" "memo=Simulated milestone")" 303
PP=$($MYSQL "SELECT id FROM payments WHERE reference='$REF2';")
ok "admin reject with reason" "$(post "$J/admin.txt" /admin/payments/$PP/reject "csrf=$(csrf "$J/admin.txt" /admin/payments)" "reason=Reference does not match the ledger entry.")" 303
$MYSQL "INSERT INTO payments(assignment_project_id,reference,amount) VALUES($P,'aaaaaaaa-bbbb-cccc-dddd-eeeeffff0009',10);" >/dev/null
PR=$($MYSQL "SELECT id FROM payments WHERE reference='aaaaaaaa-bbbb-cccc-dddd-eeeeffff0009';")
$MYSQL "UPDATE payments SET status='REJECTED', decided_by_user_id=3, decided_at=UTC_TIMESTAMP(6), decision_reason=NULL WHERE id=$PR;" 2>"$J/err" >/dev/null
has "trigger blocks reason-less rejection" "$(cat "$J/err")" "Rejection reason is required"
$MYSQL "DELETE FROM payments WHERE id=$PR;" >/dev/null
$MYSQL "UPDATE payments SET status='REJECTED', decision_reason=NULL WHERE id=$GP;" 2>"$J/err" >/dev/null
has "trigger blocks decided-payment mutation" "$(cat "$J/err")" "Payment decision or immutable field is invalid"

echo "--- R11 XOR / FK integrity probes ---"
$MYSQL "INSERT INTO payments(assignment_project_id,gig_order_id,reference,amount) VALUES($P,$O,'aaaaaaaa-bbbb-cccc-dddd-eeeeffff0006',1);" 2>"$J/err" >/dev/null
has "XOR both targets blocked" "$(cat "$J/err")" "chk_payments_single_target"
$MYSQL "INSERT INTO payments(reference,amount) VALUES('aaaaaaaa-bbbb-cccc-dddd-eeeeffff0007',1);" 2>"$J/err" >/dev/null
has "XOR no target blocked" "$(cat "$J/err")" "chk_payments_single_target"
$MYSQL "INSERT INTO payments(gig_order_id,reference,amount) VALUES(999999,'aaaaaaaa-bbbb-cccc-dddd-eeeeffff0008',1);" 2>"$J/err" >/dev/null
has "gig FK enforced" "$(cat "$J/err")" "foreign key constraint"

echo "--- R12 reviews ---"
ok "client review" "$(post "$J/client.txt" /assignments/$P/reviews "csrf=$(csrf "$J/client.txt" /assignments/$P)" "rating=5" "comment=Excellent delivery and clear communication.")" 303
ok "freelancer review" "$(post "$J/freeB.txt" /assignments/$P/reviews "csrf=$(csrf "$J/freeB.txt" /assignments/$P)" "rating=5" "comment=Clear brief and prompt feedback.")" 303
ok "duplicate review 409" "$(post "$J/client.txt" /assignments/$P/reviews "csrf=$(csrf "$J/client.txt" /assignments/$P)" "rating=4" "comment=Second attempt.")" 409

echo "--- R13/R14 reports and ledgers ---"
$MYSQL "CALL sp_payment_revenue_report('2000-01-01 00:00:00','2027-01-01 00:00:00',NULL);" >"$J/call"
$MYSQL "SELECT DATE_FORMAT(decided_at,'%Y-%m'),COUNT(*),CAST(SUM(amount) AS DECIMAL(11,2)),CAST(SUM(fn_platform_fee(amount)) AS DECIMAL(11,2)) FROM payments WHERE status='CONFIRMED' AND decided_at IS NOT NULL GROUP BY 1 ORDER BY 1;" >"$J/direct"
if diff -q "$J/call" "$J/direct" >/dev/null; then pass=$((pass+1)); echo "PASS procedure == direct query"; else fail=$((fail+1)); echo "FAIL procedure mismatch"; diff "$J/call" "$J/direct" | head -6; fi
has "manager page shows gig-inclusive volume" "$(curl -s -b "$J/manager.txt" $B/reports)" "Estimated fee"
has "client ledger has gig panel" "$(curl -s -b "$J/client.txt" $B/my/payments)" "Gig order ledger"
has "freelancer ledger has gig panel" "$(curl -s -b "$J/freeA.txt" $B/my/payments)" "Gig order ledger"
has "admin queue lists gig payment" "$(curl -s -b "$J/admin.txt" $B/admin/payments)" "Final regression gig"

echo "--- R15 role isolation ---"
ok "freelancer create project 403" "$(post "$J/freeA.txt" /projects "csrf=$(csrf "$J/freeA.txt" /projects/new)" "title=X" "service_id=1" "budget_min=1" "budget_max=2")" 403
ok "manager admin confirm 404" "$(post "$J/manager.txt" /admin/payments/$GP/confirm "csrf=$(csrf "$J/manager.txt" /reports)")" 404
ok "guest dashboard redirect" "$(curl -s -o /dev/null -w '%{http_code}' $B/dashboard)" 303

echo "--- R17 seeded project payments preserved ---"
$MYSQL "SELECT COUNT(*),COALESCE(SUM(amount),0) FROM payments WHERE assignment_project_id IS NOT NULL AND reference NOT LIKE 'aaaaaaaa-bbbb-cccc-dddd-eeeeffff000%';" | sed 's/^/seeded project payments (count,sum): /'

echo "RESULT: $pass passed, $fail failed"
rm -rf "$J"
[ "$fail" -eq 0 ]