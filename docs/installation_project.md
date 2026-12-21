# Project installation

Project-specific deployment instructions. For general starter-kit installation and dependencies, see [installation.md](installation.md).

## Apache on Linux: single-domain development setup

For a local checkout of this project, Apache can expose the three web roots under one
hostname without exposing the repository root. The following example uses PHP 8.4 FPM
and detects the checkout path from the current working directory. Adjust the FPM
socket if your machine uses a different one.

Replace `your_project_name` with your project name (use letters, digits or hyphens,
for example `my-project`); underscores are placeholders only and should not be used
in hostnames. Set the matching URL pairs in the local, untracked `.env`:

```dotenv
FRONTEND_HOST_INFO=http://your_project_name.localhost
FRONTEND_BASE_URL=/your_project_name
BACKEND_HOST_INFO=http://your_project_name.localhost
BACKEND_BASE_URL=/your_project_name/backend
STORAGE_HOST_INFO=http://your_project_name.localhost
STORAGE_BASE_URL=/your_project_name/storage
```

### Local hostname resolution

Check whether the local hostname is already available:

```bash
PROJECT_NAME="your_project_name" # Replace with your actual project name
getent hosts "${PROJECT_NAME}.localhost"
```

If it already resolves to `127.0.0.1` or `::1`, skip the next step.
If there is no result and the hostname is not already in `/etc/hosts`, add it:

```bash
sudo cp /etc/hosts /etc/hosts.bak &&
    echo "127.0.0.1 ${PROJECT_NAME}.localhost" | sudo tee -a /etc/hosts

getent hosts "${PROJECT_NAME}.localhost"
```

If an existing entry has the wrong IP, correct it with `sudoedit /etc/hosts`
instead of adding a duplicate. No Apache restart is needed.

### Apache VirtualHost configuration

On Debian/Ubuntu, run the following commands from the repository root. They back up
an existing VirtualHost file and replace it with the single-domain configuration.
Confirm that any old project VirtualHosts in that file are no longer needed first.

```bash
# Use the PROJECT_NAME set in the hostname resolution step above.
PROJECT_ROOT="$(pwd -P)"
VHOST="/etc/apache2/sites-available/${PROJECT_NAME}.conf"

if [ "$PROJECT_NAME" != 'your_project_name' ] && \
   [[ "$PROJECT_NAME" =~ ^[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?$ ]] && \
   [ -f "$PROJECT_ROOT/frontend/web/index.php" ] && \
   [ -f "$PROJECT_ROOT/backend/web/index.php" ] && \
   [ -d "$PROJECT_ROOT/storage/web" ]; then
    if sudo test -f "$VHOST"; then
        sudo cp -a "$VHOST" "$VHOST.bak.$(date +%Y%m%d-%H%M%S)"
    fi
    sudo tee "$VHOST" > /dev/null <<EOF
<VirtualHost *:80>
    ServerName ${PROJECT_NAME}.localhost
    DocumentRoot "${PROJECT_ROOT}/frontend/web"

    Alias /${PROJECT_NAME}/backend "${PROJECT_ROOT}/backend/web"
    Alias /${PROJECT_NAME}/storage "${PROJECT_ROOT}/storage/web"
    Alias /${PROJECT_NAME} "${PROJECT_ROOT}/frontend/web"

    <Directory "${PROJECT_ROOT}/frontend/web">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory "${PROJECT_ROOT}/backend/web">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory "${PROJECT_ROOT}/storage/web">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    DirectoryIndex index.php
    RedirectMatch 302 "^/$" "/${PROJECT_NAME}/"

    <FilesMatch \\.php$>
        SetHandler "proxy:unix:/run/php/php8.4-fpm.sock|fcgi://localhost"
    </FilesMatch>

    ErrorLog \${APACHE_LOG_DIR}/${PROJECT_NAME}-error.log
    CustomLog \${APACHE_LOG_DIR}/${PROJECT_NAME}-access.log combined
</VirtualHost>
EOF
else
    echo 'Set a valid PROJECT_NAME and run from the project repository root.' >&2
fi
```

Keep the more specific backend and storage aliases before the frontend alias. Preserve
the existing application-level `.htaccess` files. This example does not configure the API.

```bash
sudo a2enmod alias dir rewrite proxy proxy_fcgi
sudo a2ensite "${PROJECT_NAME}.conf"
sudo apachectl configtest && sudo systemctl reload apache2 && sudo apachectl -S
```

Only reload after a successful configuration test. Back up existing site configuration
before editing; remove superseded project VirtualHosts only after confirming that
nothing depends on them. Do not change unrelated sites. Check that PHP-FPM is running
and that Apache has the required filesystem permissions.

The expected frontend URL is `http://your_project_name.localhost/your_project_name/`.
With this mapping, Yii should detect these values automatically (substitute your actual project name):

| Yii value | Expected value |
| --- | --- |
| Request base URL | `/your_project_name` |
| Request script URL | `/your_project_name/index.php` |
| URL manager base URL | `/your_project_name` |
| Home URL | `/your_project_name/` |
| Generated dashboard URL | `/your_project_name/site/index` |

