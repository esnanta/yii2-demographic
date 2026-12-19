# Testing

The repository uses Codeception 5 with Yii2. This guide describes how to prepare and run the existing suites. Run commands from the repository root unless stated otherwise.

For coding-agent instructions, see [AGENTS.md](AGENTS.md). For test design rationale, see [testing principles](../.agents/testing_principles.md).

## Suite layout

| Application | Available suites |
| --- | --- |
| common | unit |
| backend | unit, functional, acceptance |
| frontend | unit, functional, acceptance |
| api | functional |
| console | unit |

Each application has its own `codeception.yml` and suite configuration. Fixtures, support code, and shared application test configuration live under `tests/`. Database-backed integration tests also run within existing suites.

## Requirements

Prepare the application and install dependencies as described in the [project README](../README.md) and [installation guide](../docs/installation.md). Use the existing PHP, MySQL, Composer, and Codeception dependencies. Docker Compose is optional for host-based testing.

## Configure a dedicated test database

In `.env`, set the test connection independently of the development connection. For example, for a local MySQL server:

```dotenv
TEST_DB_DSN=mysql:host=localhost;port=3306;dbname=yii2_demographic_test
TEST_DB_USERNAME=root
TEST_DB_PASSWORD=
```

Use your actual database name, account, and password. For Docker, the hostname is normally `db`; this name is not normally resolvable from the host. Confirm the effective test database is separate from development and production before executing migrations or fixtures.

Create the empty database if it does not exist:

