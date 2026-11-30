INSERT INTO ai_services (name, description) VALUES
('Machine Learning', 'Predictive models, classification and evaluation.'),
('Deep Learning', 'Neural networks for vision, language and structured data.'),
('Natural Language Processing', 'Document extraction, search and language workflows.'),
('Computer Vision', 'Image understanding, inspection and classification.'),
('Generative AI', 'Prompt systems, retrieval augmentation and evaluation.'),
('Data Analytics', 'Dashboards, forecasting and decision-support analysis.')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO ai_skills (name, description) VALUES
('Python', 'Applied Python development for data and AI workflows.'),
('SQL', 'Relational modelling, querying and reporting.'),
('Model Evaluation', 'Reliable metrics, validation and error analysis.'),
('Prompt Engineering', 'Design and evaluate prompts and instructions.'),
('Computer Vision', 'Image processing and visual model development.'),
('Data Visualisation', 'Clear analytical charts and narratives.')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO users (email, password_hash, role, display_name) VALUES
('demo.client@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Demo Client'),
('demo.freelancer@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Demo Freelancer'),
('demo.admin@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'ADMIN', 'Demo Admin'),
('demo.manager@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'MANAGER', 'Demo Manager')
ON DUPLICATE KEY UPDATE status = 'ACTIVE', display_name = VALUES(display_name);

INSERT INTO client_profiles (user_id)
SELECT id FROM users WHERE email = 'demo.client@example.test'
ON DUPLICATE KEY UPDATE user_id = VALUES(user_id);

INSERT INTO freelancer_profiles (user_id, headline, bio)
SELECT id, 'Applied AI freelancer', 'Demo profile for exploring proposals, delivery and reviews.'
FROM users WHERE email = 'demo.freelancer@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio);

UPDATE freelancer_profiles fp
JOIN users u ON u.id = fp.user_id
SET fp.hourly_rate = 65.00,
    fp.availability = 'AVAILABLE',
    fp.experience_level = 'EXPERT',
    fp.languages = 'English, Sinhala'
WHERE u.email = 'demo.freelancer@example.test';

UPDATE client_profiles cp
JOIN users u ON u.id = cp.user_id
SET cp.company_name = 'Northstar AI Labs',
    cp.company_description = 'A synthetic product team building practical AI workflows.',
    cp.industry = 'Technology',
    cp.company_size = '11-50',
    cp.location = 'Remote · Sri Lanka',
    cp.hiring_needs = 'Machine learning evaluation, automation and data products.'
WHERE u.email = 'demo.client@example.test';

INSERT INTO gigs (freelancer_id, service_id, title, slug, description, delivery_days, starting_price, status)
SELECT u.id, s.id, 'I will build a production-ready AI evaluation workflow', 'demo-ai-evaluation-workflow',
  'I will design an evaluation workflow with clear metrics, validation notes and a practical handoff for your team.',
  7, 250.00, 'PUBLISHED'
FROM users u JOIN ai_services s ON s.name = 'Machine Learning'
WHERE u.email = 'demo.freelancer@example.test'
ON DUPLICATE KEY UPDATE status = 'PUBLISHED';

INSERT INTO gig_packages (gig_id, package_code, name, description, price, delivery_days, revisions, sort_order)
SELECT id, 'BASIC', 'Starter', 'A focused evaluation plan and metric checklist.', 250.00, 7, 1, 1
FROM gigs WHERE slug = 'demo-ai-evaluation-workflow'
ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO gig_packages (gig_id, package_code, name, description, price, delivery_days, revisions, sort_order)
SELECT id, 'STANDARD', 'Growth', 'Evaluation implementation with baseline results and handoff.', 550.00, 14, 2, 2
FROM gigs WHERE slug = 'demo-ai-evaluation-workflow'
ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO gig_packages (gig_id, package_code, name, description, price, delivery_days, revisions, sort_order)
SELECT id, 'PREMIUM', 'Scale', 'Full evaluation workflow, reporting and iteration recommendations.', 950.00, 21, 3, 3
FROM gigs WHERE slug = 'demo-ai-evaluation-workflow'
ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT IGNORE INTO freelancer_services (freelancer_id, service_id)
SELECT u.id, s.id FROM users u CROSS JOIN ai_services s
WHERE u.email = 'demo.freelancer@example.test' AND s.name IN ('Machine Learning', 'Data Analytics');

INSERT IGNORE INTO freelancer_skills (freelancer_id, skill_id, proficiency)
SELECT u.id, s.id, CASE s.name WHEN 'Python' THEN 'ADVANCED' WHEN 'Model Evaluation' THEN 'ADVANCED' ELSE 'INTERMEDIATE' END
FROM users u CROSS JOIN ai_skills s
WHERE u.email = 'demo.freelancer@example.test' AND s.name IN ('Python', 'Model Evaluation', 'SQL');

INSERT INTO projects (client_id, service_id, title, description, budget_min, budget_max, target_date, status, published_at)
SELECT u.id, s.id, 'Evaluate a customer support classification model', 'Create a synthetic evaluation report with accuracy, class-level errors and practical recommendations for improving a customer support classifier.', 400.00, 700.00, DATE_ADD(CURRENT_DATE, INTERVAL 21 DAY), 'OPEN', UTC_TIMESTAMP(6)
FROM users u CROSS JOIN ai_services s
WHERE u.email = 'demo.client@example.test' AND s.name = 'Machine Learning'
  AND NOT EXISTS (SELECT 1 FROM projects WHERE title = 'Evaluate a customer support classification model');

SET @demo_project_id = (SELECT id FROM projects WHERE title = 'Evaluate a customer support classification model' ORDER BY id LIMIT 1);
SET @demo_client_id = (SELECT id FROM users WHERE email = 'demo.client@example.test');
SET @demo_freelancer_id = (SELECT id FROM users WHERE email = 'demo.freelancer@example.test');
SET @demo_admin_id = (SELECT id FROM users WHERE email = 'demo.admin@example.test');

INSERT INTO announcements (authored_by_user_id, title, body, status, published_at)
SELECT u.id, a.title, a.body, a.status, a.published_at
FROM users u
CROSS JOIN (
  SELECT 'Platform maintenance window' title, 'Scheduled maintenance keeps marketplace services reliable. Check the status page before starting a delivery.' body, 'PUBLISHED' status, '2026-09-10 09:00:00' published_at
  UNION ALL SELECT 'New AI safety service category', 'Clients can now discover specialists focused on responsible AI evaluation and safety benchmarks.', 'PUBLISHED', '2026-09-18 09:00:00'
  UNION ALL SELECT 'Proposal quality guidance', 'Use clear milestones, relevant examples and realistic delivery dates when submitting a proposal.', 'PUBLISHED', '2026-10-02 09:00:00'
  UNION ALL SELECT 'October community clinic', 'Join the synthetic community clinic for practical advice on project briefs, reviews and delivery handoffs.', 'PUBLISHED', '2026-10-12 09:00:00'
  UNION ALL SELECT 'Payment review reminder', 'Confirmed payments are simulated ledger records; review the assignment and amount before confirming.', 'PUBLISHED', '2026-10-25 09:00:00'
  UNION ALL SELECT 'November reporting update', 'Managers can compare project creation and confirmed payment activity across reporting months.', 'PUBLISHED', '2026-11-03 09:00:00'
  UNION ALL SELECT 'Draft: freelancer spotlight', 'Draft editorial copy for a future spotlight on Sri Lankan AI freelancers.', 'DRAFT', NULL
  UNION ALL SELECT 'Draft: client onboarding checklist', 'Draft checklist covering requirements, budget, skills and proposal review.', 'DRAFT', NULL
  UNION ALL SELECT 'Archived: beta launch note', 'Archived announcement from the initial synthetic marketplace beta launch.', 'ARCHIVED', '2026-08-01 09:00:00'
  UNION ALL SELECT 'Archived: first reporting cycle', 'Archived note covering the first completed synthetic reporting cycle.', 'ARCHIVED', '2026-08-15 09:00:00'
) a
WHERE u.email = 'demo.admin@example.test'
  AND NOT EXISTS (SELECT 1 FROM announcements x WHERE x.title = a.title);

INSERT IGNORE INTO project_requirements (project_id, requirement_text)
VALUES (@demo_project_id, 'Deliver a concise evaluation report with baseline metrics and class-level error analysis.');

INSERT IGNORE INTO project_skills (project_id, skill_id)
SELECT @demo_project_id, id FROM ai_skills WHERE name IN ('Python', 'Model Evaluation');

INSERT INTO project_status_history (project_id, from_status, to_status, actor_user_id, note)
SELECT @demo_project_id, 'DRAFT', 'OPEN', @demo_client_id, 'Published demo project for the complete workflow.'
WHERE NOT EXISTS (
  SELECT 1 FROM project_status_history
  WHERE project_id=@demo_project_id AND from_status='DRAFT' AND to_status='OPEN'
    AND actor_user_id=@demo_client_id AND note='Published demo project for the complete workflow.'
);

INSERT INTO proposals (project_id, freelancer_id, cover_note, bid_amount, estimated_days, status)
SELECT @demo_project_id, @demo_freelancer_id, 'I will build a clear evaluation workflow with reliable metrics, error analysis and a concise handoff for your team.', 575.00, 12, 'SUBMITTED'
WHERE NOT EXISTS (SELECT 1 FROM proposals WHERE project_id=@demo_project_id AND freelancer_id=@demo_freelancer_id);

INSERT INTO assignments (project_id, accepted_proposal_id)
SELECT @demo_project_id, id FROM proposals WHERE project_id=@demo_project_id AND freelancer_id=@demo_freelancer_id
ON DUPLICATE KEY UPDATE accepted_proposal_id = VALUES(accepted_proposal_id);
UPDATE proposals SET status='ACCEPTED'
WHERE project_id=@demo_project_id AND freelancer_id=@demo_freelancer_id;

UPDATE projects SET status='IN_PROGRESS' WHERE id=@demo_project_id AND status='ASSIGNED';
INSERT INTO project_status_history (project_id, from_status, to_status, actor_user_id, note)
SELECT @demo_project_id, 'ASSIGNED', 'IN_PROGRESS', @demo_freelancer_id, 'Freelancer started the demo assignment.'
WHERE NOT EXISTS (
  SELECT 1 FROM project_status_history
  WHERE project_id=@demo_project_id AND from_status='ASSIGNED' AND to_status='IN_PROGRESS'
    AND actor_user_id=@demo_freelancer_id AND note='Freelancer started the demo assignment.'
);

UPDATE projects SET status='SUBMITTED_FOR_REVIEW' WHERE id=@demo_project_id AND status='IN_PROGRESS';
INSERT INTO project_status_history (project_id, from_status, to_status, actor_user_id, note)
SELECT @demo_project_id, 'IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', @demo_freelancer_id, 'Demo delivery submitted for client review.'
WHERE NOT EXISTS (
  SELECT 1 FROM project_status_history
  WHERE project_id=@demo_project_id AND from_status='IN_PROGRESS' AND to_status='SUBMITTED_FOR_REVIEW'
    AND actor_user_id=@demo_freelancer_id AND note='Demo delivery submitted for client review.'
);

UPDATE projects SET status='COMPLETED' WHERE id=@demo_project_id AND status='SUBMITTED_FOR_REVIEW';
INSERT INTO project_status_history (project_id, from_status, to_status, actor_user_id, note)
SELECT @demo_project_id, 'SUBMITTED_FOR_REVIEW', 'COMPLETED', @demo_client_id, 'Demo delivery accepted by the client.'
WHERE NOT EXISTS (
  SELECT 1 FROM project_status_history
  WHERE project_id=@demo_project_id AND from_status='SUBMITTED_FOR_REVIEW' AND to_status='COMPLETED'
    AND actor_user_id=@demo_client_id AND note='Demo delivery accepted by the client.'
);

INSERT IGNORE INTO payments (assignment_project_id, reference, amount, memo)
VALUES (@demo_project_id, '00000000-0000-4000-8000-000000000001', 575.00, 'Synthetic confirmed demo payment');
UPDATE payments SET status='CONFIRMED', decided_by_user_id=@demo_admin_id, decided_at=UTC_TIMESTAMP(6)
WHERE assignment_project_id=@demo_project_id AND reference='00000000-0000-4000-8000-000000000001' AND status='SUBMITTED';

INSERT IGNORE INTO reviews (assignment_project_id, direction, rating, comment)
VALUES
(@demo_project_id, 'CLIENT_TO_FREELANCER', 5, 'Clear communication and a useful evaluation report.'),
(@demo_project_id, 'FREELANCER_TO_CLIENT', 5, 'The client provided focused requirements and timely feedback.');

-- Additional Sri Lankan marketplace accounts and realistic activity.
INSERT INTO users (email, password_hash, role, display_name) VALUES
('nethmi.perera@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Nethmi Perera'),
('kasun.jayawardena@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Kasun Jayawardena'),
('isuru.wickramasinghe@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Isuru Wickramasinghe'),
('dinuka.fernando@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Dinuka Fernando'),
('sachini.ranasinghe@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Sachini Ranasinghe'),
('tharindu.silva@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Tharindu Silva'),
('malsha.gunawardena@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Malsha Gunawardena')
ON DUPLICATE KEY UPDATE status = 'ACTIVE', display_name = VALUES(display_name);

INSERT INTO organizations (name, website) VALUES
('LankaLearn Technologies', 'https://lankalearn.example.test'),
('Serendib Health Analytics', 'https://serendib-health.example.test'),
('Ceylon Commerce Studio', 'https://ceylon-commerce.example.test')
ON DUPLICATE KEY UPDATE website = VALUES(website);

INSERT INTO client_profiles (user_id, organization_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT u.id, o.id, 'LankaLearn Technologies', 'An education technology team building adaptive learning products.', 'Education technology', '11-50', 'Colombo, Sri Lanka', 'NLP, analytics and learning content automation.', 'A product team looking for practical AI partners.'
FROM users u JOIN organizations o ON o.name = 'LankaLearn Technologies'
WHERE u.email = 'nethmi.perera@example.test'
ON DUPLICATE KEY UPDATE organization_id = VALUES(organization_id), company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);

INSERT INTO client_profiles (user_id, organization_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT u.id, o.id, 'Serendib Health Analytics', 'A healthcare analytics initiative focused on safer operational decisions.', 'Health technology', '2-10', 'Kandy, Sri Lanka', 'Data visualisation, forecasting and document intelligence.', 'A small team working on responsible health analytics.'
FROM users u JOIN organizations o ON o.name = 'Serendib Health Analytics'
WHERE u.email = 'kasun.jayawardena@example.test'
ON DUPLICATE KEY UPDATE organization_id = VALUES(organization_id), company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);

INSERT INTO client_profiles (user_id, organization_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT u.id, o.id, 'Ceylon Commerce Studio', 'A digital commerce studio helping local brands sell online.', 'E-commerce', '51-200', 'Galle, Sri Lanka', 'Computer vision, recommendations and customer insights.', 'A growth-minded commerce team partnering with AI specialists.'
FROM users u JOIN organizations o ON o.name = 'Ceylon Commerce Studio'
WHERE u.email = 'isuru.wickramasinghe@example.test'
ON DUPLICATE KEY UPDATE organization_id = VALUES(organization_id), company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);

INSERT INTO freelancer_profiles (user_id, headline, bio, portfolio_url, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Computer vision engineer', 'I build reliable visual inspection and image classification workflows for growing teams.', 'https://dinuka.example.test', 'Asia/Colombo', 48.00, 'AVAILABLE', 'EXPERT', 'English, Sinhala'
FROM users WHERE email = 'dinuka.fernando@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), portfolio_url = VALUES(portfolio_url), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);

INSERT INTO freelancer_profiles (user_id, headline, bio, portfolio_url, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'NLP and automation specialist', 'I turn messy documents and customer conversations into useful, measurable workflows.', 'https://sachini.example.test', 'Asia/Colombo', 42.00, 'AVAILABLE', 'INTERMEDIATE', 'English, Sinhala, Tamil'
FROM users WHERE email = 'sachini.ranasinghe@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), portfolio_url = VALUES(portfolio_url), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);

INSERT INTO freelancer_profiles (user_id, headline, bio, portfolio_url, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Data analytics and forecasting consultant', 'I create decision-ready dashboards, forecasts and clear analytical stories.', 'https://tharindu.example.test', 'Asia/Colombo', 36.00, 'LIMITED', 'EXPERT', 'English, Sinhala'
FROM users WHERE email = 'tharindu.silva@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), portfolio_url = VALUES(portfolio_url), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);

INSERT INTO freelancer_profiles (user_id, headline, bio, portfolio_url, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Generative AI product designer', 'I design prompt systems, retrieval workflows and evaluation plans that teams can operate confidently.', 'https://malsha.example.test', 'Asia/Colombo', 55.00, 'AVAILABLE', 'INTERMEDIATE', 'English, Sinhala'
FROM users WHERE email = 'malsha.gunawardena@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), portfolio_url = VALUES(portfolio_url), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);

INSERT IGNORE INTO freelancer_services (freelancer_id, service_id)
SELECT u.id, s.id FROM users u CROSS JOIN ai_services s
WHERE u.email IN ('dinuka.fernando@example.test', 'sachini.ranasinghe@example.test', 'tharindu.silva@example.test', 'malsha.gunawardena@example.test')
AND ((u.email = 'dinuka.fernando@example.test' AND s.name IN ('Computer Vision', 'Deep Learning'))
 OR (u.email = 'sachini.ranasinghe@example.test' AND s.name IN ('Natural Language Processing', 'Generative AI'))
 OR (u.email = 'tharindu.silva@example.test' AND s.name IN ('Data Analytics', 'Machine Learning'))
 OR (u.email = 'malsha.gunawardena@example.test' AND s.name IN ('Generative AI', 'Natural Language Processing')));

INSERT IGNORE INTO freelancer_skills (freelancer_id, skill_id, proficiency)
SELECT u.id, s.id,
  CASE WHEN s.name IN ('Python', 'Model Evaluation', 'Prompt Engineering') THEN 'ADVANCED' ELSE 'INTERMEDIATE' END
FROM users u CROSS JOIN ai_skills s
WHERE u.email IN ('dinuka.fernando@example.test', 'sachini.ranasinghe@example.test', 'tharindu.silva@example.test', 'malsha.gunawardena@example.test')
AND s.name IN ('Python', 'SQL', 'Model Evaluation', 'Prompt Engineering', 'Computer Vision', 'Data Visualisation');

INSERT INTO gigs (freelancer_id, service_id, title, slug, description, delivery_days, starting_price, status)
SELECT u.id, s.id, g.title, g.slug, g.description, g.delivery_days, g.starting_price, 'PUBLISHED'
FROM (
  SELECT 'dinuka.fernando@example.test' email, 'Computer Vision' service_name, 'I will build an image classification prototype' title, 'dinuka-image-classification' slug, 'A practical image classification prototype with dataset checks, baseline metrics and a clear handoff.' description, 10 delivery_days, 320.00 starting_price
  UNION ALL SELECT 'sachini.ranasinghe@example.test', 'Natural Language Processing', 'I will automate document extraction with NLP', 'sachini-document-nlp', 'Extract structured information from recurring documents with validation examples and an implementation plan.', 8, 280.00
  UNION ALL SELECT 'tharindu.silva@example.test', 'Data Analytics', 'I will create an executive AI analytics dashboard', 'tharindu-ai-dashboard', 'A focused dashboard with clean metrics, trend views and an explanation of the decisions each chart supports.', 7, 220.00
  UNION ALL SELECT 'malsha.gunawardena@example.test', 'Generative AI', 'I will design and evaluate your RAG prompt workflow', 'malsha-rag-prompt-workflow', 'A retrieval-augmented prompt workflow with test cases, evaluation criteria and practical iteration guidance.', 12, 400.00
) g
JOIN users u ON u.email = g.email
JOIN ai_services s ON s.name = g.service_name
ON DUPLICATE KEY UPDATE status = 'PUBLISHED', description = VALUES(description), starting_price = VALUES(starting_price);

INSERT INTO projects (client_id, service_id, title, description, budget_min, budget_max, target_date, status, published_at)
SELECT u.id, s.id, p.title, p.description, p.budget_min, p.budget_max, DATE_ADD(CURRENT_DATE, INTERVAL p.days DAY), 'OPEN', UTC_TIMESTAMP(6)
FROM (
  SELECT 'nethmi.perera@example.test' email, 'Natural Language Processing' service_name, 'Build a Sinhala learning-content classifier' title, 'Classify learning questions by topic and difficulty, with a transparent evaluation set for educators.' description, 600.00 budget_min, 1100.00 budget_max, 28 days
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'Data Analytics', 'Forecast clinic appointment demand', 'Create a useful weekly demand forecast with an explanation of assumptions and a simple monitoring view.', 450.00, 850.00, 24
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'Computer Vision', 'Improve product image quality checks', 'Detect low-quality product images and provide actionable feedback before listings are published.', 700.00, 1400.00, 35
  UNION ALL SELECT 'nethmi.perera@example.test', 'Generative AI', 'Evaluate an AI tutor response assistant', 'Design a test set and evaluation workflow for helpfulness, factuality and safe responses.', 500.00, 950.00, 21
) p
JOIN users u ON u.email = p.email
JOIN ai_services s ON s.name = p.service_name
WHERE NOT EXISTS (SELECT 1 FROM projects existing WHERE existing.title = p.title);

INSERT IGNORE INTO project_requirements (project_id, requirement_text)
SELECT p.id, r.requirement_text
FROM projects p
JOIN (
  SELECT 'Build a Sinhala learning-content classifier' title, 'Include Sinhala and English examples with a reviewable confusion matrix.' requirement_text
  UNION ALL SELECT 'Forecast clinic appointment demand', 'Explain seasonality and provide a handoff note for non-technical staff.'
  UNION ALL SELECT 'Improve product image quality checks', 'Return clear reasons when an image fails the quality threshold.'
  UNION ALL SELECT 'Evaluate an AI tutor response assistant', 'Include a small human-reviewed benchmark and repeatable scoring notes.'
) r ON r.title = p.title;

INSERT INTO proposals (project_id, freelancer_id, cover_note, bid_amount, estimated_days, status)
SELECT p.id, u.id, pr.cover_note, pr.bid_amount, pr.estimated_days, 'SUBMITTED'
FROM (
  SELECT 'Build a Sinhala learning-content classifier' title, 'sachini.ranasinghe@example.test' email, 'I can create a practical multilingual classification workflow with an educator-friendly evaluation report.' cover_note, 820.00 bid_amount, 18 estimated_days
  UNION ALL SELECT 'Forecast clinic appointment demand', 'tharindu.silva@example.test', 'I will deliver a transparent forecast, monitoring view and clear explanation of assumptions.', 620.00, 15
  UNION ALL SELECT 'Improve product image quality checks', 'dinuka.fernando@example.test', 'I will build a visual quality baseline and document the feedback categories your team can act on.', 980.00, 22
  UNION ALL SELECT 'Evaluate an AI tutor response assistant', 'malsha.gunawardena@example.test', 'I will design a repeatable RAG evaluation set covering quality, factuality and safety.', 760.00, 16
) pr
JOIN projects p ON p.title = pr.title
JOIN users u ON u.email = pr.email
WHERE NOT EXISTS (SELECT 1 FROM proposals existing WHERE existing.project_id = p.id AND existing.freelancer_id = u.id);

-- Expand the disposable demo dataset so reports and workflow screens have depth.
INSERT INTO ai_services (name, description) VALUES
('AI Safety Evaluation', 'Safety, robustness and policy evaluation for AI systems.'),
('Recommendation Systems', 'Personalisation, ranking and recommendation workflows.'),
('Speech and Audio AI', 'Speech recognition, transcription and audio intelligence.'),
('MLOps and Deployment', 'Monitoring, packaging and production AI operations.')
ON DUPLICATE KEY UPDATE description = VALUES(description), is_active = TRUE;

INSERT INTO ai_skills (name, description) VALUES
('TensorFlow', 'Neural network development and experimentation.'),
('PyTorch', 'Deep learning development and model training.'),
('Data Cleaning', 'Reliable preparation and validation of source data.'),
('MLOps', 'Deployment, monitoring and reproducible model operations.')
ON DUPLICATE KEY UPDATE description = VALUES(description), is_active = TRUE;

INSERT INTO users (email, password_hash, role, display_name) VALUES
('dilshan.karunaratne@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Dilshan Karunaratne'),
('anjali.de_silva@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Anjali de Silva'),
('ravindu.herath@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Ravindu Herath'),
('yashoda.mendis@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Yashoda Mendis'),
('sulochana.rajapaksha@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Sulochana Rajapaksha'),
('mihiri.abadde@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'CLIENT', 'Mihiri Abeydeera'),
('chamod.perera@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Chamod Perera'),
('hashini.bandara@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Hashini Bandara'),
('sahan.ratnayake@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Sahan Ratnayake'),
('nuwan.amarasinghe@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Nuwan Amarasinghe'),
('fathima.nazeer@example.test', '$2y$12$yzPuUtLQz2kuSCeLmFVIMOCTJ3vzqp3hsnXL5YliSKshZdoufwgwG', 'FREELANCER', 'Fathima Nazeer')
ON DUPLICATE KEY UPDATE status = 'ACTIVE', display_name = VALUES(display_name);

INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Kandyan Digital Health', 'A digital health product team exploring responsible automation.', 'Health technology', '11-50', 'Kandy, Sri Lanka', 'Safety evaluation and analytics.', 'A practical team building useful health tools.'
FROM users WHERE email = 'dilshan.karunaratne@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);
INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Ruhunu Retail Group', 'A southern retail group modernising its customer experience.', 'Retail', '51-200', 'Matara, Sri Lanka', 'Recommendations and computer vision.', 'A customer-first commerce organization.'
FROM users WHERE email = 'anjali.de_silva@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);
INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Uva Agri Insights', 'An agriculture initiative using data to support local growers.', 'Agriculture technology', '2-10', 'Badulla, Sri Lanka', 'Forecasting and image analysis.', 'A small team working close to local communities.'
FROM users WHERE email = 'ravindu.herath@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);
INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Lighthouse Media Labs', 'A Colombo media team building multilingual content products.', 'Media technology', '11-50', 'Colombo, Sri Lanka', 'Speech, NLP and AI safety.', 'A creative team seeking measurable AI workflows.'
FROM users WHERE email = 'yashoda.mendis@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);
INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Rajapaksha Mobility', 'A mobility startup improving route planning for local transport.', 'Mobility technology', '11-50', 'Negombo, Sri Lanka', 'Forecasting and recommendation systems.', 'A growing product team with a local-first mission.'
FROM users WHERE email = 'sulochana.rajapaksha@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);
INSERT INTO client_profiles (user_id, company_name, company_description, industry, company_size, location, hiring_needs, bio)
SELECT id, 'Abeydeera Foods', 'A food brand investing in demand planning and quality assurance.', 'Food technology', '2-10', 'Kurunegala, Sri Lanka', 'Analytics and visual inspection.', 'A hands-on team improving everyday operations.'
FROM users WHERE email = 'mihiri.abadde@example.test'
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), company_description = VALUES(company_description), industry = VALUES(industry), company_size = VALUES(company_size), location = VALUES(location), hiring_needs = VALUES(hiring_needs), bio = VALUES(bio);

INSERT INTO freelancer_profiles (user_id, headline, bio, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'MLOps and deployment engineer', 'I make AI systems reproducible, observable and ready for responsible deployment.', 'Asia/Colombo', 58.00, 'AVAILABLE', 'EXPERT', 'English, Sinhala'
FROM users WHERE email = 'chamod.perera@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);
INSERT INTO freelancer_profiles (user_id, headline, bio, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'AI safety and evaluation researcher', 'I design practical safety benchmarks and evaluation plans for language and generative systems.', 'Asia/Colombo', 52.00, 'AVAILABLE', 'EXPERT', 'English, Sinhala'
FROM users WHERE email = 'hashini.bandara@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);
INSERT INTO freelancer_profiles (user_id, headline, bio, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Speech and recommendation specialist', 'I build focused audio and ranking prototypes with clear validation and handoff documentation.', 'Asia/Colombo', 44.00, 'LIMITED', 'INTERMEDIATE', 'English, Sinhala, Tamil'
FROM users WHERE email = 'sahan.ratnayake@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);
INSERT INTO freelancer_profiles (user_id, headline, bio, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Recommendation systems engineer', 'I build ranking and recommendation prototypes with measurable offline evaluation.', 'Asia/Colombo', 46.00, 'AVAILABLE', 'INTERMEDIATE', 'English, Sinhala'
FROM users WHERE email = 'nuwan.amarasinghe@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);
INSERT INTO freelancer_profiles (user_id, headline, bio, timezone, hourly_rate, availability, experience_level, languages)
SELECT id, 'Data quality and analytics specialist', 'I clean, validate and communicate data so teams can make confident decisions.', 'Asia/Colombo', 34.00, 'AVAILABLE', 'INTERMEDIATE', 'English, Sinhala, Tamil'
FROM users WHERE email = 'fathima.nazeer@example.test'
ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), timezone = VALUES(timezone), hourly_rate = VALUES(hourly_rate), availability = VALUES(availability), experience_level = VALUES(experience_level), languages = VALUES(languages);

INSERT IGNORE INTO freelancer_services (freelancer_id, service_id)
SELECT u.id, s.id FROM users u CROSS JOIN ai_services s
WHERE u.email = 'chamod.perera@example.test' AND s.name IN ('MLOps and Deployment', 'Machine Learning');
INSERT IGNORE INTO freelancer_services (freelancer_id, service_id)
SELECT u.id, s.id FROM users u CROSS JOIN ai_services s
WHERE u.email = 'hashini.bandara@example.test' AND s.name IN ('AI Safety Evaluation', 'Generative AI');
INSERT IGNORE INTO freelancer_services (freelancer_id, service_id)
SELECT u.id, s.id FROM users u CROSS JOIN ai_services s
WHERE u.email = 'sahan.ratnayake@example.test' AND s.name IN ('Speech and Audio AI', 'Recommendation Systems');

INSERT IGNORE INTO freelancer_skills (freelancer_id, skill_id, proficiency)
SELECT u.id, s.id, 'ADVANCED' FROM users u CROSS JOIN ai_skills s
WHERE u.email IN ('chamod.perera@example.test', 'hashini.bandara@example.test', 'sahan.ratnayake@example.test')
AND s.name IN ('Python', 'SQL', 'TensorFlow', 'PyTorch', 'Data Cleaning', 'MLOps');

INSERT INTO freelancer_portfolio_items (freelancer_id, title, description, service_id)
SELECT u.id, 'Production AI monitoring starter', 'A practical monitoring template for model quality, latency and data drift.', s.id
FROM users u JOIN ai_services s ON s.name = 'MLOps and Deployment'
WHERE u.email = 'chamod.perera@example.test'
AND NOT EXISTS (SELECT 1 FROM freelancer_portfolio_items x WHERE x.freelancer_id=u.id AND x.title='Production AI monitoring starter');
INSERT INTO freelancer_portfolio_items (freelancer_id, title, description, service_id)
SELECT u.id, 'Safety evaluation benchmark', 'A reviewable benchmark structure for testing helpfulness, factuality and unsafe outputs.', s.id
FROM users u JOIN ai_services s ON s.name = 'AI Safety Evaluation'
WHERE u.email = 'hashini.bandara@example.test'
AND NOT EXISTS (SELECT 1 FROM freelancer_portfolio_items x WHERE x.freelancer_id=u.id AND x.title='Safety evaluation benchmark');
INSERT INTO freelancer_portfolio_items (freelancer_id, title, description, service_id)
SELECT u.id, p.title, p.description, s.id
FROM (
  SELECT 'dinuka.fernando@example.test' email, 'Visual inspection classifier' title, 'An image inspection prototype with labelled examples, error analysis and a concise validation report.' description, 'Computer Vision' service_name
  UNION ALL SELECT 'sachini.ranasinghe@example.test', 'Sinhala support intent model', 'A multilingual intent classification experiment with annotation guidance, baseline metrics and review notes.', 'Natural Language Processing'
  UNION ALL SELECT 'tharindu.silva@example.test', 'Forecasting dashboard prototype', 'A forecasting dashboard prototype with data quality checks, comparison baselines and decision-focused charts.', 'Data Analytics'
  UNION ALL SELECT 'malsha.gunawardena@example.test', 'Retrieval assistant evaluation', 'A retrieval-augmented assistant evaluation set covering grounding, citation quality and response usefulness.', 'Generative AI'
  UNION ALL SELECT 'chamod.perera@example.test', 'Deployment readiness checklist', 'A practical deployment checklist covering packaging, monitoring signals, rollback notes and handoff ownership.', 'MLOps and Deployment'
  UNION ALL SELECT 'hashini.bandara@example.test', 'Red-team prompt test set', 'A structured red-team test set for unsafe requests, factuality checks and repeatable safety scoring.', 'AI Safety Evaluation'
  UNION ALL SELECT 'sahan.ratnayake@example.test', 'Speech transcription benchmark', 'A speech transcription benchmark with Sinhala samples, word error analysis and reproducible evaluation notes.', 'Speech and Audio AI'
  UNION ALL SELECT 'nuwan.amarasinghe@example.test', 'Recommendation ranking experiment', 'A recommendation ranking experiment with offline metrics, cold-start cases and practical iteration guidance.', 'Recommendation Systems'
) p
JOIN users u ON u.email = p.email
JOIN ai_services s ON s.name = p.service_name
WHERE NOT EXISTS (
  SELECT 1 FROM freelancer_portfolio_items x
  WHERE x.freelancer_id = u.id AND x.title = p.title
);

INSERT INTO gigs (freelancer_id, service_id, title, slug, description, delivery_days, starting_price, status)
SELECT u.id, s.id, g.title, g.slug, g.description, g.delivery_days, g.starting_price, 'PUBLISHED'
FROM (
  SELECT 'chamod.perera@example.test' email, 'MLOps and Deployment' service_name, 'I will prepare your AI model for reliable deployment' title, 'chamod-ai-deployment' slug, 'Package an AI workflow with deployment notes, monitoring checks and a practical handoff.' description, 14 delivery_days, 480.00 starting_price
  UNION ALL SELECT 'hashini.bandara@example.test', 'AI Safety Evaluation', 'I will create an AI safety evaluation benchmark', 'hashini-ai-safety-benchmark', 'Build a focused benchmark for safety, factuality and quality with repeatable review guidance.', 10, 360.00
  UNION ALL SELECT 'sahan.ratnayake@example.test', 'Speech and Audio AI', 'I will prototype a speech transcription workflow', 'sahan-speech-transcription', 'Create a speech-to-text prototype with sample evaluation and clear accuracy notes.', 9, 300.00
  UNION ALL SELECT 'dinuka.fernando@example.test', 'Deep Learning', 'I will fine-tune a visual deep learning model', 'dinuka-visual-deep-learning', 'Fine-tune a visual model with baseline comparisons, validation notes and deployment guidance.', 15, 520.00
  UNION ALL SELECT 'sachini.ranasinghe@example.test', 'Generative AI', 'I will build a multilingual prompt evaluation set', 'sachini-multilingual-prompt-eval', 'Create a multilingual prompt test set with scoring criteria and practical iteration notes.', 11, 340.00
) g
JOIN users u ON u.email = g.email
JOIN ai_services s ON s.name = g.service_name
ON DUPLICATE KEY UPDATE status='PUBLISHED', description=VALUES(description), starting_price=VALUES(starting_price);

INSERT INTO gig_packages (gig_id,package_code,name,description,price,delivery_days,revisions,sort_order)
SELECT g.id,'BASIC','Starter','A focused first delivery with a concise handoff.',g.starting_price,g.delivery_days,1,1
FROM gigs g WHERE NOT EXISTS (SELECT 1 FROM gig_packages p WHERE p.gig_id=g.id AND p.package_code='BASIC');
INSERT INTO gig_packages (gig_id,package_code,name,description,price,delivery_days,revisions,sort_order)
SELECT g.id,'STANDARD','Growth','A fuller implementation with validation notes.',ROUND(g.starting_price * 2.1,2),g.delivery_days + 5,2,2
FROM gigs g WHERE NOT EXISTS (SELECT 1 FROM gig_packages p WHERE p.gig_id=g.id AND p.package_code='STANDARD');
INSERT INTO gig_packages (gig_id,package_code,name,description,price,delivery_days,revisions,sort_order)
SELECT g.id,'PREMIUM','Scale','A complete workflow with iteration recommendations.',ROUND(g.starting_price * 3.6,2),g.delivery_days + 10,3,3
FROM gigs g WHERE NOT EXISTS (SELECT 1 FROM gig_packages p WHERE p.gig_id=g.id AND p.package_code='PREMIUM');

DROP PROCEDURE IF EXISTS seed_demo_expansion;
DELIMITER $$
CREATE PROCEDURE seed_demo_expansion()
BEGIN
  DECLARE i INT DEFAULT 1;
  DECLARE v_client BIGINT UNSIGNED;
  DECLARE v_freelancer BIGINT UNSIGNED;
  DECLARE v_service BIGINT UNSIGNED;
  DECLARE v_skill BIGINT UNSIGNED;
  DECLARE v_project BIGINT UNSIGNED;
  DECLARE v_proposal BIGINT UNSIGNED;
  DECLARE v_admin BIGINT UNSIGNED;
  DECLARE v_title VARCHAR(120);
  DECLARE v_reference CHAR(36);
  DECLARE v_project_date DATETIME(6);

  SELECT id INTO v_admin FROM users WHERE role='ADMIN' ORDER BY id LIMIT 1;
  WHILE i <= 9 DO
    SET v_title = CONCAT('Sri Lankan workflow demonstration ', i);
    IF NOT EXISTS (SELECT 1 FROM projects WHERE title = v_title) THEN
      SELECT id INTO v_client FROM users WHERE role='CLIENT' ORDER BY id LIMIT i, 1;
      SELECT id INTO v_freelancer FROM users WHERE role='FREELANCER' ORDER BY id LIMIT i, 1;
      SELECT id INTO v_service FROM ai_services ORDER BY id LIMIT i, 1;
      SELECT id INTO v_skill FROM ai_skills ORDER BY id LIMIT i, 1;
      SET v_project_date = CASE
        WHEN i <= 3 THEN DATE_ADD('2026-09-05 09:00:00', INTERVAL i DAY)
        WHEN i <= 6 THEN DATE_ADD('2026-10-05 09:00:00', INTERVAL (i - 3) DAY)
        ELSE DATE_ADD('2026-11-05 09:00:00', INTERVAL (i - 6) DAY)
      END;
      INSERT INTO projects(client_id,service_id,title,description,budget_min,budget_max,target_date,status,published_at)
        VALUES(v_client,v_service,v_title,CONCAT('Synthetic but realistic workflow for ', i, ' with documented requirements and a complete delivery trail.'),300.00 + i * 25,700.00 + i * 40,DATE_ADD(CURRENT_DATE, INTERVAL (14 + i) DAY),'OPEN',UTC_TIMESTAMP(6));
      SET v_project = LAST_INSERT_ID();
      UPDATE projects SET created_at=v_project_date, updated_at=v_project_date, published_at=v_project_date WHERE id=v_project;
      INSERT INTO project_requirements(project_id,requirement_text) VALUES(v_project,CONCAT('Provide a reviewable handoff and outcome summary for workflow ',i,'.'));
      INSERT INTO project_skills(project_id,skill_id) VALUES(v_project,v_skill);
      INSERT INTO proposals(project_id,freelancer_id,cover_note,bid_amount,estimated_days,status)
        VALUES(v_project,v_freelancer,CONCAT('I can deliver workflow ',i,' with clear milestones, validation and documentation.'),450.00 + i * 20,10 + i,'SUBMITTED');
      SET v_proposal = LAST_INSERT_ID();
      UPDATE proposals SET created_at=DATE_ADD(v_project_date, INTERVAL 1 DAY), updated_at=DATE_ADD(v_project_date, INTERVAL 1 DAY) WHERE id=v_proposal;
      UPDATE proposals SET status='ACCEPTED' WHERE id=v_proposal;
      INSERT INTO assignments(project_id,accepted_proposal_id,assigned_at) VALUES(v_project,v_proposal,DATE_ADD(v_project_date, INTERVAL 2 DAY));
      UPDATE projects SET status = CASE WHEN i = 9 THEN 'IN_PROGRESS' ELSE 'COMPLETED' END, updated_at=DATE_ADD(v_project_date, INTERVAL 4 DAY) WHERE id=v_project;
      IF i < 9 THEN
        INSERT INTO payments(assignment_project_id,reference,amount,memo,status,created_at,decided_by_user_id,decided_at)
          VALUES(v_project,UUID(),450.00 + i * 20,CONCAT('Synthetic confirmed payment ',i),'CONFIRMED',DATE_ADD(v_project_date, INTERVAL 3 DAY),v_admin,DATE_ADD(v_project_date, INTERVAL 4 DAY));
      ELSE
        INSERT INTO payments(assignment_project_id,reference,amount,memo,status,created_at)
          VALUES(v_project,UUID(),450.00 + i * 20,'Synthetic pending payment','SUBMITTED',DATE_ADD(v_project_date, INTERVAL 3 DAY));
      END IF;
      IF i < 9 THEN
        INSERT INTO reviews(assignment_project_id,direction,rating,comment) VALUES
          (v_project,'CLIENT_TO_FREELANCER',4 + MOD(i,2),CONCAT('Reliable delivery and thoughtful communication on workflow ',i,'.')),
          (v_project,'FREELANCER_TO_CLIENT',4 + MOD(i,2),CONCAT('Clear requirements and useful feedback on workflow ',i,'.'));
      END IF;
      INSERT INTO disputes(assignment_project_id,opened_by_user_id,subject,description,status)
        VALUES(v_project,v_client,CONCAT('Synthetic review queue item ',i),CONCAT('Synthetic dispute for demonstrating administrative review workflow ',i,'.'),'OPEN');
    END IF;
    SET i = i + 1;
  END WHILE;

  SET i = 1;
  WHILE i <= 10 DO
    IF NOT EXISTS (SELECT 1 FROM gig_orders WHERE requirements = CONCAT('Synthetic gig order ',i)) THEN
      SELECT id INTO v_client FROM users WHERE role='CLIENT' ORDER BY id LIMIT i, 1;
      SELECT g.id, g.freelancer_id INTO v_project, v_freelancer FROM gigs g WHERE g.status='PUBLISHED' ORDER BY g.id LIMIT 1;
      INSERT INTO gig_orders(gig_id,package_id,client_id,freelancer_id,requirements,agreed_price,delivery_days,status)
        SELECT v_project,gp.id,v_client,v_freelancer,CONCAT('Synthetic gig order ',i),gp.price,gp.delivery_days,'COMPLETED'
        FROM gig_packages gp WHERE gp.gig_id=v_project AND gp.package_code='BASIC' LIMIT 1;
    END IF;
    SET i = i + 1;
  END WHILE;
END$$
DELIMITER ;
CALL seed_demo_expansion();
DROP PROCEDURE IF EXISTS seed_demo_expansion;

-- Repair only the deterministic synthetic workflow rows created above.
UPDATE proposals pr
JOIN assignments a ON a.accepted_proposal_id = pr.id AND a.project_id = pr.project_id
JOIN projects p ON p.id = a.project_id
SET pr.status = 'ACCEPTED'
WHERE p.title LIKE 'Sri Lankan workflow demonstration %';

UPDATE projects
SET created_at = CASE
    WHEN CAST(SUBSTRING_INDEX(title, ' ', -1) AS UNSIGNED) <= 3 THEN DATE_ADD('2026-09-05 09:00:00', INTERVAL (CAST(SUBSTRING_INDEX(title, ' ', -1) AS UNSIGNED)) DAY)
    WHEN CAST(SUBSTRING_INDEX(title, ' ', -1) AS UNSIGNED) <= 6 THEN DATE_ADD('2026-10-05 09:00:00', INTERVAL (CAST(SUBSTRING_INDEX(title, ' ', -1) AS UNSIGNED) - 3) DAY)
    ELSE DATE_ADD('2026-11-05 09:00:00', INTERVAL (CAST(SUBSTRING_INDEX(title, ' ', -1) AS UNSIGNED) - 6) DAY)
  END,
  published_at = created_at,
  updated_at = DATE_ADD(created_at, INTERVAL 4 DAY)
WHERE title LIKE 'Sri Lankan workflow demonstration %';

UPDATE proposals pr
JOIN projects p ON p.id = pr.project_id
SET pr.created_at = DATE_ADD(p.created_at, INTERVAL 1 DAY),
    pr.updated_at = DATE_ADD(p.created_at, INTERVAL 1 DAY)
WHERE p.title LIKE 'Sri Lankan workflow demonstration %';

UPDATE assignments a
JOIN projects p ON p.id = a.project_id
SET a.assigned_at = DATE_ADD(p.created_at, INTERVAL 2 DAY)
WHERE p.title LIKE 'Sri Lankan workflow demonstration %';

INSERT INTO disputes (assignment_project_id, opened_by_user_id, subject, description, status)
SELECT a.project_id, p.client_id, CONCAT('Synthetic follow-up dispute ', x.n), 'Synthetic open dispute record for testing the admin queue.', 'OPEN'
FROM (SELECT 1 n UNION ALL SELECT 2) x
JOIN assignments a ON a.project_id = x.n
JOIN projects p ON p.id = a.project_id
WHERE NOT EXISTS (SELECT 1 FROM disputes d WHERE d.subject = CONCAT('Synthetic follow-up dispute ', x.n));

-- Messaging sample data (migration 004) -------------------------------------
-- 11 private client<->freelancer conversations with 41 messages. Demonstrates
-- read receipts and unread badges for the coursework walkthrough. Insert-only
-- and idempotent: re-running adds nothing.

INSERT IGNORE INTO conversations (client_id, freelancer_id, created_at, updated_at)
SELECT c.id, f.id, v.created_at, v.updated_at
FROM (
  SELECT 'demo.client@example.test' client_email, 'demo.freelancer@example.test' freelancer_email, '2026-11-20 09:15:00' created_at, '2026-11-24 11:05:00' updated_at
  UNION ALL SELECT 'nethmi.perera@example.test', 'demo.freelancer@example.test', '2026-11-22 14:30:00', '2026-11-27 10:40:00'
  UNION ALL SELECT 'demo.client@example.test', 'sachini.ranasinghe@example.test', '2026-11-23 08:45:00', '2026-11-26 16:40:00'
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'dinuka.fernando@example.test', '2026-11-21 10:10:00', '2026-11-25 15:20:00'
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'tharindu.silva@example.test', '2026-11-22 09:05:00', '2026-11-25 11:45:00'
  UNION ALL SELECT 'dilshan.karunaratne@example.test', 'malsha.gunawardena@example.test', '2026-11-23 13:40:00', '2026-11-26 09:30:00'
  UNION ALL SELECT 'anjali.de_silva@example.test', 'chamod.perera@example.test', '2026-11-24 08:20:00', '2026-11-26 14:10:00'
  UNION ALL SELECT 'ravindu.herath@example.test', 'hashini.bandara@example.test', '2026-11-24 16:05:00', '2026-11-27 09:15:00'
  UNION ALL SELECT 'yashoda.mendis@example.test', 'sahan.ratnayake@example.test', '2026-11-25 11:30:00', '2026-11-27 15:05:00'
  UNION ALL SELECT 'sulochana.rajapaksha@example.test', 'nuwan.amarasinghe@example.test', '2026-11-26 10:00:00', '2026-11-28 08:40:00'
  UNION ALL SELECT 'mihiri.abadde@example.test', 'fathima.nazeer@example.test', '2026-11-27 09:45:00', '2026-11-28 16:25:00'
) v
JOIN users c ON c.email = v.client_email
JOIN users f ON f.email = v.freelancer_email;

INSERT INTO messages (conversation_id, sender_id, body, read_at, created_at)
SELECT cv.id, u.id, m.body, m.read_at, m.created_at
FROM (
  -- 1: Demo Client <-> Demo Freelancer
  SELECT 'demo.client@example.test' client_email, 'demo.freelancer@example.test' freelancer_email, 'demo.client@example.test' sender_email, 'Hello! I reviewed your evaluation workflow gig and would like to discuss a classifier audit for our team.' body, '2026-11-20 09:40:00' read_at, '2026-11-20 09:15:00' created_at
  UNION ALL SELECT 'demo.client@example.test', 'demo.freelancer@example.test', 'demo.freelancer@example.test', 'Thanks for reaching out. I can benchmark the classifier against your labelled set and report per-class precision, recall and calibration.', '2026-11-20 10:05:00', '2026-11-20 10:02:00'
  UNION ALL SELECT 'demo.client@example.test', 'demo.freelancer@example.test', 'demo.client@example.test', 'That sounds right. We can share 2,000 labelled examples and a short brief covering the current baseline.', '2026-11-21 09:10:00', '2026-11-21 08:40:00'
  UNION ALL SELECT 'demo.client@example.test', 'demo.freelancer@example.test', 'demo.freelancer@example.test', 'Perfect. I will prepare a short plan with milestones and send it through this conversation before we start.', NULL, '2026-11-24 11:05:00'
  -- 2: Nethmi Perera <-> Demo Freelancer
  UNION ALL SELECT 'nethmi.perera@example.test', 'demo.freelancer@example.test', 'demo.freelancer@example.test', 'Hi Nethmi, I have added the retrieval evaluation notes to the shared brief for your review.', '2026-11-26 09:30:00', '2026-11-26 09:00:00'
  UNION ALL SELECT 'nethmi.perera@example.test', 'demo.freelancer@example.test', 'nethmi.perera@example.test', 'Thanks. Could you also include a short section on citation quality before Friday?', '2026-11-27 10:25:00', '2026-11-27 10:20:00'
  UNION ALL SELECT 'nethmi.perera@example.test', 'demo.freelancer@example.test', 'demo.freelancer@example.test', 'I can add that. I will send the revised brief on Thursday.', '2026-11-27 10:32:00', '2026-11-27 10:30:00'
  UNION ALL SELECT 'nethmi.perera@example.test', 'demo.freelancer@example.test', 'nethmi.perera@example.test', 'Perfect, Thursday works. Please flag any assumptions in the rubric.', NULL, '2026-11-27 10:40:00'
  -- 3: Demo Client <-> Sachini Ranasinghe
  UNION ALL SELECT 'demo.client@example.test', 'sachini.ranasinghe@example.test', 'demo.client@example.test', 'Hello Sachini, are you available to review a Sinhala intent model next week?', '2026-11-26 15:20:00', '2026-11-26 15:00:00'
  UNION ALL SELECT 'demo.client@example.test', 'sachini.ranasinghe@example.test', 'sachini.ranasinghe@example.test', 'Yes, I have capacity from Monday. Send the annotation guide and I will confirm the scope.', '2026-11-26 15:50:00', '2026-11-26 15:45:00'
  UNION ALL SELECT 'demo.client@example.test', 'sachini.ranasinghe@example.test', 'demo.client@example.test', 'Thanks, I will send the annotation guide today.', '2026-11-26 16:20:00', '2026-11-26 16:15:00'
  UNION ALL SELECT 'demo.client@example.test', 'sachini.ranasinghe@example.test', 'sachini.ranasinghe@example.test', 'Received. I will review it and share a short scope note before Monday.', NULL, '2026-11-26 16:40:00'
  -- 4: Kasun Jayawardena <-> Dinuka Fernando
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'dinuka.fernando@example.test', 'kasun.jayawardena@example.test', 'Hi Dinuka, we need help forecasting clinic appointment demand for the next quarter.', '2026-11-21 10:40:00', '2026-11-21 10:10:00'
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'dinuka.fernando@example.test', 'dinuka.fernando@example.test', 'Happy to help. Do you have at least two years of weekly appointment history?', '2026-11-21 11:15:00', '2026-11-21 11:05:00'
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'dinuka.fernando@example.test', 'kasun.jayawardena@example.test', 'Yes, about three years, exported as CSV with holiday markers.', '2026-11-25 15:10:00', '2026-11-25 15:00:00'
  UNION ALL SELECT 'kasun.jayawardena@example.test', 'dinuka.fernando@example.test', 'dinuka.fernando@example.test', 'That works. I will propose a baseline and a simple monitoring view by Wednesday.', NULL, '2026-11-25 15:20:00'
  -- 5: Isuru Wickramasinghe <-> Tharindu Silva
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'tharindu.silva@example.test', 'isuru.wickramasinghe@example.test', 'We are getting too many low-quality product photos in our listings.', '2026-11-22 09:35:00', '2026-11-22 09:05:00'
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'tharindu.silva@example.test', 'tharindu.silva@example.test', 'I can build a quality check that flags blur, glare and poor framing.', '2026-11-22 10:10:00', '2026-11-22 10:00:00'
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'tharindu.silva@example.test', 'isuru.wickramasinghe@example.test', 'That sounds ideal. Can it return a short reason for each rejection?', '2026-11-25 11:30:00', '2026-11-25 11:20:00'
  UNION ALL SELECT 'isuru.wickramasinghe@example.test', 'tharindu.silva@example.test', 'tharindu.silva@example.test', 'Yes, each flag will include a reason code and a confidence score.', NULL, '2026-11-25 11:45:00'
  -- 6: Dilshan Karunaratne <-> Malsha Gunawardena
  UNION ALL SELECT 'dilshan.karunaratne@example.test', 'malsha.gunawardena@example.test', 'dilshan.karunaratne@example.test', 'Malsha, do you have experience with Sinhala customer-support transcripts?', '2026-11-23 14:10:00', '2026-11-23 13:40:00'
  UNION ALL SELECT 'dilshan.karunaratne@example.test', 'malsha.gunawardena@example.test', 'malsha.gunawardena@example.test', 'Yes, I have annotated about 5,000 support conversations in Sinhala and English.', '2026-11-23 15:00:00', '2026-11-23 14:50:00'
  UNION ALL SELECT 'dilshan.karunaratne@example.test', 'malsha.gunawardena@example.test', 'dilshan.karunaratne@example.test', 'Great. Could you share a short sample of your annotation guidelines?', NULL, '2026-11-26 09:30:00'
  -- 7: Anjali de Silva <-> Chamod Perera
  UNION ALL SELECT 'anjali.de_silva@example.test', 'chamod.perera@example.test', 'anjali.de_silva@example.test', 'We are evaluating an AI tutor and need help designing a test set.', '2026-11-24 08:50:00', '2026-11-24 08:20:00'
  UNION ALL SELECT 'anjali.de_silva@example.test', 'chamod.perera@example.test', 'chamod.perera@example.test', 'I can cover helpfulness, factuality and safe-response checks.', '2026-11-24 09:25:00', '2026-11-24 09:15:00'
  UNION ALL SELECT 'anjali.de_silva@example.test', 'chamod.perera@example.test', 'anjali.de_silva@example.test', 'Please include examples that students commonly ask about.', '2026-11-26 13:55:00', '2026-11-26 13:45:00'
  UNION ALL SELECT 'anjali.de_silva@example.test', 'chamod.perera@example.test', 'chamod.perera@example.test', 'Will do. I will draft 120 prompts across five subject areas.', NULL, '2026-11-26 14:10:00'
  -- 8: Ravindu Herath <-> Hashini Bandara
  UNION ALL SELECT 'ravindu.herath@example.test', 'hashini.bandara@example.test', 'ravindu.herath@example.test', 'Hashini, we need a review of our product description generator.', '2026-11-24 16:35:00', '2026-11-24 16:05:00'
  UNION ALL SELECT 'ravindu.herath@example.test', 'hashini.bandara@example.test', 'hashini.bandara@example.test', 'I can audit 50 outputs for accuracy, tone and missing details.', '2026-11-24 17:10:00', '2026-11-24 17:00:00'
  UNION ALL SELECT 'ravindu.herath@example.test', 'hashini.bandara@example.test', 'ravindu.herath@example.test', 'Perfect. When can you start?', NULL, '2026-11-27 09:15:00'
  -- 9: Yashoda Mendis <-> Sahan Ratnayake
  UNION ALL SELECT 'yashoda.mendis@example.test', 'sahan.ratnayake@example.test', 'yashoda.mendis@example.test', 'Hello Sahan, we need a sentiment model for Sinhala social media comments.', '2026-11-25 12:00:00', '2026-11-25 11:30:00'
  UNION ALL SELECT 'yashoda.mendis@example.test', 'sahan.ratnayake@example.test', 'sahan.ratnayake@example.test', 'I have worked with similar data. How many comments are in the first batch?', '2026-11-25 12:30:00', '2026-11-25 12:20:00'
  UNION ALL SELECT 'yashoda.mendis@example.test', 'sahan.ratnayake@example.test', 'yashoda.mendis@example.test', 'About 8,000 comments, with emojis and mixed English.', '2026-11-27 14:50:00', '2026-11-27 14:40:00'
  UNION ALL SELECT 'yashoda.mendis@example.test', 'sahan.ratnayake@example.test', 'sahan.ratnayake@example.test', 'I will prepare a cleaning plan and a label taxonomy for your review.', NULL, '2026-11-27 15:05:00'
  -- 10: Sulochana Rajapaksha <-> Nuwan Amarasinghe
  UNION ALL SELECT 'sulochana.rajapaksha@example.test', 'nuwan.amarasinghe@example.test', 'sulochana.rajapaksha@example.test', 'Nuwan, can you help us build a simple RAG prototype over our policy documents?', '2026-11-26 10:30:00', '2026-11-26 10:00:00'
  UNION ALL SELECT 'sulochana.rajapaksha@example.test', 'nuwan.amarasinghe@example.test', 'nuwan.amarasinghe@example.test', 'Yes. I will start with retrieval quality and citation accuracy.', '2026-11-26 11:05:00', '2026-11-26 10:55:00'
  UNION ALL SELECT 'sulochana.rajapaksha@example.test', 'nuwan.amarasinghe@example.test', 'sulochana.rajapaksha@example.test', 'That is exactly what we need. Please send a short plan.', NULL, '2026-11-28 08:40:00'
  -- 11: Mihiri Abeydeera <-> Fathima Nazeer
  UNION ALL SELECT 'mihiri.abadde@example.test', 'fathima.nazeer@example.test', 'mihiri.abadde@example.test', 'Fathima, we need a speech-to-text evaluation for a Sinhala call-centre pilot.', '2026-11-27 10:15:00', '2026-11-27 09:45:00'
  UNION ALL SELECT 'mihiri.abadde@example.test', 'fathima.nazeer@example.test', 'fathima.nazeer@example.test', 'I can measure word error rate and review the most common failure cases.', '2026-11-27 11:00:00', '2026-11-27 10:50:00'
  UNION ALL SELECT 'mihiri.abadde@example.test', 'fathima.nazeer@example.test', 'mihiri.abadde@example.test', 'Great. The pilot has about 20 hours of recorded calls.', '2026-11-28 15:55:00', '2026-11-28 15:45:00'
  UNION ALL SELECT 'mihiri.abadde@example.test', 'fathima.nazeer@example.test', 'fathima.nazeer@example.test', 'I will prepare a sampling plan and a scoring template this week.', NULL, '2026-11-28 16:25:00'
) m
JOIN users cu ON cu.email = m.client_email
JOIN users fu ON fu.email = m.freelancer_email
JOIN conversations cv ON cv.client_id = cu.id AND cv.freelancer_id = fu.id
JOIN users u ON u.email = m.sender_email
WHERE NOT EXISTS (SELECT 1 FROM messages x WHERE x.conversation_id = cv.id AND x.body = m.body);

UPDATE conversations cv
JOIN (SELECT conversation_id, MAX(created_at) last_at FROM messages GROUP BY conversation_id) m
  ON m.conversation_id = cv.id
SET cv.updated_at = m.last_at;
