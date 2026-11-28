-- Insert-only repair for an existing database with the two sample-data shortfalls.
-- Requires the seeded demo users, freelancer profiles and AI services.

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
