# Yii2 Demographic

A Yii2 Advanced application for village population administration, resident and family
records, demographic events, and public aggregate statistics.

## Requirements

| Requirement | Version / notes |
| --- | --- |
| PHP | 8.4+ (CLI and web); Composer-required extensions, including intl, gd, pdo_mysql, fileinfo and zip |
| MySQL | 8.4+ |
| Composer | 2.x |
| Node.js / npm | Node.js 24+ for asset builds |
| Web server | Apache with PHP and rewrite support |
| Hosting only | Bash, standard Linux utilities, Apache 2.4 with .htaccess and symlink support |
| [Taskctl](https://github.com/taskctl/taskctl) | Optional command runner |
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

Create a local MySQL database and its user. Create .env only if it is missing:

```bash
if [ ! -e .env ] && [ ! -L .env ]; then
    (umask 077; cp .env.dist .env)
fi
nano .env
```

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

Perform the following steps **on the hosting account**, not on your local computer.
Use the hosting control panel for Git checkout, database and web access configuration,
then use SSH or the hosting terminal for commands.

### First hosting installation

**1. Checkout the repository and install hosting tools**

Use the hosting Git feature to check out the authorized repository and deployment
branch (dev for current deployment testing) into `$HOME/repositories/yii2-demographic`.
Do not check out the repository into public_html. The hosting pipeline creates
`$HOME/public_html/demographic` and publishes only web files; the public target must
not exist before hosting:install. API is not published.

Select PHP CLI 8.4+ using the hosting provider's tools. Open the
hosting terminal in your home directory and run:

```bash
cd repositories/yii2-demographic &&
bash scripts/hosting/install-tools.sh &&
export PATH="$HOME/.local/bin:$PATH"
```

This installs missing Composer and Taskctl, and Node.js 24 with bundled npm if needed, without sudo. See
[Installing hosting tools](docs/installation_project.md#installing-hosting-tools)
for requirements and persistent PATH configuration. Stay in the repository directory
for the remaining installation steps.

**2. Verify hosting requirements (SSH / terminal)**

```bash
php -v
composer --version
taskctl --version
node --version
npm --version
```

Confirm PHP 8.4+, Composer 2, Node.js 24+, and MySQL server 8.4+ in the hosting panel.
The bootstrap checks CLI requirements; confirm MySQL and Apache separately. Resolve any errors before continuing.

**3. Create the database (hosting control panel)**

Create a dedicated empty MySQL database and database user with the required schema
and data permissions. Do not use an existing News or test database. Record the database
name, host, username and password. Ensure HTTPS is configured and restrict web access
to the new application during setup (for example through hosting access controls).

**4. Configure production .env (SSH / terminal)**

```bash
taskctl -c taskctl.hosting.yaml build:env && nano .env
```

The task copies .env.dist only if .env is missing; existing configuration is preserved.
In .env, activate the commented hosting settings and comment out the corresponding
local/Docker settings. Set YII_ENV=prod, YII_DEBUG=0 and LINK_ASSETS=0. Edit DB_DSN,
DB_USERNAME, DB_PASSWORD, email settings and the three HOST_INFO values using the
actual HTTPS origin (no trailing slash). Use the hosting BASE_URL paths and comment
out API_HOST_INFO. Keep only one active assignment per variable. Keep generated-key placeholders for
first installation; never overwrite an existing .env or change the installed table prefix.
See [configuration](docs/configuration.md) for details.

**5. Install and deploy the application (SSH / terminal)**

```bash
taskctl -c taskctl.hosting.yaml hosting:install
```

This installs dependencies, generates missing placeholder keys, builds assets, applies
the four migration streams and publishes web files with storage linkage and permissions.
Stop if a step fails; inspect its error before proceeding. Do not delete uploads or
reset the database to retry.

**6. Verify before opening public access**

Replace example.com with your hosting domain:

| Application | URL |
| --- | --- |
| Frontend | https://example.com/demographic/ |
| Backend | https://example.com/demographic/backend/ |
| Storage | https://example.com/demographic/storage/ (test a known file or signed image URL) |

Check login/logout, generated URLs, assets, storage and access restrictions.
Change [default account passwords](docs/installation.md#default-accounts) before
removing the hosting access restriction. Confirm that private files, executable
uploads and directory listings are not accessible. Actual hosting verification is
still required.

### Hosting update

For an existing hosting installation only:

1. Back up the database, uploads, .env and deployment. Schedule maintenance and stop writes.
2. Update the private checkout to the intended revision using the hosting Git feature.
   Do not publish the repository itself through that feature.
3. Open the hosting terminal in your home directory and run:

```bash
cd repositories/yii2-demographic &&
export PATH="$HOME/.local/bin:$PATH" &&
taskctl -c taskctl.hosting.yaml hosting:update
```

4. Repeat the hosting verification checks before reopening the site.

The update preserves keys and applies pending migrations. Publication is not atomic;
see [hosting installation and recovery](docs/installation_project.md#initial-installation-and-updates).

### Hosting redeploy (publication only)

Use only when dependencies, migrations and built assets are already ready.
Back up the deployment and stop concurrent writes first. Open the hosting terminal
in your home directory and run:

```bash
cd repositories/yii2-demographic &&
export PATH="$HOME/.local/bin:$PATH" &&
taskctl -c taskctl.hosting.yaml hosting:deploy
```

### Hosting without Taskctl

Run the equivalent commands on the hosting terminal from the private checkout.
Composer is still required.

| Operation | Command |
| --- | --- |
| Initialize .env | `bash scripts/hosting/env-init.sh` |
| Install | `bash scripts/hosting/prepare.sh install && bash scripts/hosting/deploy.sh` |
| Update | `bash scripts/hosting/prepare.sh update && bash scripts/hosting/deploy.sh` |
| Redeploy | `bash scripts/hosting/deploy.sh` |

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
