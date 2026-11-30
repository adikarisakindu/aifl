-- AI Freelance Platform coursework SQL
-- Generated from db/src in dependency order.

-- SOURCE: db/src/01_tables.sql
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(16) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'ACTIVE',
  display_name VARCHAR(100) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_role_status (role, status, id),
  CONSTRAINT chk_users_role CHECK (role IN ('CLIENT','FREELANCER','ADMIN','MANAGER')),
  CONSTRAINT chk_users_status CHECK (status IN ('ACTIVE','SUSPENDED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE organizations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  website VARCHAR(500) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY ix_organizations_name (name, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE client_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  organization_id BIGINT UNSIGNED NULL,
  company_name VARCHAR(160) NULL,
  company_description VARCHAR(1200) NULL,
  website_url VARCHAR(500) NULL,
  industry VARCHAR(120) NULL,
  company_size VARCHAR(32) NULL,
  location VARCHAR(120) NULL,
  hiring_needs VARCHAR(1000) NULL,
  bio VARCHAR(1200) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_client_profiles_org (organization_id, user_id),
  CONSTRAINT fk_client_profiles_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_client_profiles_org FOREIGN KEY (organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE freelancer_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  headline VARCHAR(120) NULL,
  bio VARCHAR(1200) NULL,
  portfolio_url VARCHAR(500) NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
  hourly_rate DECIMAL(11,2) NULL,
  availability VARCHAR(32) NOT NULL DEFAULT 'AVAILABLE',
  experience_level VARCHAR(32) NOT NULL DEFAULT 'INTERMEDIATE',
  languages VARCHAR(500) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_freelancer_profiles_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ai_skills (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_ai_skills_name (name),
  KEY ix_ai_skills_active (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ai_services (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_ai_services_name (name),
  KEY ix_ai_services_active (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE freelancer_portfolio_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description VARCHAR(1200) NOT NULL,
  project_url VARCHAR(500) NULL,
  service_id BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_portfolio_freelancer (freelancer_id, created_at, id),
  CONSTRAINT fk_portfolio_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT fk_portfolio_service FOREIGN KEY (service_id) REFERENCES ai_services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE freelancer_skills (
  freelancer_id BIGINT UNSIGNED NOT NULL,
  skill_id BIGINT UNSIGNED NOT NULL,
  proficiency VARCHAR(16) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (freelancer_id, skill_id),
  KEY ix_freelancer_skills_skill (skill_id, freelancer_id),
  CONSTRAINT fk_freelancer_skills_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT fk_freelancer_skills_skill FOREIGN KEY (skill_id) REFERENCES ai_skills(id),
  CONSTRAINT chk_freelancer_skills_proficiency CHECK (proficiency IN ('BEGINNER','INTERMEDIATE','ADVANCED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE freelancer_services (
  freelancer_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (freelancer_id, service_id),
  KEY ix_freelancer_services_service (service_id, freelancer_id),
  CONSTRAINT fk_freelancer_services_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT fk_freelancer_services_service FOREIGN KEY (service_id) REFERENCES ai_services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(4000) NOT NULL,
  budget_min DECIMAL(11,2) NOT NULL,
  budget_max DECIMAL(11,2) NOT NULL,
  target_date DATE NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'DRAFT',
  published_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_projects_client (client_id, created_at, id),
  KEY ix_projects_status (status, published_at, id),
  KEY ix_projects_service (service_id, status, published_at, id),
  KEY ix_projects_created (created_at, id),
  CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES client_profiles(user_id),
  CONSTRAINT fk_projects_service FOREIGN KEY (service_id) REFERENCES ai_services(id),
  CONSTRAINT chk_projects_budget CHECK (budget_min > 0 AND budget_min <= budget_max AND budget_max <= 999999999.99),
  CONSTRAINT chk_projects_status CHECK (status IN ('DRAFT','OPEN','ASSIGNED','IN_PROGRESS','SUBMITTED_FOR_REVIEW','COMPLETED','CANCELLED')),
  CONSTRAINT chk_projects_publication CHECK ((status = 'DRAFT' AND published_at IS NULL) OR (status <> 'DRAFT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE project_requirements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  requirement_text VARCHAR(500) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_project_requirements_project (project_id, id),
  CONSTRAINT fk_project_requirements_project FOREIGN KEY (project_id) REFERENCES projects(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE project_skills (
  project_id BIGINT UNSIGNED NOT NULL,
  skill_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (project_id, skill_id),
  KEY ix_project_skills_skill (skill_id, project_id),
  CONSTRAINT fk_project_skills_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_project_skills_skill FOREIGN KEY (skill_id) REFERENCES ai_skills(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE proposals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  cover_note VARCHAR(3000) NOT NULL,
  bid_amount DECIMAL(11,2) NOT NULL,
  estimated_days SMALLINT UNSIGNED NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'SUBMITTED',
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_proposals_project_freelancer (project_id, freelancer_id),
  UNIQUE KEY uq_proposals_project_id (project_id, id),
  KEY ix_proposals_project_status (project_id, status, id),
  KEY ix_proposals_freelancer (freelancer_id, created_at, id),
  CONSTRAINT fk_proposals_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_proposals_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT chk_proposals_bid CHECK (bid_amount > 0 AND bid_amount <= 999999999.99),
  CONSTRAINT chk_proposals_days CHECK (estimated_days BETWEEN 1 AND 365),
  CONSTRAINT chk_proposals_status CHECK (status IN ('SUBMITTED','WITHDRAWN','REJECTED','ACCEPTED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE assignments (
  project_id BIGINT UNSIGNED PRIMARY KEY,
  accepted_proposal_id BIGINT UNSIGNED NOT NULL,
  assigned_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_assignments_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_assignments_proposal FOREIGN KEY (project_id, accepted_proposal_id) REFERENCES proposals(project_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE project_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  from_status VARCHAR(24) NULL,
  to_status VARCHAR(24) NOT NULL,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  note VARCHAR(2000) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY ix_project_history (project_id, created_at, id),
  CONSTRAINT fk_project_history_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_project_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id),
  CONSTRAINT chk_project_history_transition CHECK ((from_status IS NULL AND to_status = 'DRAFT') OR (from_status IS NOT NULL AND from_status <> to_status))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_project_id BIGINT UNSIGNED NOT NULL,
  direction VARCHAR(24) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_reviews_direction (assignment_project_id, direction),
  CONSTRAINT fk_reviews_assignment FOREIGN KEY (assignment_project_id) REFERENCES assignments(project_id),
  CONSTRAINT chk_reviews_direction CHECK (direction IN ('CLIENT_TO_FREELANCER','FREELANCER_TO_CLIENT')),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE disputes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_project_id BIGINT UNSIGNED NOT NULL,
  opened_by_user_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(120) NOT NULL,
  description VARCHAR(2000) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'OPEN',
  resolved_by_user_id BIGINT UNSIGNED NULL,
  resolution VARCHAR(2000) NULL,
  resolved_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_disputes_assignment (assignment_project_id, status, id),
  KEY ix_disputes_status (status, created_at, id),
  CONSTRAINT fk_disputes_assignment FOREIGN KEY (assignment_project_id) REFERENCES assignments(project_id),
  CONSTRAINT fk_disputes_opener FOREIGN KEY (opened_by_user_id) REFERENCES users(id),
  CONSTRAINT fk_disputes_resolver FOREIGN KEY (resolved_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_disputes_status CHECK (status IN ('OPEN','IN_REVIEW','RESOLVED','DISMISSED')),
  CONSTRAINT chk_disputes_resolution CHECK (
    (status IN ('OPEN','IN_REVIEW') AND resolved_by_user_id IS NULL AND resolution IS NULL AND resolved_at IS NULL)
    OR (status IN ('RESOLVED','DISMISSED') AND resolved_by_user_id IS NOT NULL AND resolution IS NOT NULL AND resolved_at IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE announcements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  authored_by_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  body VARCHAR(2000) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'DRAFT',
  published_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_announcements_status (status, published_at, id),
  CONSTRAINT fk_announcements_author FOREIGN KEY (authored_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_announcements_status CHECK (status IN ('DRAFT','PUBLISHED','ARCHIVED')),
  CONSTRAINT chk_announcements_published_at CHECK ((status = 'DRAFT' AND published_at IS NULL) OR (status IN ('PUBLISHED','ARCHIVED') AND published_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE gigs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL,
  description VARCHAR(4000) NOT NULL,
  delivery_days SMALLINT UNSIGNED NOT NULL,
  starting_price DECIMAL(11,2) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'DRAFT',
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_gigs_slug (slug),
  KEY ix_gigs_freelancer_status (freelancer_id, status, id),
  KEY ix_gigs_service_status (service_id, status, id),
  KEY ix_gigs_marketplace (status, updated_at, id),
  CONSTRAINT fk_gigs_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT fk_gigs_service FOREIGN KEY (service_id) REFERENCES ai_services(id),
  CONSTRAINT chk_gigs_days CHECK (delivery_days BETWEEN 1 AND 365),
  CONSTRAINT chk_gigs_price CHECK (starting_price > 0 AND starting_price <= 999999999.99),
  CONSTRAINT chk_gigs_status CHECK (status IN ('DRAFT','PUBLISHED','PAUSED','ARCHIVED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE gig_packages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gig_id BIGINT UNSIGNED NOT NULL,
  package_code VARCHAR(16) NOT NULL,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(1000) NOT NULL,
  price DECIMAL(11,2) NOT NULL,
  delivery_days SMALLINT UNSIGNED NOT NULL,
  revisions SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_gig_packages_code (gig_id, package_code),
  KEY ix_gig_packages_gig (gig_id, sort_order),
  CONSTRAINT fk_gig_packages_gig FOREIGN KEY (gig_id) REFERENCES gigs(id),
  CONSTRAINT chk_gig_packages_code CHECK (package_code IN ('BASIC','STANDARD','PREMIUM')),
  CONSTRAINT chk_gig_packages_price CHECK (price > 0 AND price <= 999999999.99),
  CONSTRAINT chk_gig_packages_days CHECK (delivery_days BETWEEN 1 AND 365)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE gig_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gig_id BIGINT UNSIGNED NOT NULL,
  package_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  requirements VARCHAR(2000) NOT NULL,
  agreed_price DECIMAL(11,2) NOT NULL,
  delivery_days SMALLINT UNSIGNED NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'PENDING',
  delivery_note VARCHAR(4000) NULL,
  revision_reason VARCHAR(2000) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  started_at DATETIME(6) NULL,
  delivered_at DATETIME(6) NULL,
  completed_at DATETIME(6) NULL,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY ix_gig_orders_client (client_id, status, created_at, id),
  KEY ix_gig_orders_freelancer (freelancer_id, status, created_at, id),
  KEY ix_gig_orders_gig (gig_id, status, id),
  CONSTRAINT fk_gig_orders_gig FOREIGN KEY (gig_id) REFERENCES gigs(id),
  CONSTRAINT fk_gig_orders_package FOREIGN KEY (package_id) REFERENCES gig_packages(id),
  CONSTRAINT fk_gig_orders_client FOREIGN KEY (client_id) REFERENCES client_profiles(user_id),
  CONSTRAINT fk_gig_orders_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  CONSTRAINT chk_gig_orders_price CHECK (agreed_price > 0 AND agreed_price <= 999999999.99),
  CONSTRAINT chk_gig_orders_status CHECK (status IN ('PENDING','IN_PROGRESS','DELIVERED','REVISION_REQUESTED','COMPLETED','CANCELLED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- payments is defined last: it references both assignments and gig_orders.
CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_project_id BIGINT UNSIGNED NULL,
  gig_order_id BIGINT UNSIGNED NULL,
  reference CHAR(36) NOT NULL,
  amount DECIMAL(11,2) NOT NULL,
  memo VARCHAR(250) NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'SUBMITTED',
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  decided_by_user_id BIGINT UNSIGNED NULL,
  decided_at DATETIME(6) NULL,
  decision_reason VARCHAR(500) NULL,
  UNIQUE KEY uq_payments_reference (reference),
  KEY ix_payments_assignment (assignment_project_id, status, id),
  KEY ix_payments_gig (gig_order_id, status, id),
  KEY ix_payments_status (status, decided_at, id),
  KEY ix_payments_created (created_at, id),
  CONSTRAINT fk_payments_assignment FOREIGN KEY (assignment_project_id) REFERENCES assignments(project_id),
  CONSTRAINT fk_payments_gig_order FOREIGN KEY (gig_order_id) REFERENCES gig_orders(id),
  CONSTRAINT fk_payments_decider FOREIGN KEY (decided_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_payments_amount CHECK (amount > 0 AND amount <= 999999999.99),
  CONSTRAINT chk_payments_single_target CHECK ((assignment_project_id IS NULL) <> (gig_order_id IS NULL)),
  CONSTRAINT chk_payments_status CHECK (status IN ('SUBMITTED','CONFIRMED','REJECTED')),
  CONSTRAINT chk_payments_decision CHECK (
    (status = 'SUBMITTED' AND decided_by_user_id IS NULL AND decided_at IS NULL AND decision_reason IS NULL)
    OR (status = 'CONFIRMED' AND decided_by_user_id IS NOT NULL AND decided_at IS NOT NULL AND decision_reason IS NULL)
    OR (status = 'REJECTED' AND decided_by_user_id IS NOT NULL AND decided_at IS NOT NULL AND decision_reason IS NOT NULL AND CHAR_LENGTH(TRIM(decision_reason)) > 0)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id BIGINT UNSIGNED NOT NULL,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_conversations_pair (client_id, freelancer_id),
  KEY ix_conversations_freelancer (freelancer_id, updated_at, id),
  CONSTRAINT fk_conversations_client FOREIGN KEY (client_id) REFERENCES client_profiles(user_id),
  CONSTRAINT fk_conversations_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL,
  read_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY ix_messages_conversation (conversation_id, id),
  KEY ix_messages_unread (conversation_id, sender_id, read_at),
  CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id),
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id),
  CONSTRAINT chk_messages_body CHECK (CHAR_LENGTH(body) BETWEEN 1 AND 2000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- SOURCE: db/src/02_functions.sql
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


-- SOURCE: db/src/03_views.sql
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


-- SOURCE: db/src/04_triggers.sql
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


-- SOURCE: db/src/05_procedures.sql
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

