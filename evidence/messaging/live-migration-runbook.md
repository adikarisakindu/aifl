# Live migration 004 — runbook (EXECUTED 2026-11-30)

Status: **applied successfully** after a verified backup
(`backups/aifl-pre-004-final-20261130.sql`). Live result: `conversations` and
`messages` exist with the expected constraints, seed 11 conversations / 41
messages, all pre-existing row counts unchanged. See §8 of
`verification-report.md`. The steps below are retained as the executed record.

## What it does

`db/migrations/004_messages.sql` creates two tables:

- `conversations` — unique client/freelancer pair, FKs to
  `client_profiles(user_id)` and `freelancer_profiles(user_id)`.
- `messages` — body `VARCHAR(2000)`, FKs to `conversations(id)` and
  `users(id)`, `CHECK (CHAR_LENGTH(body) BETWEEN 1 AND 2000)`.

Both use `utf8mb4_0900_ai_ci`, matching the live tables.

The application already ships a schema guard: while `conversations` is absent,
`/messages` returns 404 and navigation/contact buttons stay hidden. Applying the
migration is what turns messaging on.

## Pre-checks (read-only)

```powershell
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -N -e "SHOW TABLES LIKE 'conversations'; SHOW TABLES LIKE 'messages';"
# Expected: no rows.
```

```powershell
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -N -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM client_profiles; SELECT COUNT(*) FROM freelancer_profiles;"
```

The migration does not depend on row counts, but the FKs require the referenced
profile tables to exist (they do).

## Backup (required before apply)

```powershell
New-Item -ItemType Directory -Force backups | Out-Null
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  sh -c "mysqldump -uroot --single-transaction --routines --triggers --events aifl > /tmp/aifl-pre-004.sql"
docker cp aifl-db-1:/tmp/aifl-pre-004.sql backups/aifl-pre-004.sql
Get-Item backups/aifl-pre-004.sql | Select-Object Length
```

`backups/` is git-ignored on purpose; keep the dump outside version control.

## Apply

```powershell
docker cp db\migrations\004_messages.sql aifl-db-1:/tmp/004_messages.sql
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  sh -c "mysql -uroot aifl < /tmp/004_messages.sql"
```

Notes:

- The script has **no** `IF NOT EXISTS`; run it exactly once.
- Do not apply it to a database already built from `db/coursework.sql`
  (fresh installs already contain the tables).

## Verify after apply

```powershell
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -N -e "SHOW TABLES LIKE 'conversations'; SHOW TABLES LIKE 'messages';"
# Expected: conversations, messages

docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -N -e "SELECT CONSTRAINT_NAME,CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA='aifl' AND TABLE_NAME IN ('conversations','messages') ORDER BY TABLE_NAME,CONSTRAINT_NAME;"
# Expected: 4 FOREIGN KEY, 1 CHECK, 2 PRIMARY KEY, 1 UNIQUE

docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -N -e "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='aifl' AND TABLE_NAME IN ('conversations','messages');"
```

Application smoke test:

1. Log in as `demo.client@example.test` / `DemoPass123!` on `localhost:8080`.
2. `/messages` should now return 200 and the sidebar should show **Messages**.
3. Open a gig and confirm **Message freelancer** is visible.
4. Send a message, confirm 303 redirect, and confirm it appears.
5. Log in as `demo.admin@example.test` and confirm `/messages` still returns 404.

If step 1–4 fail, roll back immediately:

```powershell
docker exec -e MYSQL_PWD=change-local-root-password aifl-db-1 `
  mysql -uroot aifl -e "DROP TABLE IF EXISTS messages; DROP TABLE IF EXISTS conversations;"
```

## Post-apply options

- No demo conversations exist on the live database. If the walkthrough needs
  sample threads, run only the messaging block appended to `db/demo_data.sql`
  (it is idempotent). Otherwise leave the live inbox empty.
- Restart `aifl-web-1` only if the PHP process caches the guard decision; the
  guard queries the schema per request, so a restart is normally unnecessary.
