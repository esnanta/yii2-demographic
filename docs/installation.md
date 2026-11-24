# Installation

This page covers both routes: the Docker stack, which is what the project is developed and tested
on, and a manual installation on a web server you manage. Runtime settings are documented in
[configuration.md](configuration.md).

## Requirements

| Requirement | Notes |
| --- | --- |
| PHP 8.4 or newer | `ext-intl` and `ext-gd` are declared in `composer.json`; `pdo_mysql`, `fileinfo` and `zip` are required at runtime |
| MySQL 8.4 or newer | The test suite uses a second database on the same server |
| Node.js 24 or newer | Asset builds |
| Composer 2 | Creating and updating the project |
| Docker with Compose v2 | Only for the Docker route |

If you use [taskctl](https://github.com/taskctl/taskctl) instead of `make`, the pipelines in
`taskctl.yaml` do the same work.

## Docker installation

1. Install Docker with Compose v2.
2. Create the project:

    ```bash
    composer create-project yii2-starter-kit/yii2-starter-kit myproject.com
    cd myproject.com
    ```

    Cloning the repository works as well.

3. Create the environment file and start everything:

    ```bash
    make env     # write .env from .env.dist
    make build   # start the containers, run migrations, build assets
    ```

4. Open [http://yii2-starter-kit.localhost](http://yii2-starter-kit.localhost).

The stack publishes these endpoints:

| Service | URL or address | Notes |
| --- | --- | --- |
| frontend | http://yii2-starter-kit.localhost | |
| backend | http://backend.yii2-starter-kit.localhost | |
| api | http://api.yii2-starter-kit.localhost | Swagger UI at the root |
| storage | http://storage.yii2-starter-kit.localhost | Signed Glide image URLs, served under `/cache/...` |
| Mailpit | http://localhost:8025 | Catches every message the application sends |
| MySQL | `127.0.0.1:3306` | Database `yii2-starter-kit`, application user `ysk_dbu` / `ysk_pass`, root user `root` / `root` |

Useful commands:

```bash
make logs                             # follow the container logs
make down                             # stop the stack, which also discards the database
make build                            # recreate the schema and rebuild assets
docker compose exec console bash      # shell inside the console container
docker compose exec console php console/yii help
```

Console commands run with `docker compose exec console php console/yii <command>`. See
[console.md](console.md) for the full list.

### Hostnames

The stack answers on four `*.localhost` names. Many systems resolve them to `127.0.0.1` without
configuration. If `getent hosts yii2-starter-kit.localhost` prints nothing, add them to
`/etc/hosts`:

```text
127.0.0.1 yii2-starter-kit.localhost backend.yii2-starter-kit.localhost api.yii2-starter-kit.localhost storage.yii2-starter-kit.localhost
```

### Database data

MySQL keeps its data in an anonymous volume mounted at `/var/lib/mysql`. `make down` removes the
container, and the next `make up` starts MySQL on a new, empty volume, so the schema and your data
are gone. Run `make build` to create the schema again.

The old volume is not deleted, it is only left unreferenced, so repeated down and up cycles
accumulate volumes. `docker volume prune` removes the ones no container uses, together with their
data. This is also how you start from a clean database.

## Manual installation

Use this route when the application has to run without Docker, for example on a shared host.

1. Install the PHP and Node dependencies:

    ```bash
    composer install
    npm ci
    ```

2. Create the environment file:

    ```bash
    make env
    ```

3. Edit `.env`. At minimum set `DB_DSN`, `DB_USERNAME` and `DB_PASSWORD`, and keep the host names
   in `*_HOST_INFO` in sync with the domains your web server answers on. Every variable is listed
   in [configuration.md](configuration.md).

4. Prepare the application. This writes the cookie validation keys, makes the `runtime` and `web`
   directories writable, runs the database and RBAC migrations, and seeds the default accounts:

    ```bash
    php console/yii app/setup
    ```

5. Build the frontend assets:

    ```bash
    npm run build
    ```

6. Point your web server at the four document roots: `frontend/web`, `backend/web`, `api/web` and
   `storage/web`.

### Web server configuration

`docker/nginx/vhost.conf` is written for the Docker stack: it resolves upstreams through Docker's
embedded DNS and uses compose service names. Adapt these lines before using it elsewhere:

- remove `resolver 127.0.0.11`;
- replace `fastcgi_pass $<name>_upstream` with your PHP-FPM socket, for example
  `fastcgi_pass unix:/run/php/php8.4-fpm.sock;`;
- point `root` at your checkout instead of `/app`.

## Single domain installation

The default setup uses one subdomain per application. To serve everything from one host, change the
URL pairs in `.env`. `.env.dist` already contains this block, commented out:

```ini
FRONTEND_HOST_INFO=http://yii2-starter-kit.localhost
FRONTEND_BASE_URL=/
BACKEND_HOST_INFO=http://yii2-starter-kit.localhost
BACKEND_BASE_URL=/backend/web
STORAGE_HOST_INFO=http://yii2-starter-kit.localhost
STORAGE_BASE_URL=/storage/web
```

Save the file. The applications read `.env` on each request, so the change takes effect without a
restart, and they are reachable at `/`, `/backend/web` and `/storage/web` on the same host. Avoid
reloading with `make down`, which discards the database.

Then adjust the web server. `docker/nginx/vhost_single_domain.conf` shows the shape of that
configuration, with three caveats:

- it is Docker-oriented (`root /app`), so point `root` at your checkout;
- its `fastcgi_pass php-fpm` upstream still names the retired `app` service, so replace it with
  your PHP-FPM socket or the `console` service;
- it does not serve the API. If you need the API on the same host, set `API_HOST_INFO` to that host
  with an `API_BASE_URL` prefix and add the matching location block.

### Apache on Linux: demographic single-domain development setup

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

## Demo data

`app/demo-data` inserts random categories and articles, which is handy for a first look at the
frontend:

```bash
php console/yii app/demo-data 50
```

The argument is the number of categories and of articles, and it defaults to `10`. In Docker:

```bash
docker compose exec console php console/yii app/demo-data 50
```

## Default accounts

The seed migration `common/migrations/db/m150725_192740_seed_data.php` creates three accounts:

| Username | Password | Role |
| --- | --- | --- |
| `webmaster` | `webmaster` | `administrator` |
| `manager` | `manager` | `manager` |
| `user` | `user` | `user` |

Change or delete them before deploying to production.

