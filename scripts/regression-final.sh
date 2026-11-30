#!/bin/bash
# Final regression suite R1-R26 (see design/IMPLEMENTATION-GUIDE.md §5).
# Runs ONLY against the isolated audit stack: localhost:8081 / aifl_audit.
# Run on a pristine audit DB (db/coursework.sql + db/demo_data.sql); fresh installs already include migrations 003 and 004.
# Usage: bash scripts/regression-final.sh   (from repo root; requires docker + curl)
cd "$(dirname "$0")/.." || exit 1
B=http://localhost:8081
MYSQL='docker exec aifl-audit-db-audit-1 mysql -uroot -paudit-root-password aifl_audit -N -e'
J=${REGRESSION_TMP:-$(mktemp -d)}
mkdir -p "$J"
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
P=$($MYSQL "SELECT id FROM projects WHERE title='Final regression project' ORDER BY id DESC LIMIT 1;")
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
S0=$($MYSQL "SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(amount),0)) FROM payments;")
post "$J/client.txt" /projects "csrf=invalid-token" "title=X" "service_id=1" "budget_min=1" "budget_max=2" >/dev/null
ok "invalid CSRF status" "$(post "$J/client.txt" /projects "csrf=invalid-token" "title=X" "service_id=1" "budget_min=1" "budget_max=2")" 403
ok "no project written" "$($MYSQL "SELECT COUNT(*) FROM projects;")" "$C1"
ok "payments unchanged after rejected" "$($MYSQL "SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(amount),0)) FROM payments;")" "$S0"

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
G=$($MYSQL "SELECT id FROM gigs WHERE title='Final regression gig' ORDER BY id DESC LIMIT 1;")
post "$J/freeA.txt" /gigs/$G/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G)" "status=PUBLISHED" >/dev/null
PKG=$(curl -s -b "$J/client.txt" $B/gigs/$G | grep -o 'name="package_id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
post "$J/client.txt" /gigs/$G/order "csrf=$(csrf "$J/client.txt" /gigs/$G)" "package_id=$PKG" "requirements=Please evaluate the supplied classifier and return a written report with metrics." >/dev/null
O=$($MYSQL "SELECT id FROM gig_orders WHERE gig_id=$G ORDER BY id DESC LIMIT 1;")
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
ok "R18 full-balance replay after confirm" "$(post "$J/client.txt" /orders/$O/payments "csrf=$(csrf "$J/client.txt" /orders/$O)" "amount=150" "reference=$REF1" "memo=Simulated gig payment")" 303
ok "R19 cross-target reference conflict" "$(post "$J/client.txt" /assignments/$P/payments "csrf=$(csrf "$J/client.txt" /assignments/$P)" "amount=150" "reference=$REF1" "memo=Simulated gig payment")" 409
S1=$($MYSQL "SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(amount),0)) FROM payments;")
ok "R20 project overflow 422" "$(post "$J/client.txt" /assignments/$P/payments "csrf=$(csrf "$J/client.txt" /assignments/$P)" "amount=9999" "reference=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0010" "memo=Over")" 422
ok "R20 payments unchanged after overflow" "$($MYSQL "SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(amount),0)) FROM payments;")" "$S1"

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
CN=$($MYSQL "SELECT display_name FROM users WHERE email='demo.client@example.test';")
FN=$($MYSQL "SELECT display_name FROM users WHERE email='demo.freelancer@example.test';")
CV=$($MYSQL "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='CONFIRMED' AND (assignment_project_id IN (SELECT id FROM projects WHERE client_id=(SELECT id FROM users WHERE email='demo.client@example.test')) OR gig_order_id IN (SELECT id FROM gig_orders WHERE client_id=(SELECT id FROM users WHERE email='demo.client@example.test')));")
FV=$($MYSQL "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='CONFIRMED' AND (assignment_project_id IN (SELECT a.project_id FROM assignments a JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id WHERE pr.freelancer_id=(SELECT id FROM users WHERE email='demo.freelancer@example.test')) OR gig_order_id IN (SELECT id FROM gig_orders WHERE freelancer_id=(SELECT id FROM users WHERE email='demo.freelancer@example.test')));")
RP=$(curl -s -b "$J/manager.txt" $B/reports)
has "R21 client breakdown volume exact" "$RP" "<td>$CN</td><td>[0-9]*</td><td>\$$CV</td>"
has "R21 freelancer breakdown volume exact" "$RP" "<td>$FN</td><td>[0-9]*</td><td>[0-9]*</td><td>\$$FV</td>"

