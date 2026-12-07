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

## Shared hosting: publish an initialized application

The hosting publication pipeline assumes a Linux hosting account with Bash, standard Linux utilities, PHP CLI
8.4+, Apache 2.4 with rewrite and symlink support, and Taskctl (optional). Apache must
permit the deployed .htaccess directives, including Options, SetHandler and Require.
The PHP/web-server users must have the filesystem access required by the hosting account.

Keep the private checkout at `$HOME/repositories/yii2-demographic` and use
`$HOME/public_html/demographic` only for public files. Do not make the checkout a
document root. The API is not published by this pipeline.

Before publication, install dependencies, configure .env from .env.dist,
generate the application keys, complete the database and RBAC setup, change default
account credentials, and build the frontend and backend assets. See
[project console commands](console_project.md) and [general installation](installation.md).
The publication pipeline does not perform those initialization steps, migrate the
database, install dependencies, generate keys or modify .env.

From the private checkout, run:

```bash
cd "$HOME/repositories/yii2-demographic"
taskctl -c taskctl.hosting.yaml hosting:deploy
```

Without Taskctl, the equivalent publication command is:

```bash
bash scripts/hosting/deploy.sh
```

Set the three HOST_INFO values to the same HTTPS origin without a trailing slash or
path. Set FRONTEND_BASE_URL=/demographic, BACKEND_BASE_URL=/demographic/backend and
STORAGE_BASE_URL=/demographic/storage. Production publication requires YII_ENV=prod,
YII_DEBUG=0, LINK_ASSETS=0, and nonempty generated keys.

Publication stages the intended web files, installs each index-hosting.php as index.php,
and preserves Yii-generated public assets and persistent uploads. The bundle, css, js and
img directories are managed by the deployment and their contents are replaced from the
staged tree using standard Linux utilities. No rsync is required. Do not store custom files there. The script refuses
unexpected public entries, symlinks and conflicting upload configuration instead of
removing them. It links storage/web/source to the private checkout, installs an upload
.htaccess if missing, and leaves the Glide cache private. Existing upload contents and
their file permissions are not rewritten.

Back up the current deployment and persistent data, and use a maintenance window
with no concurrent deployment or uploads. Publication is not an atomic release switch:
a failure during synchronization can leave a partially updated public tree. Correct the
failure and restore the backed-up deployment or rerun the known-good checkout. The
script does not change HOME or repository parent permissions. Verify traversal, PHP
write access, the actual Apache handler, and restrictions on executable uploads on
the hosting account before public exposure.

After publishing, check the frontend and backend, login/logout redirects, a known
uploaded file, signed Glide URLs, asset loading, and denial of executable uploads and
directory listings. The real hosting environment still requires runtime verification.

### Installing hosting tools

Run the CLI bootstrap as the hosting account, without sudo:

```bash
cd "$HOME/repositories/yii2-demographic"
bash scripts/hosting/install-tools.sh
export PATH="$HOME/.local/bin:$PATH"
```

The script requires PHP CLI 8.4+, the basic PHP extensions, Bash, curl, tar and standard Linux utilities. It installs
Composer 2 and Taskctl 1.4.2 into `$HOME/.local/bin`, verifies the Composer installer SHA-384
and Taskctl release SHA-256 checksums, and preserves existing executable tools. Taskctl
is pinned to the upstream release with published checksums; automatic installation supports
Linux amd64, 386, armv6 and armv7. Other architectures require manual installation or the
Bash workflow. An incompatible existing Composer must be resolved manually.

If Node.js 24+ or working npm is unavailable, the bootstrap installs Node.js 24.23.0
and bundled npm from the official checksummed Linux x64/arm64 distribution into a
versioned directory under `$HOME/.local`, linking node, npm and npx into `.local/bin`.
Existing system tools are untouched. The official binary requires a compatible Linux
runtime (glibc 2.28+); use the hosting provider's Node selector if it cannot run.
Existing conflicting user-local tools are not overwritten.

The script does not modify shell startup files. Add the export line to the appropriate
login profile (for example ~/.bash_profile or ~/.profile) if needed. Taskctl remains optional;
if using Bash only, Composer can be installed independently following the
[official Composer instructions](https://getcomposer.org/download/). See also
[Taskctl releases](https://github.com/taskctl/taskctl/releases).

Check PHP, Composer, Node.js, npm and Taskctl (if used) before proceeding.
The script does not install PHP, MySQL or Apache, or modify application files. The
hosting provider must supply the PHP extensions, database and web server. Composer
checks the full dependency platform requirements during application preparation.

### Initial installation and updates

In addition to the publication requirements above, install Composer 2, Node.js 24+
and npm, and provision a MySQL 8.4+ database. From the private checkout, create
the environment file only if it does not exist:

```bash
taskctl -c taskctl.hosting.yaml build:env
```

Without Taskctl, run `bash scripts/hosting/env-init.sh`. Both commands preserve an
existing .env and refuse symlinks or special files. Edit .env manually before installing.

Activate the commented hosting alternatives in .env and comment out the corresponding
local/Docker values, including API_HOST_INFO. Keep one active assignment per variable.
Edit .env with the actual domain, database credentials, table prefix and other
hosting settings. Never use the news database or a test database as the target.
Confirm the database server version and privileges, and restrict web access at
the hosting/server level before installation. The base seed migration creates
accounts with known default passwords; keep the site restricted until these are
changed and the application has been verified.

Run initial installation when the public target does not yet exist:

```bash
taskctl -c taskctl.hosting.yaml hosting:install
```

For an existing installation, back up the database, uploads and deployment,
schedule maintenance and stop concurrent writes. Synchronize the checkout to the
intended release separately, then run:

```bash
taskctl -c taskctl.hosting.yaml hosting:update
```

Both workflows install locked production Composer dependencies, check platform
requirements, validate the environment, prepare writable/executable paths, build
assets using npm development build dependencies, and apply the four pending
migration streams in order (migrate/up, rbac-migrate/up, project-migrate/up,
project-rbac-migrate/up). Only initial installation calls app/set-keys, which
replaces generated-key placeholders. The inherited app/setup command is not
used by these hosting pipelines; its permission changes and child exit handling
are unsuitable for this workflow. Local setup remains unchanged.

Without Taskctl, use the same scripts in order:

```bash
bash scripts/hosting/prepare.sh install && bash scripts/hosting/deploy.sh
```

For updates, replace install with update. A preparation failure must prevent
publication. Neither workflow runs git pull, fresh/reset migrations or dummy data.
The preparation and publication steps are not a single transaction; restore
from backups if recovery requires reverting database changes. If a failed
initial deployment already created the public target, inspect the partial tree
before using the update or publication workflow. Do not delete persistent data.

Node.js is required for install/update; publication alone can use previously built
bundles and an initialized application. A separate off-host build workflow is
not yet automated. Actual Taskctl execution, production dependency compatibility,
database setup and PHP/Apache smoke tests still require owner verification.
