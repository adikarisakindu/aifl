-- PUSL2019 report evidence queries.
-- Read-only: this file contains SHOW and SELECT statements only.
-- Run against the disposable/report database after importing coursework.sql and demo_data.sql.

USE aifl;

-- SECTION 2: implemented table structure and constraints
SHOW CREATE TABLE users;
SHOW CREATE TABLE freelancer_profiles;
SHOW CREATE TABLE client_profiles;
SHOW CREATE TABLE organizations;
SHOW CREATE TABLE ai_skills;
SHOW CREATE TABLE ai_services;
SHOW CREATE TABLE freelancer_skills;
SHOW CREATE TABLE freelancer_services;
SHOW CREATE TABLE projects;
SHOW CREATE TABLE project_requirements;
SHOW CREATE TABLE proposals;
SHOW CREATE TABLE assignments;
SHOW CREATE TABLE payments;
SHOW CREATE TABLE reviews;

-- SECTION 2: exact row counts for the sample-data evidence
SELECT table_name, table_rows
FROM (
  SELECT 'users' AS table_name, COUNT(*) AS table_rows FROM users
  UNION ALL SELECT 'freelancer_profiles', COUNT(*) FROM freelancer_profiles
  UNION ALL SELECT 'client_profiles', COUNT(*) FROM client_profiles
  UNION ALL SELECT 'organizations', COUNT(*) FROM organizations
  UNION ALL SELECT 'ai_skills', COUNT(*) FROM ai_skills
  UNION ALL SELECT 'ai_services', COUNT(*) FROM ai_services
  UNION ALL SELECT 'freelancer_skills', COUNT(*) FROM freelancer_skills
  UNION ALL SELECT 'freelancer_services', COUNT(*) FROM freelancer_services
  UNION ALL SELECT 'projects', COUNT(*) FROM projects
  UNION ALL SELECT 'project_requirements', COUNT(*) FROM project_requirements
  UNION ALL SELECT 'proposals', COUNT(*) FROM proposals
  UNION ALL SELECT 'assignments', COUNT(*) FROM assignments
  UNION ALL SELECT 'payments', COUNT(*) FROM payments
  UNION ALL SELECT 'reviews', COUNT(*) FROM reviews
) counts
ORDER BY table_name;

-- SECTION 2: compact, non-sensitive sample rows
SELECT id, display_name, role, status FROM users ORDER BY id LIMIT 10;
SELECT id, name, is_active FROM ai_skills ORDER BY id LIMIT 10;
SELECT id, name, is_active FROM ai_services ORDER BY id LIMIT 10;
SELECT id, title, status, budget_min, budget_max FROM projects ORDER BY id LIMIT 10;
SELECT id, project_id, freelancer_id, status, bid_amount FROM proposals ORDER BY id LIMIT 10;
SELECT project_id, accepted_proposal_id, assigned_at FROM assignments ORDER BY project_id LIMIT 10;
SELECT id, assignment_project_id, amount, status FROM payments ORDER BY id LIMIT 10;
SELECT id, assignment_project_id, direction, rating FROM reviews ORDER BY id LIMIT 10;

-- SECTION 3: triggers
SHOW CREATE TRIGGER trg_assignments_ai_project_state;
SHOW CREATE TRIGGER trg_payments_bu_decision_guard;

-- SECTION 3: user-defined functions
SHOW CREATE FUNCTION fn_platform_fee;
SHOW CREATE FUNCTION fn_freelancer_rating;

-- SECTION 3: views
SHOW CREATE VIEW v_assignment_payment_summary;
SHOW CREATE VIEW v_freelancer_project_summary;

-- SECTION 3: stored procedures
SHOW CREATE PROCEDURE sp_create_project;
SHOW CREATE PROCEDURE sp_accept_proposal;
SHOW CREATE PROCEDURE sp_decide_payment;
SHOW CREATE PROCEDURE sp_payment_revenue_report;
