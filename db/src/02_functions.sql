DROP FUNCTION IF EXISTS fn_platform_fee;
DROP FUNCTION IF EXISTS fn_freelancer_rating;

DELIMITER $$
CREATE FUNCTION fn_platform_fee(p_amount DECIMAL(11,2))
RETURNS DECIMAL(11,2)
DETERMINISTIC
NO SQL
BEGIN
  IF p_amount IS NULL OR p_amount < 0 THEN RETURN NULL; END IF;
  RETURN ROUND(p_amount * 0.05, 2);
END$$

CREATE FUNCTION fn_freelancer_rating(p_freelancer_id BIGINT UNSIGNED)
RETURNS DECIMAL(4,2)
READS SQL DATA
BEGIN
  DECLARE v_rating DECIMAL(4,2);
  SELECT ROUND(AVG(r.rating), 2) INTO v_rating
  FROM reviews r
  JOIN assignments a ON a.project_id = r.assignment_project_id
  JOIN proposals p ON p.project_id = a.project_id AND p.id = a.accepted_proposal_id
  WHERE p.freelancer_id = p_freelancer_id
    AND r.direction = 'CLIENT_TO_FREELANCER';
  RETURN v_rating;
END$$
DELIMITER ;
