# Yii2 Demographic

A Yii2 Advanced application for village population administration, resident and family
records, demographic events, and public aggregate statistics.

## Requirements

| Requirement | Version / notes |
| --- | --- |
| PHP | 8.4+ (CLI and web); extensions required by Composer, including intl, gd, pdo_mysql, fileinfo and zip |
| MySQL | 8.4+ |
| Composer | 2.x |
| Node.js / npm | Node.js 24+; required to build assets |
| Web server | Apache with PHP and rewrite support, or an equivalent web-server configuration |
| Hosting tools | Bash, rsync and Apache 2.4 with .htaccess and symlink support |
| [Taskctl](https://github.com/taskctl/taskctl) | Optional command runner |
| Docker / Compose v2 | Optional alternative environment |

Run commands from an authorized checkout of this repository. Docker is not required.

## Local installation

1. Install dependencies with Taskctl:

   ```bash
   taskctl install
   ```

   Or run the equivalent commands directly:

   ```bash
   composer install
   npm ci
   ```

2. Create a dedicated MySQL database and configure the environment:

   ```bash
   if [ ! -e .env ] && [ ! -L .env ]; then
       (umask 077; cp .env.dist .env)
   fi
   ```

   Edit .env with your local database and URL settings before continuing.

3. Initialize the application and build assets:

   ```bash
   php console/yii app/setup &&
   php console/yii project-migrate/up --interactive=0 &&
   php console/yii project-rbac-migrate/up --interactive=0 &&
   npm run build
   ```

   Keep the starter-kit and project database/RBAC migration streams separate.

4. Configure the web server. See the [local Apache installation guide](docs/installation_project.md#apache-on-linux-single-domain-development-setup).

   Expose only the application web roots, never the repository root. The single-domain
   example uses frontend, backend and storage under the same hostname.

## Environment configuration

Use [.env.dist](.env.dist) locally and [.env.hosting.dist](.env.hosting.dist) on hosting.
Never commit .env or replace an existing environment file during updates.

| Setting | Local example | Hosting example |
| --- | --- | --- |
| YII_ENV | dev | prod |
| YII_DEBUG | 1 | 0 |
| LINK_ASSETS | 1 | 0 |
| APP_MAINTENANCE | 0 | 0 |
| DB_DSN | mysql:host=localhost;port=3306;dbname=demographic | mysql:host=localhost;port=3306;dbname=YOUR_DATABASE_NAME |
| DB_TABLE_PREFIX | Empty or chosen prefix | t_ (template default) |
| HOST_INFO (frontend/backend/storage) | http://demographic.localhost | https://example.com |
| FRONTEND_BASE_URL | /demographic | /demographic |
| BACKEND_BASE_URL | /demographic/backend | /demographic/backend |
| STORAGE_BASE_URL | /demographic/storage | /demographic/storage |

Set DB_USERNAME, DB_PASSWORD, email and mail settings for your environment. Replace the
example host/database values. Keep the table prefix consistent once installed. Initial
setup generates the cookie validation and Glide signing keys; preserve them on updates.
Configure a separate test database only when running tests.

See [configuration reference](docs/configuration.md) for other settings.

## Shared hosting

Keep the private checkout at `$HOME/repositories/yii2-demographic`. Only public web
files are published to `$HOME/public_html/demographic`; the API is not published.

Install missing Composer and Taskctl first using the [hosting tools bootstrap](docs/installation_project.md#installing-hosting-tools):

```bash
cd "$HOME/repositories/yii2-demographic"
bash scripts/hosting/install-tools.sh
export PATH="$HOME/.local/bin:$PATH"
```

Provision the database, restrict web access, and prepare the environment:

```bash
cd "$HOME/repositories/yii2-demographic"
if [ ! -e .env ] && [ ! -L .env ]; then
    (umask 077; cp .env.hosting.dist .env)
fi
```

Edit .env before installation. Follow the [hosting installation guide](docs/installation_project.md#initial-installation-and-updates)
for prerequisites, permissions, backup and recovery instructions.

| Operation | Taskctl command |
| --- | --- |
| First installation (public target absent) | `taskctl -c taskctl.hosting.yaml hosting:install` |
| Update existing installation | `taskctl -c taskctl.hosting.yaml hosting:update` |
| Publish initialized application only | `taskctl -c taskctl.hosting.yaml hosting:deploy` |

Without Taskctl:

```bash
# Initial installation
bash scripts/hosting/prepare.sh install && bash scripts/hosting/deploy.sh
```

For updates, replace install with update. For publication only, run
`bash scripts/hosting/deploy.sh`.

Keep the site restricted until [default account passwords](docs/installation.md#default-accounts)
are changed and hosting smoke checks pass. Hosting workflows require verification on
the target server; publication is not atomic.

## Updating

Back up the database, persistent uploads and deployment; stop concurrent writes and
synchronize the checkout to the intended release before updating.

For an initialized local installation:

```bash
composer install &&
npm ci &&
npm run build &&
php console/yii migrate/up --interactive=0 &&
php console/yii rbac-migrate/up --interactive=0 &&
php console/yii project-migrate/up --interactive=0 &&
php console/yii project-rbac-migrate/up --interactive=0
```

On hosting, use hosting:update above. Do not rerun initial setup or reset migrations
as part of ordinary updates.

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
