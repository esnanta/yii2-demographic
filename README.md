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
| [Taskctl](https://github.com/taskctl/taskctl) | Optional command runner for local development |
| Docker / Compose v2 | Optional alternative |

Choose one workflow: [Local Development](#local-development) or
[Hosting Deployment](scripts/README.md). Docker is not required.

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

See the [hosting installation and deployment guide](scripts/README.md).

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
