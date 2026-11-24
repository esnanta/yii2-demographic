# Project installation

Project-specific deployment instructions for `yii2-demographic`. For general starter-kit installation and dependencies, see [installation.md](installation.md).

## Apache on Linux: demographic single-domain development setup

For a local checkout of this project, Apache can expose the three web roots under one
hostname without exposing the repository root. The following example uses PHP 8.4 FPM
and a checkout at `/path/to/yii2-demographic`; replace this path and the FPM socket
with the actual locations on your machine.

Set the relevant URL pairs in the local, untracked `.env`:

```dotenv
FRONTEND_HOST_INFO=http://demographic.localhost
FRONTEND_BASE_URL=/yii2-demographic
BACKEND_HOST_INFO=http://demographic.localhost
BACKEND_BASE_URL=/yii2-demographic/backend
STORAGE_HOST_INFO=http://demographic.localhost
STORAGE_BASE_URL=/yii2-demographic/storage
```

If needed, add `127.0.0.1 demographic.localhost` to `/etc/hosts`.
On Debian/Ubuntu, create or update `/etc/apache2/sites-available/yii2-demographic.conf`:

```apache
<VirtualHost *:80>
    ServerName demographic.localhost
    DocumentRoot /path/to/yii2-demographic/frontend/web

    Alias /yii2-demographic/backend /path/to/yii2-demographic/backend/web
    Alias /yii2-demographic/storage /path/to/yii2-demographic/storage/web
    Alias /yii2-demographic /path/to/yii2-demographic/frontend/web

    <Directory /path/to/yii2-demographic/frontend/web>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory /path/to/yii2-demographic/backend/web>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory /path/to/yii2-demographic/storage/web>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    DirectoryIndex index.php
    RedirectMatch 302 "^/$" "/yii2-demographic/"

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.4-fpm.sock|fcgi://localhost"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/yii2-demographic-error.log
    CustomLog ${APACHE_LOG_DIR}/yii2-demographic-access.log combined
</VirtualHost>
```

Keep the more specific backend and storage aliases before the frontend alias. Preserve
the existing application-level `.htaccess` files. This example does not configure the API.

```bash
sudo a2enmod alias dir rewrite proxy proxy_fcgi
sudo a2ensite yii2-demographic.conf
sudo apachectl configtest
sudo systemctl reload apache2
sudo apachectl -S
```

Only reload after a successful configuration test. Back up existing site configuration
before editing; remove superseded demographic VirtualHosts only after confirming that
nothing depends on them. Do not change unrelated sites. Check that PHP-FPM is running
and that Apache has the required filesystem permissions.

The expected frontend URL is `http://demographic.localhost/yii2-demographic/`.
In the verified local frontend setup, Yii detected these values automatically:

| Yii value | Expected value |
| --- | --- |
| Request base URL | `/yii2-demographic` |
| Request script URL | `/yii2-demographic/index.php` |
| URL manager base URL | `/yii2-demographic` |
| Home URL | `/yii2-demographic/` |
| Generated dashboard URL | `/yii2-demographic/site/index` |

No explicit `request.baseUrl`, `request.scriptUrl` or `homeUrl` override is needed
for this mapping. Keep Pretty URLs enabled, `showScriptName` disabled and
`site/index` as the frontend default route. Login and logout use `goHome()`.

Verify the frontend, backend, a known storage file, login/logout redirects and asset
loading after deployment. The frontend URL mapping has been confirmed on a local
Apache installation; backend, storage and authentication retesting remain separate
checks.

**Security:** This HTTP example is for local development, not a production security
configuration. Ensure no other/default VirtualHost exposes the repository or its
parent directory. Restrict executable PHP in writable upload directories, disable
directory listings, and configure HTTPS and production security separately before
public deployment.