```bash
mysql -u root -p -e 'CREATE DATABASE IF NOT EXISTS `yii2_demographic_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
mysql -u root -p -e "SHOW DATABASES LIKE 'yii2_demographic_test';"
```

Replace the example name with the database in `TEST_DB_DSN`. If the database account does not have creation privileges, ask the database administrator to provision it. Do not copy development or production records into it.

## Local setup and execution

For an already initialized development workspace, build actors and apply the four migration streams:

```bash
vendor/bin/codecept build
php tests/bin/yii migrate/up --interactive=0 && \
php tests/bin/yii rbac-migrate/up --interactive=0 && \
php tests/bin/yii project-migrate/up --interactive=0 && \
php tests/bin/yii project-rbac-migrate/up --interactive=0
```

The test console uses the test configuration. The existing `app/setup` command creates tables through migrations, not the empty MySQL database; it also processes shared filesystem permissions and `.env` keys. The four direct migration commands avoid rerunning that shared setup.

Check applied migration histories:

```bash
php tests/bin/yii migrate/history
php tests/bin/yii rbac-migrate/history
php tests/bin/yii project-migrate/history
php tests/bin/yii project-rbac-migrate/history
```

Run a targeted test or suite:

```bash
vendor/bin/codecept run -c tests/common unit AuditBehaviorTest
vendor/bin/codecept run -c tests/common unit FamilyMemberTransferTest
vendor/bin/codecept run -c tests/common unit
php -d output_buffering=65536 vendor/bin/codecept run -c tests/backend functional
```

For functional suites, pass explicit PHP CLI output buffering. PHP CLI defaults to disabled buffering regardless of php.ini; Codeception output can otherwise prevent Yii session cookie headers from being set. Do not change global PHP settings. The same option applies to frontend functional tests and Docker manual execution.

Run all configured suites:

```bash
php -d output_buffering=65536 vendor/bin/codecept run
```

Alternatively, the maintained `make test-local` target builds actors, runs `app/setup` and the project migration streams, and runs Codeception. It assumes the test database already exists.

## Frontend narrative unit verification

Frontend and backend unit suites reuse `tests/config/common/unit.php`, which loads the dedicated test connection from `tests/config/base.php` and configures a session-free user component. The frontend functional suite retains its separate web application configuration. Confirm the effective test database is separate from development and production before running either suite.

```bash
php vendor/bin/codecept run -c tests/frontend unit DemographicNarrativeServiceTest
php -d output_buffering=65536 vendor/bin/codecept run -c tests/frontend functional
```

## Family concurrency verification

Run the database-backed concurrency test in the existing common unit suite:

```bash
vendor/bin/codecept run -c tests/common unit FamilyConcurrencyTest --debug
```

Use a dedicated MySQL test database with InnoDB demographic tables and a database name different from `DB_DSN`. The common unit suite has automatic transactions disabled; this test commits synthetic fixtures so two independent database sessions can see them, uses a one-second session-level lock wait timeout, and physically removes only its fixture IDs in `finally`. Do not run against development or production data. Avoid parallel runs against the same test database. An interrupted process may require inspecting and removing only its synthetic fixtures. The test checks controlled lock contention, rollback, retry and stale operations; it does not force an actual deadlock.

## Docker execution

The maintained workflow is:

```bash
make test
```

This creates the starter-kit default database (`yii2-starter-kit-test`), builds actors, applies migrations, and runs Codeception in the console container. If using a custom database name, provision it separately and check `TEST_DB_DSN`; the Makefile does not dynamically derive the database name.

For manual setup, start the containers, create the test database using the configured MySQL credentials, and run the commands in the console container:

```bash
docker compose up -d
docker compose exec db mysql -u root -p -e 'CREATE DATABASE IF NOT EXISTS `yii2-starter-kit-test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
docker compose exec -T console vendor/bin/codecept build
docker compose exec -T console php tests/bin/yii app/setup --interactive=0 && \
docker compose exec -T console php tests/bin/yii project-migrate/up --interactive=0 && \
docker compose exec -T console php tests/bin/yii project-rbac-migrate/up --interactive=0
docker compose exec -T console php -d output_buffering=65536 vendor/bin/codecept run
```

Use the database name specified in your environment. In an initialized workspace the four direct migration commands from the local workflow can also be run with the `docker compose exec -T console` prefix.

For targeted execution:

```bash
docker compose exec -T console vendor/bin/codecept run -c tests/common unit AuditBehaviorTest
docker compose exec -T console php -d output_buffering=65536 vendor/bin/codecept run -c tests/backend functional
```

Other existing Docker workflows:

```bash
taskctl docker:tests
composer run-script docker:tests
```

The taskctl workflow runs the test pipeline. The Composer workflow starts the acceptance HTTP server in the foreground and requires running Codeception from another terminal. Check the configured database name before using either workflow.

## Acceptance tests

Backend and frontend acceptance suites require an HTTP server at `127.0.0.1:8080` in the environment running Codeception. The `make test` and `make test-local` targets do not start it.

For local execution, start the server in another terminal:

```bash
php -S 127.0.0.1:8080 -t .
```

For Docker execution, start it in the console container instead:

```bash
docker compose exec console php -S 127.0.0.1:8080 -t /app
```

Keep the server running while executing the acceptance suites. CI and the taskctl workflow provide their own server setup.

## Troubleshooting

| Error | What to check |
| --- | --- |
| MySQL 2002 / `getaddrinfo for db failed` | Hostname resolution; use the appropriate host for local or Docker execution. |
| MySQL 2002 / connection refused | MySQL service, host, port, or socket. |
| MySQL 1049 / unknown database | Provision the empty test database before applying migrations. |
| MySQL 1045 / access denied | Database credentials and privileges; use an interactive password prompt for CLI commands. |
| MySQL 1146 / missing table | Effective test DSN, table prefix, and migration histories. |
| `User::identityClass must be set` | Common unit application user configuration in `tests/config/common/unit.php`. |
| `session_set_cookie_params(): Session cookie parameters cannot be changed after headers have already been sent` | Run functional tests with the explicit PHP CLI buffering option shown above. |
| `Unable to determine the path info of the current request` | Check the empty request baseUrl override in tests/config/common/functional.php; do not change deployment URLs in .env for functional tests. |
| HTTP connection refused at port 8080 | Start the acceptance server in the correct execution environment. |

Failure reports and screenshots are written to the output directory configured by the applicable Codeception suite. Read the first relevant exception and stack trace before modifying application code.

## Related documentation

- [Project console and migration workflows](../docs/console_project.md)
- [Test agent instructions](AGENTS.md)
- [Testing principles](../.agents/testing_principles.md)

## Resident import unit verification

The backend unit suite retains Yii2 module `transaction: true`. Template and reader tests run normally there. The database-backed ResidentImportBatchTest lives in the existing common unit suite alongside the other concurrency integration tests, where `transaction: false` is already configured. No runtime override or new suite is necessary. The batch test creates and removes only its own synthetic records and audit identity.

Run against the dedicated `TEST_DB_*` MySQL/InnoDB database, not the development or production database. Do not run concurrency tests in parallel against the same test database. An interrupted process may require inspecting and removing only its synthetic fixtures.

```bash
vendor/bin/codecept run -c tests/common unit ResidentImportBatchTest
vendor/bin/codecept run -c tests/backend unit ResidentImportReaderTest
vendor/bin/codecept run -c tests/backend unit ResidentImportTemplateTest
```