echo "--- R15 role isolation ---"
ok "freelancer create project 403" "$(post "$J/freeA.txt" /projects "csrf=$(csrf "$J/freeA.txt" /projects/new)" "title=X" "service_id=1" "budget_min=1" "budget_max=2")" 403
ok "manager admin confirm 404" "$(post "$J/manager.txt" /admin/payments/$GP/confirm "csrf=$(csrf "$J/manager.txt" /reports)")" 404
ok "guest dashboard redirect" "$(curl -s -o /dev/null -w '%{http_code}' $B/dashboard)" 303

echo "--- R22 genuine concurrency ---"
T=$(csrf "$J/client.txt" /orders/$O)
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=150" "reference=$REF1" "memo=Simulated gig payment" >"$J/c1" &
p=$!
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=150" "reference=$REF1" "memo=Simulated gig payment" >"$J/c2"
wait $p
ok "concurrent identical replay both 303" "$(cat "$J/c1")/$(cat "$J/c2")" "303/303"
ok "single row per reference" "$($MYSQL "SELECT COUNT(*) FROM payments WHERE reference='$REF1';")" 1
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=150" "reference=$REF1" "memo=Simulated gig payment" >"$J/c1" &
p=$!
post "$J/client.txt" /orders/$O/payments "csrf=$T" "amount=999" "reference=$REF1" "memo=Simulated gig payment" >"$J/c2"
wait $p
ok "concurrent same-ref conflict pair" "$(printf '%s\n%s\n' "$(cat "$J/c1")" "$(cat "$J/c2")" | sort | tr '\n' ',')" "303,409,"
T=$(csrf "$J/client.txt" /assignments/$P)
post "$J/client.txt" /assignments/$P/payments "csrf=$T" "amount=310" "reference=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0011" "memo=Race A" >"$J/c1" &
p=$!
post "$J/client.txt" /assignments/$P/payments "csrf=$T" "amount=310" "reference=aaaaaaaa-bbbb-cccc-dddd-eeeeffff0012" "memo=Race B" >"$J/c2"
wait $p
ok "concurrent full-balance pair capped" "$(printf '%s\n%s\n' "$(cat "$J/c1")" "$(cat "$J/c2")" | sort | tr '\n' ',')" "303,422,"
for r in 1 2 3; do
  T=$(csrf "$J/client.txt" /projects/new)
  post "$J/client.txt" /projects "csrf=$T" "title=Race round $r" "description=Concurrency round project on the isolated audit database only." "service_id=1" "budget_min=200" "budget_max=400" "target_date=2026-12-20" >/dev/null
  PR=$($MYSQL "SELECT id FROM projects WHERE title='Race round $r' ORDER BY id DESC LIMIT 1;")
  T=$(csrf "$J/client.txt" /projects/$PR); post "$J/client.txt" /projects/$PR/requirements/add "csrf=$T" "requirement_text=Deliver a labelled evaluation report with reproducible steps." >/dev/null
  T=$(csrf "$J/client.txt" /projects/$PR); post "$J/client.txt" /projects/$PR/skills/add "csrf=$T" "skill_id=1" >/dev/null
  T=$(csrf "$J/client.txt" /projects/$PR); ok "race round $r publish" "$(post "$J/client.txt" /projects/$PR/publish "csrf=$T")" 303
  T=$(csrf "$J/freeA.txt" /projects/$PR); post "$J/freeA.txt" /projects/$PR/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >/dev/null
  PA2=$($MYSQL "SELECT id FROM proposals WHERE project_id=$PR AND freelancer_id=(SELECT id FROM users WHERE email='demo.freelancer@example.test');")
  T=$(csrf "$J/freeA.txt" /projects/$PR); post "$J/freeA.txt" /projects/$PR/proposals/$PA2/withdraw "csrf=$T" >/dev/null
  T=$(csrf "$J/freeB.txt" /projects/$PR); post "$J/freeB.txt" /projects/$PR/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=310" "estimated_days=7" >/dev/null
  PB2=$($MYSQL "SELECT id FROM proposals WHERE project_id=$PR AND status='SUBMITTED' ORDER BY id DESC LIMIT 1;")
  Tc=$(csrf "$J/client.txt" /projects/$PR); Tf=$(csrf "$J/freeA.txt" /projects/$PR)
  post "$J/client.txt" /projects/$PR/proposals/$PB2/accept "csrf=$Tc" >"$J/c1" &
  p=$!
  post "$J/freeA.txt" /projects/$PR/proposals "csrf=$Tf" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >"$J/c2"
  wait $p
  ST=$($MYSQL "SELECT status FROM projects WHERE id=$PR;")
  SA=$($MYSQL "SELECT status FROM proposals WHERE id=$PA2;")
  if [ "$ST" = "ASSIGNED" ] && [ -n "$SA" ] && [ "$SA" != "SUBMITTED" ]; then pass=$((pass+1)); echo "PASS race round $r invariant (project=$ST proposalA=$SA)"; else fail=$((fail+1)); echo "FAIL race round $r (project=$ST proposalA=$SA)"; fi
