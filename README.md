# AI Freelance Platform

Greenfield implementation of the PRD using PHP 8.4, MySQL 8.4/InnoDB, Apache and Docker Compose.

## Local start

```powershell
Copy-Item .env.example .env
.\scripts\build-sql.ps1
docker compose config --quiet
docker compose up -d --build
Invoke-WebRequest http://localhost:8080/healthz
```

The database volume is `aifl_mysql_data`. On a fresh volume, MySQL imports `db/coursework.sql` and the starter AI catalog from `db/demo_data.sql` automatically. The application uses the scoped application credentials from `.env`; root credentials are only used by the database container.

The payment workflow is simulated only; it never transfers funds or contacts a payment provider. Screen recording is intentionally outside this implementation plan, although the PRD identifies it as an assessment deliverable.

## Role workspaces

- **Freelancers:** find projects, submit proposals, manage assignments and gigs, review payment information, and review clients.
- **Clients:** manage projects, find talent and gigs, review proposals, select freelancers, submit simulated payments, and review freelancers.
- **Admins:** manage accounts, monitor projects and proposals, manage services and skills, review payments, announcements and disputes.
- **Managers:** access platform reports covering projects, freelancers, clients, services, payment status and simulated volume.

## Demo accounts

The fresh database seed creates these synthetic accounts. Password for each is `DemoPass123!`.

The demo seed also includes a completed client/freelancer project with an accepted proposal, confirmed simulated payment, both directional reviews, freelancer skills/services and published sample gigs. It includes additional Sri Lankan client and freelancer accounts, organizations, open projects and submitted proposals so directories, dashboards, talent discovery and project discovery have realistic data immediately.

| Role | Email |
| --- | --- |
| Client | `demo.client@example.test` |
| Client | `nethmi.perera@example.test` |
| Client | `kasun.jayawardena@example.test` |
| Client | `isuru.wickramasinghe@example.test` |
| Client | `dilshan.karunaratne@example.test` |
| Client | `anjali.de_silva@example.test` |
| Client | `ravindu.herath@example.test` |
| Client | `yashoda.mendis@example.test` |
| Client | `sulochana.rajapaksha@example.test` |
| Client | `mihiri.abadde@example.test` |
| Freelancer | `demo.freelancer@example.test` |
| Freelancer | `dinuka.fernando@example.test` |
| Freelancer | `sachini.ranasinghe@example.test` |
| Freelancer | `tharindu.silva@example.test` |
| Freelancer | `malsha.gunawardena@example.test` |
| Freelancer | `chamod.perera@example.test` |
| Freelancer | `hashini.bandara@example.test` |
| Freelancer | `sahan.ratnayake@example.test` |
| Freelancer | `nuwan.amarasinghe@example.test` |
| Freelancer | `fathima.nazeer@example.test` |
| Admin | `demo.admin@example.test` |
| Manager | `demo.manager@example.test` |

## Preview flow

1. Open `http://localhost:8080`.
2. Register a Client account and create/publish a project.
3. Use a separate browser profile to register a Freelancer account and submit a proposal within the project budget.
4. Return to the client profile, accept the proposal, then use the assignment page to progress delivery and completion.
5. Sign in as the demo Freelancer, open **Gigs**, create or manage a packaged service, then switch to the demo Client to order it.
6. Progress a gig order through accept/start, delivery, revision requests and completion from **Orders**.
7. Run `mysql ... < db/smoke_test.sql` against a disposable schema to verify object counts and fee calculations.
8. Run `mysql ... < db/regression_test.sql` against the disposable schema to verify proposal totals, report reconciliation, workflow fixtures and required SQL objects.

The gig marketplace uses the sample listing seeded for the demo freelancer. Existing Docker volumes are not reinitialized automatically; apply `db/migrations/001_gigs.sql` to an existing database after pulling this feature, or recreate only a disposable local volume.

If Docker cannot pull images, retry after Docker Desktop network access is restored. To reset only disposable local data, stop the stack and run `docker volume rm aifl_mysql_data` after confirming the volume contains no valuable data.
