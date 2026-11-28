DELIMITER $$
CREATE PROCEDURE sp_create_project(
  IN p_actor_id BIGINT UNSIGNED, IN p_service_id BIGINT UNSIGNED,
  IN p_title VARCHAR(120), IN p_description VARCHAR(4000),
  IN p_budget_min DECIMAL(11,2), IN p_budget_max DECIMAL(11,2), IN p_target_date DATE
)
BEGIN
  DECLARE v_id BIGINT UNSIGNED;
  IF NOT EXISTS (SELECT 1 FROM users u JOIN client_profiles c ON c.user_id = u.id WHERE u.id = p_actor_id AND u.role = 'CLIENT' AND u.status = 'ACTIVE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active client is required';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM ai_services WHERE id = p_service_id AND is_active = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active service is required';
  END IF;
  INSERT INTO projects(client_id, service_id, title, description, budget_min, budget_max, target_date)
    VALUES (p_actor_id, p_service_id, p_title, p_description, p_budget_min, p_budget_max, p_target_date);
  SET v_id = LAST_INSERT_ID();
  INSERT INTO project_status_history(project_id, from_status, to_status, actor_user_id)
    VALUES (v_id, NULL, 'DRAFT', p_actor_id);
  SELECT v_id AS project_id;
END$$

CREATE PROCEDURE sp_accept_proposal(IN p_actor_id BIGINT UNSIGNED, IN p_project_id BIGINT UNSIGNED, IN p_proposal_id BIGINT UNSIGNED)
BEGIN
  DECLARE v_freelancer BIGINT UNSIGNED;
  START TRANSACTION;
  SELECT p.freelancer_id INTO v_freelancer
    FROM proposals p JOIN projects pr ON pr.id = p.project_id
    JOIN users u ON u.id = p.freelancer_id
    WHERE p.project_id = p_project_id AND p.id = p_proposal_id
      AND pr.client_id = p_actor_id AND pr.status = 'OPEN'
      AND p.status = 'SUBMITTED' AND u.status = 'ACTIVE'
    FOR UPDATE;
  IF v_freelancer IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal cannot be accepted';
  END IF;
  UPDATE proposals SET status = 'ACCEPTED' WHERE project_id = p_project_id AND id = p_proposal_id;
  INSERT INTO assignments(project_id, accepted_proposal_id) VALUES (p_project_id, p_proposal_id);
  UPDATE proposals SET status = 'REJECTED' WHERE project_id = p_project_id AND status = 'SUBMITTED' AND id <> p_proposal_id;
  COMMIT;
  SELECT p_project_id AS assignment_project_id;
END$$

CREATE PROCEDURE sp_decide_payment(IN p_actor_id BIGINT UNSIGNED, IN p_payment_id BIGINT UNSIGNED, IN p_decision VARCHAR(16), IN p_reason VARCHAR(500))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM users WHERE id = p_actor_id AND role = 'ADMIN' AND status = 'ACTIVE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Active Admin is required';
  END IF;
  IF p_decision NOT IN ('CONFIRMED','REJECTED') OR (p_decision = 'REJECTED' AND CHAR_LENGTH(TRIM(COALESCE(p_reason,''))) = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid payment decision';
  END IF;
  UPDATE payments
  SET status = p_decision, decided_by_user_id = p_actor_id, decided_at = UTC_TIMESTAMP(6),
      decision_reason = CASE WHEN p_decision = 'REJECTED' THEN TRIM(p_reason) ELSE NULL END
  WHERE id = p_payment_id AND status = 'SUBMITTED';
  IF ROW_COUNT() <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment is already decided or does not exist';
  END IF;
  SELECT p_payment_id AS payment_id, p_decision AS status;
END$$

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
