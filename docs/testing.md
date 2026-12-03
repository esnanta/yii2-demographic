# Testing

The suite runs on Codeception 5 and covers five applications: `api`, `backend`, `common`,
`console` and `frontend`.

## Automated

```bash
make test         # in Docker, the same command CI runs
make test-local   # against a MySQL server you run on the host
```

`make test` creates the `yii2-starter-kit-test` database, runs `codecept build`, applies the
migrations to the test database and runs the suite. `make test-local` assumes a test database
matching `TEST_DB_DSN`, `TEST_DB_USERNAME` and `TEST_DB_PASSWORD` already exists.

The acceptance suites talk to a web server on `127.0.0.1:8080`, which neither target starts. Start
it once in another shell, or the four acceptance tests fail with `Failed to connect to 127.0.0.1
port 8080`:

```bash
docker compose exec console php -S 127.0.0.1:8080 -t /app
```

CI and `taskctl docker:tests` start that server themselves, which is why a pull request passes
without this extra step.

Alternatives:

```bash
taskctl docker:tests
composer run-script docker:tests
```

`composer run-script docker:tests` leaves the acceptance web server in the foreground, so run the
suite from a second terminal.

## Local MySQL and project migrations

For a host-based installation, configure `TEST_DB_DSN`, `TEST_DB_USERNAME`, and `TEST_DB_PASSWORD` in `.env` for a dedicated test database. Use the appropriate host/socket and credentials for the local MySQL server; the Docker hostname `db` normally resolves only inside the Compose network. Verify that the test database is not the development database.

Create the empty test database separately if it does not exist (replace the example name with the name in `TEST_DB_DSN`):

```bash
mysql -u root -p -e 'CREATE DATABASE IF NOT EXISTS `yii2_demographic_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
```

For an already initialized workspace, apply all four streams without rerunning the shared filesystem/key setup:

```bash
php tests/bin/yii migrate/up --interactive=0 && \
php tests/bin/yii rbac-migrate/up --interactive=0 && \
php tests/bin/yii project-migrate/up --interactive=0 && \
php tests/bin/yii project-rbac-migrate/up --interactive=0
```

Build actors if needed and run a targeted test:

```bash
vendor/bin/codecept build
vendor/bin/codecept run -c tests/common unit AuditBehaviorTest
```

The same migration and test commands can be run inside the `console` container with `docker compose exec -T console` when using Docker. Existing automated workflows retain their original database defaults; provision custom test database names explicitly.

### Troubleshooting

| Error | Check |
| --- | --- |
| MySQL 2002 / `getaddrinfo for db failed` | Hostname and execution environment (host versus Docker). |
| MySQL 1049 / unknown database | Create the empty test database before migration. |
| MySQL 1045 / access denied | Verify credentials and grants; use an interactive password prompt for CLI commands. |
| MySQL 1146 / missing table | Verify the effective test DSN and migration histories. |
| `User::identityClass must be set` in common unit tests | Verify `tests/config/common/unit.php` configures the user component with the canonical identity class; do not disable audit. |

Follow [tests/AGENTS.md](../tests/AGENTS.md) for test design and verification standards.

## Manual

1. Start the containers:

    ```bash
    docker compose up -d
    ```

2. Create the test database:

    ```bash
    docker compose exec db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS \`yii2-starter-kit-test\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    ```

3. Build the actor classes:

    ```bash
    docker compose exec console ./vendor/bin/codecept build
    ```

4. Prepare the test application:

    ```bash
    docker compose exec console php tests/bin/yii app/setup --interactive=0
    docker compose exec console php tests/bin/yii project-migrate/up --interactive=0
    docker compose exec console php tests/bin/yii project-rbac-migrate/up --interactive=0
    ```

5. Start the web server the acceptance suites talk to, and leave it running:

    ```bash
    docker compose exec console php -S 127.0.0.1:8080 -t /app
    ```

6. Run the suite from another terminal:

    ```bash
    docker compose exec console vendor/bin/codecept run
    ```

Run one application or one test by appending a suite name and a path:

```bash
docker compose exec console vendor/bin/codecept run backend
docker compose exec console vendor/bin/codecept run frontend ArticleCest
```

Failures, screenshots and reports land in `tests/_output`.