done
T=$(csrf "$J/client.txt" /projects/new)
post "$J/client.txt" /projects "csrf=$T" "title=Double resubmit race" "description=Double resubmit concurrency project on the isolated audit database only." "service_id=1" "budget_min=200" "budget_max=400" "target_date=2026-12-20" >/dev/null
PR2=$($MYSQL "SELECT id FROM projects WHERE title='Double resubmit race' ORDER BY id DESC LIMIT 1;")
T=$(csrf "$J/client.txt" /projects/$PR2); post "$J/client.txt" /projects/$PR2/requirements/add "csrf=$T" "requirement_text=Deliver a labelled evaluation report with reproducible steps." >/dev/null
T=$(csrf "$J/client.txt" /projects/$PR2); post "$J/client.txt" /projects/$PR2/skills/add "csrf=$T" "skill_id=1" >/dev/null
T=$(csrf "$J/client.txt" /projects/$PR2); ok "double resubmit publish" "$(post "$J/client.txt" /projects/$PR2/publish "csrf=$T")" 303
T=$(csrf "$J/freeA.txt" /projects/$PR2); post "$J/freeA.txt" /projects/$PR2/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >/dev/null
PA3=$($MYSQL "SELECT id FROM proposals WHERE project_id=$PR2 AND freelancer_id=(SELECT id FROM users WHERE email='demo.freelancer@example.test');")
T=$(csrf "$J/freeA.txt" /projects/$PR2); post "$J/freeA.txt" /projects/$PR2/proposals/$PA3/withdraw "csrf=$T" >/dev/null
Tf=$(csrf "$J/freeA.txt" /projects/$PR2)
post "$J/freeA.txt" /projects/$PR2/proposals "csrf=$Tf" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >"$J/c1" &
p=$!
post "$J/freeA.txt" /projects/$PR2/proposals "csrf=$Tf" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >"$J/c2"
wait $p
ok "double resubmit codes" "$(printf '%s\n%s\n' "$(cat "$J/c1")" "$(cat "$J/c2")" | sort | tr '\n' ',')" "200,303,"
ok "single submitted row after double resubmit" "$($MYSQL "SELECT COUNT(*) FROM proposals WHERE project_id=$PR2 AND status='SUBMITTED';")" 1

