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
| Hosting only | Bash, make (for environment setup), standard Linux utilities, Apache 2.4 with .htaccess and symlink support |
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

Perform the following steps **on the hosting account**, not on your local computer.
Use the hosting control panel for Git checkout, database and web access configuration,
then use SSH or the hosting terminal for commands.

### First hosting installation

**1. Checkout the repository (hosting control panel)**

Use the hosting Git feature to check out the authorized repository, branch `dev`
for deployment testing, into `$HOME/repositories/yii2-demographic`.
Synchronize to the latest intended commit before continuing. Only web files are
published to `$HOME/public_html/demographic`; the API is not published.

**2. Install and activate hosting tools (SSH / terminal)**

Select PHP 8.4 for both CLI and web using the hosting provider's PHP selector.
Use Node.js 24 LTS (24.23.0 is pinned by the bootstrap), Composer 2.x and Taskctl
1.4.2. Confirm MySQL 8.4+ and Apache support in the hosting panel.

The bootstrap installs Node.js 24 and bundled npm if needed.
From the hosting account's home directory, run:

```bash
cd repositories/yii2-demographic &&
bash scripts/hosting/install-tools.sh &&
export PATH="$HOME/.local/bin:$PATH" &&
hash -r
```

Verify the active versions in the same terminal:

```bash
php -v
composer --version
taskctl --version
node --version
npm --version
```

Do not continue unless PHP is 8.4+, Node.js is 24+, and Composer and npm work.
Node.js 20 is not supported. Use the same terminal for the remaining steps;
in a new session, run `export PATH="$HOME/.local/bin:$PATH"` again.
See [Installing hosting tools](docs/installation_project.md#installing-hosting-tools).

**3. Create the database manually (hosting control panel)**

Create a dedicated empty MySQL database and user, then grant the user access to that database.
Record its name, host, username and password. Do not use a News or test database. Ensure HTTPS is configured and restrict web access
to the new application during setup (for example through hosting access controls).

**4. Create .env and enable production mode (SSH / terminal)**

After creating the database, run (or copy `.env.dist` to `.env` in the hosting file manager if make is unavailable; do not overwrite an existing file):

```bash
cd repositories/yii2-demographic
make env 
```

The Makefile creates `.env` only if missing. Replace the active development settings
with these production values before installing dependencies:

```dotenv
YII_ENV=prod
YII_DEBUG=0
LINK_ASSETS=0
```

Enable the remaining hosting settings and disable the corresponding local/Docker settings:

- `DB_DSN`: actual database host and name.
- `DB_USERNAME`, `DB_PASSWORD`: credentials created in step 3.
- `DB_TABLE_PREFIX`: keep the chosen prefix.
- `HOST_INFO` values: actual HTTPS origin without a trailing slash.
- `BASE_URL` values: use the hosting paths; disable `API_HOST_INFO`.
- Email settings.

Keep one active assignment per variable, preserve existing keys and table prefix, and leave generated-key placeholders for first installation. See [configuration](docs/configuration.md).

**5. Install application dependencies (SSH / terminal)**

After saving the production `.env`, run:

```bash
export PATH="$HOME/.local/bin:$PATH"
export COMPOSER_NO_DEV=1
hash -r

node --version
npm --version

taskctl install
```

Confirm Node.js is 24 or newer before running `taskctl install`. The PATH activation
is required again when opening a new hosting terminal.

`YII_ENV=prod` controls Yii, not Composer. `COMPOSER_NO_DEV=1` excludes PHP development
packages from the inherited install task. Keep npm build dependencies for Webpack.
The deploy task also installs locked production PHP dependencies for subsequent deployments.

6. Initialize the application

php console/yii app/setup &&
php console/yii project-migrate/up --interactive=0 &&
php console/yii project-rbac-migrate/up --interactive=0 &&
npm run build


**6. Deploy the application (SSH / terminal)**

Run only after saving the completed `.env` and completing dependency installation.
The deploy task verifies database connectivity
before running any Yii console command.

```bash
export PATH="$HOME/.local/bin:$PATH"
hash -r
taskctl -c taskctl.hosting.yaml deploy
```

Run the same `deploy` command for first installation, updates and redeployment.
It installs dependencies, builds assets, applies pending migrations and publishes web files.
Existing `.env`, generated keys and uploads are preserved. For subsequent runs, back up
data, restrict access, stop concurrent writes and synchronize the Git checkout first.
Publication is not atomic; stop and inspect any failure before retrying.

**7. Verify before opening public access**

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

### Hosting without Taskctl

Run the equivalent commands on the hosting terminal from the private checkout.
Composer is still required.

| Operation | Command |
| --- | --- |
| Initialize .env | `make env` |
| Install | `bash scripts/hosting/prepare.sh && bash scripts/hosting/deploy.sh` |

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
