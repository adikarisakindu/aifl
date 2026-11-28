ALTER TABLE client_profiles
  ADD COLUMN company_name VARCHAR(160) NULL,
  ADD COLUMN company_description VARCHAR(1200) NULL,
  ADD COLUMN website_url VARCHAR(500) NULL,
  ADD COLUMN industry VARCHAR(120) NULL,
  ADD COLUMN company_size VARCHAR(32) NULL,
  ADD COLUMN location VARCHAR(120) NULL,
  ADD COLUMN hiring_needs VARCHAR(1000) NULL;

ALTER TABLE freelancer_profiles
  ADD COLUMN hourly_rate DECIMAL(11,2) NULL,
  ADD COLUMN availability VARCHAR(32) NOT NULL DEFAULT 'AVAILABLE',
  ADD COLUMN experience_level VARCHAR(32) NOT NULL DEFAULT 'INTERMEDIATE',
  ADD COLUMN languages VARCHAR(500) NULL;

CREATE TABLE IF NOT EXISTS freelancer_portfolio_items (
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
