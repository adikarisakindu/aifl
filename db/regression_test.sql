-- Focused coursework regression checks.
SET SESSION time_zone = '+00:00';

-- Proposal counts must include accepted, submitted and rejected proposals.
SELECT p.title, COUNT(pr.id) AS all_proposals,
       SUM(pr.status = 'SUBMITTED') AS awaiting_review,
       SUM(pr.status = 'ACCEPTED') AS accepted
FROM projects p
LEFT JOIN proposals pr ON pr.project_id = p.id
GROUP BY p.id, p.title
ORDER BY p.id;

-- Reports must reconcile without join multiplication.
SELECT
  (SELECT COUNT(*) FROM projects) AS projects_total,
  (SELECT COALESCE(SUM(projects_created), 0)
   FROM (SELECT DATE_FORMAT(created_at, '%Y-%m') month_key, COUNT(*) projects_created
         FROM projects GROUP BY DATE_FORMAT(created_at, '%Y-%m')) monthly_projects) AS monthly_projects_total,
  (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'CONFIRMED') AS confirmed_volume,
  (SELECT COALESCE(SUM(payment_volume), 0)
   FROM (SELECT DATE_FORMAT(decided_at, '%Y-%m') month_key, SUM(amount) payment_volume
         FROM payments WHERE status = 'CONFIRMED' GROUP BY DATE_FORMAT(decided_at, '%Y-%m')) monthly_payments) AS monthly_confirmed_volume,
  (SELECT COALESCE(SUM(fn_platform_fee(amount)), 0) FROM payments WHERE status = 'CONFIRMED') AS estimated_simulated_platform_revenue;

-- Required workflow fixtures: pending proposal, active assignment, pending payment,
-- open dispute, and a completed assignment with both review directions.
SELECT
  (SELECT COUNT(*) FROM proposals pr JOIN projects p ON p.id = pr.project_id WHERE pr.status = 'SUBMITTED' AND p.status = 'OPEN') AS open_projects_with_pending_proposals,
  (SELECT COUNT(*) FROM assignments a JOIN projects p ON p.id = a.project_id WHERE p.status = 'IN_PROGRESS') AS active_assignments,
  (SELECT COUNT(*) FROM payments WHERE status = 'SUBMITTED') AS pending_payments,
  (SELECT COUNT(*) FROM disputes WHERE status = 'OPEN') AS open_disputes,
  (SELECT COUNT(*) FROM assignments a JOIN projects p ON p.id = a.project_id WHERE p.status = 'COMPLETED'
      AND EXISTS (SELECT 1 FROM reviews r WHERE r.assignment_project_id = a.project_id AND r.direction = 'CLIENT_TO_FREELANCER')
      AND EXISTS (SELECT 1 FROM reviews r WHERE r.assignment_project_id = a.project_id AND r.direction = 'FREELANCER_TO_CLIENT')) AS completed_assignments_with_two_reviews;

-- Database object requirements.
SELECT
  (SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE()) AS triggers,
  (SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema = DATABASE() AND routine_type = 'FUNCTION') AS functions,
  (SELECT COUNT(*) FROM information_schema.views WHERE table_schema = DATABASE()) AS views,
  (SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema = DATABASE() AND routine_type = 'PROCEDURE') AS procedures;