Verify the frontend, backend, a known storage file, login/logout redirects and asset
loading after deployment. The frontend URL mapping has been confirmed on a local
Apache installation; backend, storage and authentication retesting remain separate
checks.

**Security:** This HTTP example is for local development, not a production security
configuration. Ensure no other/default VirtualHost exposes the repository or its
parent directory. Restrict executable PHP in writable upload directories, disable
directory listings, and configure HTTPS and production security separately before
public deployment.

## Shared hosting

Use a Linux hosting account with PHP CLI and web 8.4+, Apache 2.4 with rewrite
and symlink support, Bash and standard Linux utilities. Apache must permit the
deployed .htaccess directives, including Options, SetHandler and Require.

Keep the private checkout at `$HOME/repositories/yii2-demographic`. The deployment
prompts for a dedicated public directory relative to HOME. It supports a subdomain root or a subdirectory below public_html and refreshes a compatible existing target. The API is not published.

Follow the [hosting installation steps](../scripts/README.md#first-hosting-installation).

### Installing hosting tools

Run as the hosting account, without sudo, from the private checkout:

```bash
cd "$HOME/repositories/yii2-demographic"
bash scripts/hosting/install-taskctl.sh
export PATH="$HOME/.local/bin:$PATH"
hash -r
taskctl --version
```

The bootstrap installs Taskctl 1.4.2 independently of PHP, Composer and Node.js.
It verifies the upstream SHA-256 checksum and preserves existing executable tools.
Automatic installation supports Linux amd64, 386, armv6 and armv7; other architectures
require manual Taskctl installation.

Next, let Taskctl install Composer and Node.js:

```bash
taskctl -c taskctl.hosting.yaml install:tools
```

The task requires PHP CLI 8.4+, intl, gd, pdo_mysql, fileinfo and zip, Bash, curl,
tar and standard Linux utilities. It installs Composer 2 into `$HOME/.local/bin`
after verifying the installer SHA-384 checksum. The installer enables allow_url_fopen
for its own PHP invocation only; the hosting provider controls the remaining PHP
settings. Configure the appropriate PHP CLI executable in PATH and verify PHP
extensions independently of the web PHP configuration.

If Node.js 24+ or working npm is unavailable, the task installs Node.js 24.23.0
and bundled npm from the official checksummed Linux x64/arm64 distribution into a
versioned directory under `$HOME/.local`, linking node, npm and npx into .local/bin.
The official binary requires a compatible Linux runtime (glibc 2.28+); use the
hosting provider's Node selector if it cannot run. Existing conflicting user-local
tools are not overwritten.

The scripts do not modify shell startup files. Add the PATH export to the appropriate
login profile if needed. Verify PHP, Composer, Node.js, npm and Taskctl before proceeding.
The scripts do not install PHP, a database server or Apache. Composer checks the
full dependency platform requirements during application preparation.

### Database compatibility

MySQL 8.4+ is the reference database and is recommended. Other MySQL versions and
MariaDB are permitted on shared hosting; their full compatibility is not verified.
The initial environment check reports a warning for MariaDB, older MySQL versions
or an unrecognized version, without rejecting the server solely for its type or
version. A failed connection or migration must be resolved before publication.

### Initial installation

Follow the [hosting installation steps](../scripts/README.md#first-hosting-installation). Create an empty
database and user manually, then run:

```bash
taskctl -c taskctl.hosting.yaml build:env
```

Edit production .env before continuing. Existing .env is preserved by make env.

```bash
taskctl -c taskctl.hosting.yaml install
taskctl -c taskctl.hosting.yaml setup
```

The install pipeline runs Composer without development dependencies and npm ci
with build dependencies. Setup validates the production environment and database,
runs starter-kit setup, explicitly checks pending base database and RBAC migrations
(the inherited app/setup does not propagate every child exit status), applies the
separate project database and RBAC streams, and builds assets. Confirm all migrations
succeeded before publishing. Setup is for first installation only.

### Publication

```bash
taskctl -c taskctl.hosting.yaml deploy
```

Without Taskctl, run `bash scripts/hosting/deploy.sh`.

Enter a dedicated DocumentRoot relative to HOME, such as `/demographic.example.com`
or `/public_html/demographic`. Confirm the target and calculated index depth.
The interactive Taskctl task runs the Yii2 News-style phases in one Bash process to
keep the target consistent: prepare, permissions, publish, replace indexes and link storage.
Set public base URLs in .env independently of the filesystem path; use an empty
frontend base URL for a root domain, then /backend and /storage. Existing hosting
PHP configuration and certificate challenge directories are preserved; conflicting
custom rewrite rules require manual review. Cleanup is scoped to managed static directories.
Host-generated regular error_log files at web roots are preserved and blocked from HTTP
access by the published root .htaccess. Yii-generated assets, uploads, database and .env
contents are preserved. Unexpected entries or conflicting symlinks stop publication.
No dependency installation, asset build or migration runs.

Back up data and restrict access before updates. Publication is not atomic; inspect
failures before retrying. Verify routes, authentication, storage and upload protection.