echo "--- R23 gig edit / ownership / archive / delete ---"
T=$(csrf "$J/freeA.txt" /gigs/new)
post "$J/freeA.txt" /gigs "csrf=$T" "title=Mgmt regression gig" "description=I will evaluate your AI model with a structured benchmark suite, error analysis and a written report your team can act on." "service_id=1" "starting_price=150" "delivery_days=5" "basic_description=Core evaluation report" "basic_price=150" "basic_days=5" >/dev/null
G2=$($MYSQL "SELECT id FROM gigs WHERE title='Mgmt regression gig' ORDER BY id DESC LIMIT 1;")
PKG2=$($MYSQL "SELECT id FROM gig_packages WHERE gig_id=$G2 LIMIT 1;")
ok "owner edit page 200" "$(curl -s -b "$J/freeA.txt" -o /dev/null -w '%{http_code}' $B/gigs/$G2/edit)" 200
ok "non-owner edit page 403" "$(curl -s -b "$J/freeB.txt" -o /dev/null -w '%{http_code}' $B/gigs/$G2/edit)" 403
ok "non-owner edit POST 403" "$(post "$J/freeB.txt" /gigs/$G2/edit "csrf=$(csrf "$J/freeB.txt" /my/gigs)" "title=Hijacked" "description=This description is long enough to pass the fifty character minimum for gig descriptions." "service_id=1" "starting_price=150" "delivery_days=5" "pkg[$PKG2][name]=Basic" "pkg[$PKG2][description]=Core evaluation report" "pkg[$PKG2][price]=150" "pkg[$PKG2][delivery_days]=5" "pkg[$PKG2][revisions]=1")" 403
T=$(csrf "$J/freeA.txt" /gigs/$G2/edit)
ok "owner edit save" "$(post "$J/freeA.txt" /gigs/$G2/edit "csrf=$T" "title=Mgmt regression gig v2" "description=I will evaluate your AI model with a structured benchmark suite, error analysis and a written report your team can act on." "service_id=2" "starting_price=180" "delivery_days=6" "pkg[$PKG2][name]=Basic Plus" "pkg[$PKG2][description]=Updated evaluation report with benchmarks" "pkg[$PKG2][price]=180" "pkg[$PKG2][delivery_days]=6" "pkg[$PKG2][revisions]=3")" 303
ok "gig fields updated" "$($MYSQL "SELECT CONCAT(title,'/',service_id,'/',starting_price,'/',delivery_days) FROM gigs WHERE id=$G2;")" "Mgmt regression gig v2/2/180.00/6"
ok "package updated" "$($MYSQL "SELECT CONCAT(name,'/',price,'/',delivery_days,'/',revisions) FROM gig_packages WHERE id=$PKG2;")" "Basic Plus/180.00/6/3"
T=$(csrf "$J/freeA.txt" /gigs/$G2/edit)
ok "short description edit 422" "$(post "$J/freeA.txt" /gigs/$G2/edit "csrf=$T" "title=Mgmt regression gig v2" "description=Too short" "service_id=2" "starting_price=180" "delivery_days=6" "pkg[$PKG2][name]=Basic Plus" "pkg[$PKG2][description]=Updated evaluation report with benchmarks" "pkg[$PKG2][price]=180" "pkg[$PKG2][delivery_days]=6" "pkg[$PKG2][revisions]=3")" 422
post "$J/freeA.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G2)" "status=PUBLISHED" >/dev/null
post "$J/client.txt" /gigs/$G2/order "csrf=$(csrf "$J/client.txt" /gigs/$G2)" "package_id=$PKG2" "requirements=Please evaluate the supplied classifier and return a written report with metrics." >/dev/null
O2=$($MYSQL "SELECT id FROM gig_orders WHERE gig_id=$G2 ORDER BY id DESC LIMIT 1;")
T=$(csrf "$J/freeA.txt" /gigs/$G2/edit)
post "$J/freeA.txt" /gigs/$G2/edit "csrf=$T" "title=Mgmt regression gig v3" "description=I will evaluate your AI model with a structured benchmark suite, error analysis and a written report your team can act on." "service_id=2" "starting_price=250" "delivery_days=9" "pkg[$PKG2][name]=Basic Plus" "pkg[$PKG2][description]=Updated evaluation report with benchmarks" "pkg[$PKG2][price]=250" "pkg[$PKG2][delivery_days]=9" "pkg[$PKG2][revisions]=3" >/dev/null
ok "existing order keeps agreed terms" "$($MYSQL "SELECT CONCAT(agreed_price,'/',delivery_days) FROM gig_orders WHERE id=$O2;")" "180.00/6"
ok "non-owner status change 403" "$(post "$J/freeB.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeB.txt" /my/gigs)" "status=PAUSED")" 403
ok "unpublish (PUBLISHED->PAUSED)" "$(post "$J/freeA.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G2)" "status=PAUSED")" 303
ok "republish (PAUSED->PUBLISHED)" "$(post "$J/freeA.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G2)" "status=PUBLISHED")" 303
ok "archive with orders allowed" "$(post "$J/freeA.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeA.txt" /gigs/$G2)" "status=ARCHIVED")" 303
ok "archived cannot republish" "$(post "$J/freeA.txt" /gigs/$G2/status "csrf=$(csrf "$J/freeA.txt" /my/gigs)" "status=PUBLISHED")" 422
ok "archived cannot edit" "$(post "$J/freeA.txt" /gigs/$G2/edit "csrf=$(csrf "$J/freeA.txt" /my/gigs)" "title=X" "description=This description is long enough to pass the fifty character minimum for gig descriptions." "service_id=2" "starting_price=250" "delivery_days=9" "pkg[$PKG2][name]=Basic Plus" "pkg[$PKG2][description]=Updated evaluation report with benchmarks" "pkg[$PKG2][price]=250" "pkg[$PKG2][delivery_days]=9" "pkg[$PKG2][revisions]=3")" 422
ok "delete gig with orders 422" "$(post "$J/freeA.txt" /gigs/$G2/delete "csrf=$(csrf "$J/freeA.txt" /my/gigs)")" 422
ok "order survives archive" "$($MYSQL "SELECT COUNT(*) FROM gig_orders WHERE id=$O2;")" 1
T=$(csrf "$J/freeA.txt" /gigs/new)
post "$J/freeA.txt" /gigs "csrf=$T" "title=Mgmt delete gig" "description=I will evaluate your AI model with a structured benchmark suite, error analysis and a written report your team can act on." "service_id=1" "starting_price=100" "delivery_days=5" "basic_description=Core evaluation report" "basic_price=100" "basic_days=5" >/dev/null
G3=$($MYSQL "SELECT id FROM gigs WHERE title='Mgmt delete gig' ORDER BY id DESC LIMIT 1;")
ok "non-owner delete 403" "$(post "$J/freeB.txt" /gigs/$G3/delete "csrf=$(csrf "$J/freeB.txt" /my/gigs)")" 403
ok "eligible draft delete" "$(post "$J/freeA.txt" /gigs/$G3/delete "csrf=$(csrf "$J/freeA.txt" /my/gigs)")" 303
ok "draft gig removed" "$($MYSQL "SELECT COUNT(*) FROM gigs WHERE id=$G3;")" 0
ok "draft packages removed" "$($MYSQL "SELECT COUNT(*) FROM gig_packages WHERE gig_id=$G3;")" 0

