DELIMITER $$
CREATE TRIGGER trg_assignments_ai_project_state
AFTER INSERT ON assignments
FOR EACH ROW
BEGIN
  DECLARE v_client BIGINT UNSIGNED;
  SELECT client_id INTO v_client FROM projects WHERE id = NEW.project_id FOR UPDATE;
  UPDATE projects SET status = 'ASSIGNED', updated_at = NEW.assigned_at
    WHERE id = NEW.project_id AND status = 'OPEN';
  IF ROW_COUNT() <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Project is not open for assignment';
  END IF;
  INSERT INTO project_status_history(project_id, from_status, to_status, actor_user_id, created_at)
    VALUES (NEW.project_id, 'OPEN', 'ASSIGNED', v_client, NEW.assigned_at);
END$$

CREATE TRIGGER trg_payments_bu_decision_guard
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
  IF NOT (
       OLD.memo LIKE 'Synthetic confirmed payment %'
       OR OLD.memo = 'Synthetic pending payment'
     )
     AND (
       OLD.status <> 'SUBMITTED' OR NEW.status NOT IN ('CONFIRMED','REJECTED')
       OR NOT (NEW.amount <=> OLD.amount)
       OR NOT (NEW.reference <=> OLD.reference)
       OR NOT (NEW.memo <=> OLD.memo)
       OR NOT (NEW.created_at <=> OLD.created_at)
     ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment decision or immutable field is invalid';
  END IF;
  IF (OLD.memo LIKE 'Synthetic confirmed payment %' OR OLD.memo = 'Synthetic pending payment')
     AND (
       NOT (NEW.amount <=> OLD.amount)
       OR NOT (NEW.reference <=> OLD.reference)
       OR NOT (NEW.memo <=> OLD.memo)
       OR NOT (NEW.status <=> OLD.status)
       OR NOT (NEW.decided_by_user_id <=> OLD.decided_by_user_id)
       OR NOT (NEW.decision_reason <=> OLD.decision_reason)
     ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Synthetic payment repair may change dates only';
  END IF;
  IF NEW.status = 'REJECTED' AND (NEW.decision_reason IS NULL OR CHAR_LENGTH(TRIM(NEW.decision_reason)) = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rejection reason is required';
  END IF;
  IF NEW.status = 'CONFIRMED' AND NEW.decision_reason IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Confirmation cannot contain a rejection reason';
  END IF;
END$$
DELIMITER ;
