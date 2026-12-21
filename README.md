# Yii2 Demographic

A Yii2 Advanced application for village population administration, resident and family
records, demographic events, and public aggregate statistics.

The default web language is Indonesian, independent of browser preferences. An
explicit locale cookie or saved user-profile language takes precedence; existing
profiles are not changed automatically.

## Requirements

| Requirement | Version / notes |
| --- | --- |
| PHP | 8.4+ (CLI and web); Composer-required extensions, including intl, gd, pdo_mysql, fileinfo and zip |
| Database | MySQL or MariaDB; MySQL 8.4+ is the reference and recommended version |
| Composer | 2.x |
| Node.js / npm | Node.js 24+ for asset builds |
| Web server | Apache with PHP and rewrite support |
| Hosting only | Bash, make (for environment setup), standard Linux utilities, Apache 2.4 with .htaccess and symlink support |
| [Taskctl](https://github.com/taskctl/taskctl) | Required for the primary hosting workflow; optional locally |
| Docker / Compose v2 | Optional alternative |

Choose one workflow: [Local Development](#local-development) or
[Hosting Deployment](#hosting-deployment). Docker is not required.

## Local Development

Run the following commands on your **local computer**, from the project checkout.

### Local installation

**1. Install dependencies**

```bash
taskctl install
```

Or, without Taskctl:

```bash
composer install && npm ci
```

**2. Configure the local environment**

Create a local MySQL database and its user. For first-time setup, create the environment file:

```bash
make env
```

Or use `taskctl build:env`. Run either command only if `.env` does not exist, then edit `.env`.

Set the local database connection and application URLs. Use YII_ENV=dev,
YII_DEBUG=1 and LINK_ASSETS=1. See the [local Apache guide](docs/installation_project.md#apache-on-linux-single-domain-development-setup)
for matching URL settings.

**3. Initialize the application**

```bash
php console/yii app/setup &&
php console/yii project-migrate/up --interactive=0 &&
php console/yii project-rbac-migrate/up --interactive=0 &&
npm run build
```

**4. Configure the local web server**

Follow the [local Apache guide](docs/installation_project.md#apache-on-linux-single-domain-development-setup).
Expose only application web roots, never the repository root. Verify frontend, backend,
storage and login.

### Local update

Run on your local computer after backing up the local database and uploads and
synchronizing the checkout to the intended revision:

```bash
composer install &&
npm ci &&
npm run build &&
php console/yii migrate/up --interactive=0 &&
php console/yii rbac-migrate/up --interactive=0 &&
php console/yii project-migrate/up --interactive=0 &&
php console/yii project-rbac-migrate/up --interactive=0
```

Keep the existing .env and generated keys. Do not rerun initial setup or reset migrations.

## Hosting Deployment

### First hosting installation

**1. Checkout the repository (hosting panel)**

Checkout branch `dev` to `$HOME/repositories/yii2-demographic`.
Select PHP 8.4+ for CLI and web, MySQL or MariaDB, and Apache with rewrite support. MySQL 8.4+ is recommended; other server versions receive compatibility warnings, not automatic rejection.
Restrict public access until setup is complete.

**2. Bootstrap Taskctl (terminal)**

From the home directory:

```bash
cd "$HOME/repositories/yii2-demographic" &&
bash scripts/hosting/install-taskctl.sh &&
export PATH="$HOME/.local/bin:$PATH" &&
hash -r &&
taskctl --version
```

Taskctl is installed independently of PHP, Composer and Node.js.

**3. Install hosting tools**

```bash
taskctl -c taskctl.hosting.yaml install:tools
```

Verify PHP 8.4+, Composer 2.x, Node.js 24+ and npm:

```bash
php -v
composer --version
node --version
npm --version
```

Stay in the repository directory. See [hosting tools](docs/installation_project.md#installing-hosting-tools).

**4. Create the database (hosting panel)**

Create an empty database and user, grant access, and record the credentials.

**5. Configure production .env**

```bash
taskctl -c taskctl.hosting.yaml build:env
```

Edit `.env`:

```dotenv
YII_ENV=prod
YII_DEBUG=0
LINK_ASSETS=0
```

- `DB_DSN`, `DB_USERNAME`, `DB_PASSWORD`, `DB_TABLE_PREFIX`: actual database settings.
- `FRONTEND_HOST_INFO`, `BACKEND_HOST_INFO`, `STORAGE_HOST_INFO`: actual HTTPS origin.
- Subdomain root: `FRONTEND_BASE_URL=` (empty), `BACKEND_BASE_URL=/backend`, `STORAGE_BASE_URL=/storage`.
- Subdirectory: `/demographic`, `/demographic/backend`, `/demographic/storage` respectively.
- Disable `API_HOST_INFO` and configure email settings.

Keep one active assignment per variable and preserve existing keys.

**6. Install application dependencies**

```bash
export PATH="$HOME/.local/bin:$PATH"
hash -r

node --version
npm --version
taskctl -c taskctl.hosting.yaml install
```

Use Node.js 24+. Keep npm build dependencies for Webpack.

**7. Initialize the application (first installation only)**

```bash
taskctl -c taskctl.hosting.yaml setup
```

This validates the database connection, runs starter-kit setup, checks both base migration
streams, applies project database and RBAC migrations, and builds assets.
Confirm all migrations succeeded before deployment. Do not rerun initial setup for updates.

**8. Deploy the application**

```bash
taskctl -c taskctl.hosting.yaml deploy
```

Enter the target relative to HOME (e.g. `/demographic.example.com` or `/public_html/demographic`) and confirm.
Publishes web files only; preserves uploads, logs and hosting configuration.
Without Taskctl, run `bash scripts/hosting/deploy.sh`.

**9. Verify the application**

| Application | URL |
| --- | --- |
| Frontend | https://example.com/ |
| Backend | https://example.com/backend/ |
| Storage | https://example.com/storage/ |

Use the actual domain. Verify routes, login, assets, storage and upload restrictions.
Change [default passwords](docs/installation.md#default-accounts) before opening access.

For repeat publication, use the same deploy command after preparing the application.
Back up data and restrict access before updates. See [hosting details](docs/installation_project.md#shared-hosting).

## Docker (optional)

See the [Docker installation guide](docs/installation.md#docker-installation).
Existing Makefile, Taskctl and Composer Docker workflows remain available.

## Documentation

- [Project installation (local and hosting)](docs/installation_project.md)
- [Configuration](docs/configuration.md)
- [General installation and Docker](docs/installation.md)
- [Console commands](docs/console.md)
- [Project console and migration workflows](docs/console_project.md)
- [Console code generator](console/components/generator/README.md)
- [Testing](tests/README.md)
- [Development dummy data](common/migrations/project/dummy/README.md)
- [Public village dashboard](docs/frontend-dashboard.md)
- [Resident import](docs/resident_import.md)
- [Components](docs/components.md)
- [Security policy](SECURITY.md)

## License

BSD-3-Clause; see [LICENSE.md](LICENSE.md).
Based on [Yii2 Starter Kit](https://github.com/yii2-starter-kit/yii2-starter-kit),
originally developed by Yevhen Terentiev, with contributions from Victor Gonzalez
and the upstream community.