echo "--- R24 project edit / cancel / delete ---"
T=$(csrf "$J/client.txt" /projects/new)
post "$J/client.txt" /projects "csrf=$T" "title=Mgmt project edit" "description=Management regression project created on the isolated audit database only." "service_id=1" "budget_min=200" "budget_max=400" "target_date=2026-12-20" >/dev/null
PE=$($MYSQL "SELECT id FROM projects WHERE title='Mgmt project edit' ORDER BY id DESC LIMIT 1;")
T=$(csrf "$J/client.txt" /projects/$PE/edit)
ok "draft edit save" "$(post "$J/client.txt" /projects/$PE/edit "csrf=$T" "title=Mgmt project edit v2" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=250" "budget_max=450" "target_date=2026-12-25")" 303
ok "draft fields updated" "$($MYSQL "SELECT CONCAT(title,'/',service_id,'/',budget_min,'/',budget_max,'/',target_date) FROM projects WHERE id=$PE;")" "Mgmt project edit v2/2/250.00/450.00/2026-12-25"
ok "freelancer edit blocked" "$(curl -s -b "$J/freeB.txt" -o /dev/null -w '%{http_code}' $B/projects/$PE/edit)" 404
T=$(csrf "$J/client.txt" /projects/$PE/edit)
ok "invalid budget edit 422" "$(post "$J/client.txt" /projects/$PE/edit "csrf=$T" "title=Mgmt project edit v2" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=500" "budget_max=450" "target_date=2026-12-25")" 422
T=$(csrf "$J/client.txt" /projects/$PE); post "$J/client.txt" /projects/$PE/requirements/add "csrf=$T" "requirement_text=Deliver a labelled evaluation report with reproducible steps." >/dev/null
T=$(csrf "$J/client.txt" /projects/$PE); post "$J/client.txt" /projects/$PE/skills/add "csrf=$T" "skill_id=1" >/dev/null
T=$(csrf "$J/client.txt" /projects/$PE); post "$J/client.txt" /projects/$PE/publish "csrf=$T" >/dev/null
T=$(csrf "$J/client.txt" /projects/$PE/edit)
ok "OPEN without proposals editable" "$(post "$J/client.txt" /projects/$PE/edit "csrf=$T" "title=Mgmt project edit v3" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=250" "budget_max=450" "target_date=2026-12-25")" 303
T=$(csrf "$J/freeA.txt" /projects/$PE); post "$J/freeA.txt" /projects/$PE/proposals "csrf=$T" "cover_note=$NOTE" "bid_amount=300" "estimated_days=7" >/dev/null
T=$(csrf "$J/client.txt" /projects/$PE/edit)
ok "OPEN with active proposals locked" "$(post "$J/client.txt" /projects/$PE/edit "csrf=$T" "title=Silent change" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=250" "budget_max=450" "target_date=2026-12-25")" 422
T=$(csrf "$J/client.txt" /projects/$PE)
ok "requirements locked with proposals" "$(post "$J/client.txt" /projects/$PE/requirements/add "csrf=$T" "requirement_text=Sneaky extra requirement.")" 422
PC0=$($MYSQL "SELECT COUNT(*) FROM proposals WHERE project_id=$PE;")
ok "cancel OPEN with proposals" "$(post "$J/client.txt" /projects/$PE/cancel "csrf=$(csrf "$J/client.txt" /projects/$PE)")" 303
ok "project CANCELLED" "$($MYSQL "SELECT status FROM projects WHERE id=$PE;")" "CANCELLED"
ok "cancel history recorded" "$($MYSQL "SELECT COUNT(*) FROM project_status_history WHERE project_id=$PE AND to_status='CANCELLED';")" 1
ok "proposals preserved on cancel" "$($MYSQL "SELECT COUNT(*) FROM proposals WHERE project_id=$PE;")" "$PC0"
ok "cancelled edit blocked" "$(post "$J/client.txt" /projects/$PE/edit "csrf=$(csrf "$J/client.txt" /my/projects)" "title=X" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=250" "budget_max=450")" 422
ok "assigned/completed project cancel blocked" "$(post "$J/client.txt" /projects/$P/cancel "csrf=$(csrf "$J/client.txt" /my/projects)")" 422
ok "completed project edit blocked" "$(post "$J/client.txt" /projects/$P/edit "csrf=$(csrf "$J/client.txt" /my/projects)" "title=X" "description=Updated management regression description on the isolated audit database only." "service_id=2" "budget_min=250" "budget_max=450")" 422
ok "completed project delete blocked" "$(post "$J/client.txt" /projects/$P/delete "csrf=$(csrf "$J/client.txt" /my/projects)")" 422
T=$(csrf "$J/client.txt" /projects/new)
post "$J/client.txt" /projects "csrf=$T" "title=Mgmt project delete" "description=Deletable draft regression project on the isolated audit database only." "service_id=1" "budget_min=100" "budget_max=200" >/dev/null
PD=$($MYSQL "SELECT id FROM projects WHERE title='Mgmt project delete' ORDER BY id DESC LIMIT 1;")
T=$(csrf "$J/client.txt" /projects/$PD); post "$J/client.txt" /projects/$PD/requirements/add "csrf=$T" "requirement_text=Deliver a labelled evaluation report with reproducible steps." >/dev/null
T=$(csrf "$J/client.txt" /projects/$PD); post "$J/client.txt" /projects/$PD/skills/add "csrf=$T" "skill_id=1" >/dev/null
ok "draft delete" "$(post "$J/client.txt" /projects/$PD/delete "csrf=$(csrf "$J/client.txt" /projects/$PD)")" 303
ok "draft removed with children" "$($MYSQL "SELECT (SELECT COUNT(*) FROM projects WHERE id=$PD)+(SELECT COUNT(*) FROM project_requirements WHERE project_id=$PD)+(SELECT COUNT(*) FROM project_skills WHERE project_id=$PD)+(SELECT COUNT(*) FROM project_status_history WHERE project_id=$PD);")" 0
ok "OPEN delete blocked" "$(post "$J/client.txt" /projects/$PE/delete "csrf=$(csrf "$J/client.txt" /my/projects)")" 422
ok "non-owner delete blocked" "$(post "$J/freeB.txt" /projects/$PE/delete "csrf=$(csrf "$J/freeB.txt" /projects)")" 404

