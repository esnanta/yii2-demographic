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

Set your project name and check whether the local hostname is already available:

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
