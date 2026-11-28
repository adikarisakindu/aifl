SET SESSION time_zone = '+00:00';
SELECT COUNT(*) AS user_tables FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE';
SELECT COUNT(*) AS stored_routines FROM information_schema.routines
WHERE routine_schema = DATABASE();
SELECT COUNT(*) AS required_views FROM information_schema.views
WHERE table_schema = DATABASE() AND table_name IN ('v_assignment_payment_summary','v_freelancer_project_summary');
SELECT fn_platform_fee(400.00) AS fee_for_400, fn_platform_fee(0.10) AS fee_for_010;
SELECT table_name, table_rows
FROM information_schema.tables
WHERE table_schema = DATABASE()
ORDER BY table_name;