echo "--- R25 messaging ---"
CID=$($MYSQL "SELECT id FROM users WHERE email='demo.client@example.test';")
FID=$($MYSQL "SELECT id FROM users WHERE email='demo.freelancer@example.test';")
FBID=$($MYSQL "SELECT id FROM users WHERE email='sachini.ranasinghe@example.test';")
ok "start conversation" "$(post "$J/freeA.txt" /messages/start "csrf=$(csrf "$J/freeA.txt" /messages)" "user_id=$CID")" 303
CV=$($MYSQL "SELECT id FROM conversations WHERE client_id=$CID AND freelancer_id=$FID;")
ok "conversation exists" "$($MYSQL "SELECT COUNT(*) FROM conversations WHERE id=$CV;")" 1
post "$J/freeA.txt" /messages/start "csrf=$(csrf "$J/freeA.txt" /messages)" "user_id=$CID" >/dev/null
ok "no duplicate conversation" "$($MYSQL "SELECT COUNT(*) FROM conversations WHERE client_id=$CID AND freelancer_id=$FID;")" 1
ok "same-role start blocked" "$(post "$J/freeA.txt" /messages/start "csrf=$(csrf "$J/freeA.txt" /messages)" "user_id=$FBID")" 422
ok "client sends message" "$(post "$J/client.txt" /messages/$CV "csrf=$(csrf "$J/client.txt" /messages/$CV)" "body=Hello, can you share your evaluation approach?")" 303
has "freelancer inbox unread" "$(curl -s -b "$J/freeA.txt" $B/messages)" '1 new'
curl -s -b "$J/freeA.txt" $B/messages/$CV >/dev/null
ok "reading marks read" "$($MYSQL "SELECT COUNT(*) FROM messages WHERE conversation_id=$CV AND sender_id=$CID AND read_at IS NULL;")" 0
has "sender sees Read receipt" "$(curl -s -b "$J/client.txt" $B/messages/$CV)" 'Read'
ok "freelancer replies" "$(post "$J/freeA.txt" /messages/$CV "csrf=$(csrf "$J/freeA.txt" /messages/$CV)" "body=Yes - I benchmark against your labelled set and report per-class metrics.")" 303
ok "outsider read blocked" "$(curl -s -b "$J/freeB.txt" -o /dev/null -w '%{http_code}' $B/messages/$CV)" 404
ok "outsider send blocked" "$(post "$J/freeB.txt" /messages/$CV "csrf=$(csrf "$J/freeB.txt" /my/gigs)" "body=Intruder message")" 403
MC0=$($MYSQL "SELECT COUNT(*) FROM messages;")
ok "invalid CSRF message 403" "$(post "$J/client.txt" /messages/$CV "csrf=invalid-token" "body=Should not be stored")" 403
ok "no message written on CSRF fail" "$($MYSQL "SELECT COUNT(*) FROM messages;")" "$MC0"
ok "empty message 422" "$(post "$J/client.txt" /messages/$CV "csrf=$(csrf "$J/client.txt" /messages/$CV)" "body=   ")" 422
LONG=$(printf 'x%.0s' $(seq 1 2001))
ok "overlong message 422" "$(post "$J/client.txt" /messages/$CV "csrf=$(csrf "$J/client.txt" /messages/$CV)" "body=$LONG")" 422
printf 'invalid\x97utf8' > "$J/badutf"
BADF="$J/badutf"; command -v cygpath >/dev/null 2>&1 && BADF=$(cygpath -w "$J/badutf")
ok "invalid UTF-8 message 422 (no 500)" "$(curl -s -b "$J/client.txt" -c "$J/client.txt" -o /dev/null -w '%{http_code}' --data-urlencode "csrf=$(csrf "$J/client.txt" /messages/$CV)" --data-urlencode "body@$BADF" "$B/messages/$CV")" 422
post "$J/client.txt" /messages/$CV "csrf=$(csrf "$J/client.txt" /messages/$CV)" "body=<script>alert(1)</script>" >/dev/null
has "message body escaped" "$(curl -s -b "$J/freeA.txt" $B/messages/$CV)" '&lt;script&gt;'
ok "admin inbox blocked" "$(curl -s -b "$J/admin.txt" -o /dev/null -w '%{http_code}' $B/messages)" 404
ok "manager inbox blocked" "$(curl -s -b "$J/manager.txt" -o /dev/null -w '%{http_code}' $B/messages)" 404

