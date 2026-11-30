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
