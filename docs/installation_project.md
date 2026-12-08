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
creates `$HOME/public_html/demographic` for public web files only. The same installation pipeline also refreshes a compatible existing public target. The API is not published.

Follow the [README hosting installation steps](../README.md#first-hosting-installation).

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

### Initial installation

In addition to the publication requirements above, install Composer 2, Node.js 24+
and npm. Manually create a dedicated MySQL 8.4+ database and user in the hosting
control panel, grant access, and record the database name, host and credentials.
Then, from the private checkout, create the environment file only if it does not exist:

```bash
make env
```

The inherited Makefile preserves an existing regular .env. Edit .env manually before
deployment. If make is unavailable, create .env from .env.dist using the hosting file
manager without overwriting an existing configuration.

Activate the commented hosting alternatives in .env and comment out the corresponding
local/Docker values, including API_HOST_INFO. Keep one active assignment per variable.
Edit .env with the actual domain, database credentials, table prefix and other
hosting settings. Never use the news database or a test database as the target.
Confirm the database server version and privileges, and restrict web access at
the hosting/server level before installation. The base seed migration creates
accounts with known default passwords; keep the site restricted until these are
changed and the application has been verified.

After saving the actual database credentials in .env, run the same command for
initial installation and subsequent deployments:

```bash
taskctl -c taskctl.hosting.yaml deploy
```

The deploy task installs locked production Composer dependencies, checks platform
requirements, validates the environment and checks database connectivity before any
Yii console command, prepares permissions, builds assets and applies
pending migrations in all four streams. The app/set-keys action replaces only
placeholder keys; existing generated keys are preserved. Environment creation remains
separate from the installation pipeline. The inherited app/setup command is not
used by this hosting pipeline; its permission changes and child exit handling
are unsuitable for this workflow. Local setup remains unchanged.

Without Taskctl, use the same scripts in order:

```bash
bash scripts/hosting/prepare.sh && bash scripts/hosting/deploy.sh
```

A preparation failure must prevent publication. No automatic Git pull, reset or dummy
migrations are performed. Publication stages the intended web files, installs each
index-hosting.php as index.php, and links persistent storage/web/source with upload
protection. Glide cache remains private. Existing targets are checked before preparation and again
before publication. Only managed bundle, css, js and img contents are replaced;
Yii-generated assets and uploads are preserved. Unexpected entries, symlinks or a
conflicting storage link cause failure instead of removal.

Before repeat installation, back up the database, .env, uploads and public tree,
restrict access, stop concurrent writes and synchronize the private Git checkout.
Publication is not atomic. If installation fails, inspect the partial installation
and database state before retrying. Do not delete persistent data.
Verify PHP/Apache permissions, frontend/backend routes, authentication, assets,
signed storage URLs and denial of executable uploads and directory listings before
opening access. Actual hosting runtime verification is still required.