echo "--- R26 management UI consistency ---"
has "orders Actions heading" "$(curl -s -b "$J/client.txt" $B/my/orders)" '<th scope="col">Actions</th>'
has "orders filter form" "$(curl -s -b "$J/client.txt" $B/my/orders)" 'name="q"'
has "assignments Actions heading" "$(curl -s -b "$J/client.txt" $B/my/assignments)" '<th scope="col">Actions</th>'
has "assignments linked titles" "$(curl -s -b "$J/client.txt" $B/my/assignments)" 'href="/assignments/'
has "my gigs edit action" "$(curl -s -b "$J/freeA.txt" $B/my/gigs)" '/edit'
has "my projects edit-or-open actions" "$(curl -s -b "$J/client.txt" $B/my/projects)" '<th scope="col">Actions</th>'
has "orders status filter works" "$(curl -s -b "$J/client.txt" "$B/my/orders?status=COMPLETED")" 'Order queue'
ok "orders search no-match empty state" "$(curl -s -b "$J/client.txt" "$B/my/orders?q=zzz-no-such-gig" | grep -c 'No matching orders')" 1

echo "--- R17 seeded project payments preserved ---"
$MYSQL "SELECT COUNT(*),COALESCE(SUM(amount),0) FROM payments WHERE assignment_project_id IS NOT NULL AND reference NOT LIKE 'aaaaaaaa-bbbb-cccc-dddd-eeeeffff%';" | sed 's/^/seeded project payments (count,sum): /'

echo "RESULT: $pass passed, $fail failed"
rm -rf "$J"
if [ "$fail" -eq 0 ]; then exit 0; else exit 1; fi