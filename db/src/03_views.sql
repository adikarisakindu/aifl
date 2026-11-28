CREATE OR REPLACE VIEW v_assignment_payment_summary AS
SELECT
  a.project_id,
  p.bid_amount AS agreed_total,
  COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) AS confirmed_total,
  COALESCE(SUM(CASE WHEN pay.status = 'SUBMITTED' THEN pay.amount ELSE 0 END), 0.00) AS pending_total,
  p.bid_amount - COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) AS outstanding,
  p.bid_amount - COALESCE(SUM(CASE WHEN pay.status IN ('CONFIRMED','SUBMITTED') THEN pay.amount ELSE 0 END), 0.00) AS available_to_submit,
  CASE
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) = p.bid_amount THEN 'PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) > 0 THEN 'PARTIALLY_PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'SUBMITTED' THEN pay.amount ELSE 0 END), 0.00) > 0 THEN 'PENDING'
    ELSE 'UNPAID'
  END AS payment_status
FROM assignments a
JOIN proposals p ON p.project_id = a.project_id AND p.id = a.accepted_proposal_id
LEFT JOIN payments pay ON pay.assignment_project_id = a.project_id
GROUP BY a.project_id, p.bid_amount;

CREATE OR REPLACE VIEW v_gig_order_payment_summary AS
SELECT
  o.id AS gig_order_id,
  o.agreed_price AS agreed_total,
  COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) AS confirmed_total,
  COALESCE(SUM(CASE WHEN pay.status = 'SUBMITTED' THEN pay.amount ELSE 0 END), 0.00) AS pending_total,
  o.agreed_price - COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) AS outstanding,
  o.agreed_price - COALESCE(SUM(CASE WHEN pay.status IN ('CONFIRMED','SUBMITTED') THEN pay.amount ELSE 0 END), 0.00) AS available_to_submit,
  CASE
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) = o.agreed_price THEN 'PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'CONFIRMED' THEN pay.amount ELSE 0 END), 0.00) > 0 THEN 'PARTIALLY_PAID'
    WHEN COALESCE(SUM(CASE WHEN pay.status = 'SUBMITTED' THEN pay.amount ELSE 0 END), 0.00) > 0 THEN 'PENDING'
    ELSE 'UNPAID'
  END AS payment_status
FROM gig_orders o
LEFT JOIN payments pay ON pay.gig_order_id = o.id
GROUP BY o.id, o.agreed_price;

CREATE OR REPLACE VIEW v_freelancer_project_summary AS
SELECT
  f.user_id,
  COUNT(DISTINCT p.id) AS proposals,
  COUNT(DISTINCT CASE WHEN a.project_id IS NOT NULL THEN a.project_id END) AS assignments,
  COUNT(DISTINCT CASE WHEN pr.status = 'COMPLETED' THEN pr.id END) AS completed,
  COUNT(DISTINCT CASE WHEN r.direction = 'CLIENT_TO_FREELANCER' THEN r.id END) AS review_count,
  ROUND(AVG(CASE WHEN r.direction = 'CLIENT_TO_FREELANCER' THEN r.rating END), 2) AS average_rating
FROM freelancer_profiles f
LEFT JOIN proposals p ON p.freelancer_id = f.user_id
LEFT JOIN assignments a ON a.accepted_proposal_id = p.id AND a.project_id = p.project_id
LEFT JOIN projects pr ON pr.id = a.project_id
LEFT JOIN reviews r ON r.assignment_project_id = a.project_id
GROUP BY f.user_id;
