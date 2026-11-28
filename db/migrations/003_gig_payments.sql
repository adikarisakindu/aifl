-- 003: unified payment ledger for assignments and gig orders.
-- Apply to the isolated audit database first:
--   docker exec -i aifl-audit-db-audit-1 mysql -uroot -paudit-root-password aifl_audit < db/migrations/003_gig_payments.sql
-- Single atomic ALTER: MySQL 8 rolls the whole statement back on any failure.
-- Nullability changes do not require dropping the existing assignment foreign
-- key, so fk_payments_assignment stays in place throughout.
ALTER TABLE payments
  MODIFY assignment_project_id BIGINT UNSIGNED NULL,
  ADD COLUMN gig_order_id BIGINT UNSIGNED NULL AFTER assignment_project_id,
  ADD CONSTRAINT fk_payments_gig_order FOREIGN KEY (gig_order_id) REFERENCES gig_orders(id),
  ADD CONSTRAINT chk_payments_single_target CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL)),
  ADD KEY ix_payments_gig (gig_order_id, status, id);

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

DROP PROCEDURE IF EXISTS sp_payment_revenue_report;
DELIMITER $$
CREATE PROCEDURE sp_payment_revenue_report(IN p_start_utc DATETIME(6), IN p_end_exclusive_utc DATETIME(6), IN p_service_id BIGINT UNSIGNED)
BEGIN
  IF p_start_utc IS NULL OR p_end_exclusive_utc IS NULL OR p_start_utc >= p_end_exclusive_utc THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid report range';
  END IF;
  SELECT DATE_FORMAT(pay.decided_at, '%Y-%m') AS month_key,
         COUNT(*) AS confirmed_count,
         CAST(SUM(pay.amount) AS DECIMAL(11,2)) AS payment_volume,
         CAST(SUM(fn_platform_fee(pay.amount)) AS DECIMAL(11,2)) AS estimated_platform_revenue
  FROM payments pay
  LEFT JOIN assignments a ON a.project_id = pay.assignment_project_id
  LEFT JOIN projects p ON p.id = a.project_id
  LEFT JOIN gig_orders o ON o.id = pay.gig_order_id
  LEFT JOIN gigs g ON g.id = o.gig_id
  WHERE pay.status = 'CONFIRMED'
    AND pay.decided_at >= p_start_utc AND pay.decided_at < p_end_exclusive_utc
    AND (p_service_id IS NULL OR p.service_id = p_service_id OR g.service_id = p_service_id)
  GROUP BY DATE_FORMAT(pay.decided_at, '%Y-%m')
  ORDER BY month_key;
END$$
DELIMITER ;