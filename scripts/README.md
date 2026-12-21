# Hosting Deployment

## Requirements

- Linux hosting account with PHP CLI and web 8.4+ and required PHP extensions (including intl, gd, pdo_mysql, fileinfo and zip).
- MySQL or MariaDB; MySQL 8.4+ is recommended, not mandatory.
- Apache 2.4 with rewrite, .htaccess and symlink support.
- Bash, make, curl, tar and standard Linux utilities.
- Taskctl, Composer 2 and Node.js 24+ with npm are installed or verified in the steps below.

See [shared hosting details](../docs/installation_project.md#shared-hosting).

## First hosting installation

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

Stay in the repository directory. See [hosting tools](../docs/installation_project.md#installing-hosting-tools).

**4. Create the database (hosting panel)**

Manually create an empty database and user through the hosting panel, grant access, and record the credentials. The installation tasks do not create the database or its user.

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
Change [default passwords](../docs/installation.md#default-accounts) before opening access.

For repeat publication, use the same deploy command after preparing the application.
Back up data and restrict access before updates. See [hosting details](../docs/installation_project.md#shared-hosting).
