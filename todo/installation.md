# TODO — Manual Installation, Hosting Deployment and Documentation

Status: hosting implementation and README revision completed, 2026-12-07. Runtime verification remains pending.

## Goals

- Make manual installation the primary project workflow, with Taskctl as an optional runner for equivalent shell/console commands. Keep Docker as a supported secondary route.
- Adapt the [Yii2 News hosting configuration](https://github.com/esnanta/yii2-news/blob/main/taskctl.hosting.yaml) to this project without exposing the private checkout.
- Make the root README a concise, technical project guide for local and hosting installation, requirements and configuration. Link detailed documentation rather than duplicating it.
- Preserve starter-kit bootstrap, the four migration streams, existing local/Docker workflows, license and upstream attribution.

## Batch 1 — Inspect and settle deployment contract

- [x] Verify dev branch and inspect AGENTS.md, README.md, taskctl.yaml, .env.dist, application entry points, installation guides, console and testing documentation.
- [x] Inspect the Yii2 News reference; identify missing root .htaccess, hosting entry points and taskctl.hosting.yaml in this project.
- [x] Inspect the reference rewrite/entry-point files, existing project web .htaccess files, aliases, asset paths, setup controller, Composer scripts and storage configuration before implementation.
- [ ] Confirm hosting prerequisites and URL layout. Proposed checkout: $HOME/repositories/yii2-demographic; public target: $HOME/public_html/demographic; frontend/backend/storage only, API excluded unless separately requested.
- [x] Compare hosting URL prefixes with the existing local Apache aliases and identify explicit request/asset configuration requirements.
- [ ] Verify actual Yii request, asset and storage URLs on an Apache target in Batches 2 and 5.
- [ ] Confirm owner approval of implementation scope and any material changes.

### Batch 1 findings and proposed deployment contract

- Reference: Yii2 News uses copied backend/frontend/storage web roots, hosting entry points resolving the checkout via dirname(__DIR__, 4), root rewrite rules and storage symlinks. Its unconditional cleanup and broad permissions are not adopted. Project web roots already contain local rewrite files; preserve them.
- Proposed fixed deployment layout: checkout $HOME/repositories/yii2-demographic and public target $HOME/public_html/demographic. Public HTTPS URLs: /demographic/, /demographic/backend/ and /demographic/storage/. Match local Apache alias conventions; no API publication. Actual domain, account, PHP handler, Apache AllowOverride/rewrite/symlink policy and installed versions require owner confirmation or runtime preflight.
- Use FRONTEND_BASE_URL=/demographic, BACKEND_BASE_URL=/demographic/backend, STORAGE_BASE_URL=/demographic/storage with matching HTTPS HOST_INFO values. Common bootstrap resolves filesystem aliases to the checkout and URL aliases from .env. Backend request already takes its baseUrl from .env; frontend and storage do not explicitly set it. Hosting entry points must ensure public base/script URLs and published webroot/asset paths are correct, without changing local bootstrap. Verify routing, redirects, signed Glide URLs and asset publication; reject internal rewrite loops and unintended direct internal paths.
- FrontendAsset and BackendAsset source bundles are in checkout web/bundle; webpack builds both. Keep source aliases private, set LINK_ASSETS=0 on hosting, and make the actual published assets directories writable. Build before publication; npm build tools are devDependencies (include them even with NODE_ENV=production). Composer production --no-dev is a candidate, subject to production console/web bootstrap checks; Gii/debug are development-only.
- Storage uses @storage/web/source for uploads and @storage/cache for Glide. source contains only .gitignore in Git, no dedicated .htaccess. Link persistent source instead of copying uploads; cache may remain private if no public cache link is needed by verified routes. Block PHP/other executable handlers and listings in upload paths; test against actual host policy. No unconditional deletion of existing data or unrelated paths.
- AppController::actionSetup calls set-writable, set-executable, set-keys, migrate/up and rbac-migrate/up, but does not propagate child return codes. setWritable uses suppressed chmod 0777; setKeys replaces only <generated_key> placeholders. Preserve inherited controller. For hosting, prefer explicit equivalent setup steps with checked exits, restricted writable permissions, app/set-keys and the four direct migration commands; verify generated keys, directory access and migration success. Do not rely on app/setup exit status alone. This hosting-specific deviation from the original pipeline needs owner approval; local app/setup stays unchanged.
- Production environment: YII_ENV=prod, YII_DEBUG=0, APP_MAINTENANCE=0, LINK_ASSETS=0, real DB/HTTPS settings, generated keys and default-account password changes before public exposure. Verify effective constants (env returns raw values), dependency platform requirements including PhpSpreadsheet extensions, and production console bootstrap. No secrets in Git.
- Owner supplied Yii2 News production .env as reference. Added .env.hosting.dist with the same section structure and numeric flags, localhost database, t_ prefix, /demographic URL layout, and generated-key placeholders. Domain, database names, credentials, SMTP and email values must be configured for the actual host; never reuse the news database or credentials. Docker-only variables are omitted from the hosting template. Existing .env.dist remains unchanged.
- No runtime/Apache/Taskctl tests were performed during this inspection. Local filesystem and actual hosting configuration are not available through the repository connector. Implementation and verification remain pending.

## Batch 2 — Hosting entry points and publication

- [x] Add root .htaccess using the Yii2 News rewrite directives unchanged, with English comments. Owner confirmed the GitHub and hosting reference configurations are identical.
- [x] Add backend/frontend/storage web index-hosting.php as required by publication design. Preserve existing index.php and local Apache behavior.
- [x] Implement publication of intended web files; keep .env, vendor, application configuration and repository metadata outside public_html. Disable directory listing and executable uploads; verify rewrite and symlink support.
- [x] Implement persistent storage preservation and refusal of unexpected public entries. Validate paths and required files before changing the target; avoid unconditional recursive deletion, broad HOME permission changes and world-writable modes. Fail safely on unexpected files or symlinks.
- [ ] Check PHP syntax and review entry-point/bootstrap, asset and storage behavior.

## Batch 3 — Taskctl hosting and manual parity

- [x] Add taskctl.hosting.yaml with hosting:deploy for publication only.
- [x] Add hosting:install for first-time dependencies/setup/build/publication and hosting:update for dependencies, pending migrations, asset rebuild and publication.
- [x] Keep taskctl.yaml and Docker workflows intact.
- [x] Document copying .env.dist to .env and activating hosting settings only when no .env exists, then editing actual hosting settings. hosting:install must validate configuration before deployment, generate only missing placeholder keys and never print secrets or overwrite an existing .env.
- [ ] Require a manually configured .env and existing database; never overwrite .env or commit credentials. Check production settings, PHP 8.4+, Composer 2, MySQL 8.4+, Node.js 24+ for asset builds, extensions and hosting permissions. Verify compatibility of production Composer flags and npm build dependencies.
- [x] Install: implement the checked setup sequence from Batch 1; build assets before applying migrations to reduce database changes on build failure. Update: apply all four pending migration streams (migrate/up, rbac-migrate/up, project-migrate/up, project-rbac-migrate/up), without rerunning initial setup or resetting keys. Use noninteractive flags where supported.
- [x] Exclude fresh, dummy migrations, reset and automatic git pull from hosting pipelines; document backup and maintenance prerequisites.
- [ ] Verify actual Taskctl pipeline syntax, failure propagation, dependency order and equivalence to direct commands. Check repeated deploys and failure before publication with disposable directories; never test destructive operations against live hosting.
- [x] Document that Node.js is required for install/update; deploy alone can publish an initialized application with prebuilt bundles. Off-host build automation is out of current scope.

## Batch 4 — Concise project README and installation documentation

- [x] Rewrite root README in English under Yii2 Demographic identity. Retain license and upstream attribution; remove irrelevant template marketing and avoid implying an unimplemented feature is available.
- [x] Cover requirements, manual installation (Taskctl and equivalent Composer/npm/console commands), database provisioning and .env, local web server, hosting deployment and safe updates. Docker is optional and linked, not the default.
- [x] Document local versus production settings: YII_ENV, YII_DEBUG, DB_DSN/credentials/prefix, HOST_INFO/BASE_URL, asset linking and generated keys as applicable. Use placeholders, not real credentials. Require changing default accounts before public exposure.
- [x] Use docs/installation_project.md for detailed local Apache and hosting instructions; retain docs/installation.md for general starter-kit/Docker reference and correct contradictory setup guidance where necessary.
- [x] Link existing docs/configuration.md, docs/console.md, docs/console_project.md, console/components/generator/README.md, tests/README.md and relevant project guides. Do not create a duplicate console README merely for navigation.
- [x] Exclude AGENTS.md and all todo/ links from the root README. AGENTS.md is internal agent guidance; todo/ contains temporary work plans that may be removed after completion.
- [x] Keep dummy/reset, test database, Gii and detailed Docker procedures in their dedicated documents; link only from root README where relevant.
- [x] Check all README relative link targets against repository tree and compare documented commands with existing Taskctl, console and Bash scripts; execution remains pending in Batch 5.

## Batch 5 — Verification and closeout

- [ ] Review focused diffs, run YAML parsing, Taskctl validation, PHP lint and isolated filesystem deployment checks; record actual results.
- [ ] Owner-local verification: clean manual setup, console bootstrap, four migration histories, asset build, local frontend/backend/storage and authentication smoke checks.
- [ ] Owner-hosting verification: deploy and redeploy in a safe target, test existing upload preservation, URL generation, login/logout, assets and known storage file; verify private files and executable uploads cannot be served. Confirm backups and rollback procedures.
- [ ] Verify existing Docker workflow remains compatible; run relevant regression checks per tests/README.md. Do not claim unexecuted tests passed.
- [ ] Commit each coherent batch separately on dev, review remote HEAD after authorized publication, and record commit hashes, owner-reported test outcomes and outstanding limitations here.

## Progress log

- 2026-12-07 — Reference configuration and existing project documentation inspected. Roadmap requested by owner; no hosting implementation or README rewrite verified yet.

- 2026-12-07 — Batch 1 static inspection completed for reference rewrite/entry points, project bootstrap, web configuration, asset bundles, storage, setup controller, Composer and webpack. Proposed deployment contract recorded; hosting prerequisites, owner approval of the setup deviation and runtime validation remain open.

- 2026-12-07 — Added .env.hosting.dist in commit e3252799549a18d9ff61e776e8cddfc61f88e67e following the owner-provided Yii2 News production environment. Numeric flags and configuration parity recorded; actual host values and runtime validation remain pending.

- 2026-12-07 — Added root .htaccess (6585e7cfa5979040500b0b7aa6e2ecedd51e9667). All rewrite directives match Yii2 News. Isolated Apache 2.4.68 simulation with static HTML entry points and equivalent child rewrite rules returned HTTP 200 with expected bodies for frontend/backend roots, controller routes, frontend/backend assets, storage source and cache route. Initial minimal Apache harness failed directory-index requests until mod_mime was loaded; repeat passed all eight cases. Actual PHP/Yii bootstrap, hosting configuration and upload security remain unverified. Root repository must not be used as a public document root.

- 2026-12-07 — Added three hosting entry points in commit 4f3d8dc3cc8c4077cefbda6c30dfd33b545cad99. Preserve existing local bootstrap order; resolve private checkout and configure published web aliases and request base/script URLs from environment. PHP lint passed on corresponding prepared source files and dirname path resolution checked in PHP. Actual Yii bootstrap, Apache request routing, asset publication and storage remain pending. Do not publish index-hosting.php as a second public entry point; install it as index.php only.

- 2026-12-07 — Implemented hosting:deploy (fbafddbddd08d6f710f0ecf1b004a7ea7fc507c7) using Bash and rsync with preflight, staging, explicit public file selection, scoped synchronization, protected upload symlink, private cache and permissions. YAML parse and dependency check, bash syntax, isolated first/repeated publication, data/asset preservation, permissions, and three unsafe-input rejection cases passed. Apache 2.4.68 static fixture returned HTTP 200 for frontend/backend routes, storage cache route and uploaded image; HTTP 403 for PHP/double-extension uploads and two directory listings. Fixture uses stub environment and entry points, not Yii or a PHP web handler. Git blob hashes matched the tested files. Actual Taskctl binary, production PHP handler, database/bootstrap, and real hosting permissions remain unverified. Added deployment instructions to docs/installation_project.md. Publication is not atomic; require backup and maintenance window. hosting:install and hosting:update remain pending.

- 2026-12-07 — Implemented hosting:install and hosting:update (51ad5203b65eb5a2c619c7b7ee6d9a6038fc891c), sharing publication and environment validation. Explicit setup avoids app/setup, builds before migrations, uses four checked migration commands and preserves keys on update. Install refuses an existing public target. Documented restricted access until default credentials are changed, backups and manual equivalents. Reviewed source and branch changes; no runtime tests executed in this batch. Actual Taskctl, PHP/Composer/Node compatibility, database version and migration behavior, failure propagation and hosting verification remain open.

- 2026-12-07 — Batch 4 documentation revised in 8eda2eaa4b23c68434817a9e6a69af3608f8c8b5. README prioritizes manual installation, optional Taskctl and Docker, local/hosting configuration, safe updates and permanent documentation links. General installation and configuration references aligned. All 20 README relative link occurrences resolve to existing files in the proposed tree; no AGENTS.md or todo/ links. Commands reviewed statically against repository implementation. No runtime tests performed; Batch 5 and outstanding earlier verification remain open.

- 2026-12-07 — Owner reported successful local app/setup, project-migrate/up, project-rbac-migrate/up and npm run build on Yii 2.0.55 and webpack 5.112.0. All four migration streams reported no pending migrations. Frontend compiled with one warning and backend with five warnings. Existing database only; clean installation and actual permission/key changes are not independently verified. Frontend app.js is legitimately zero bytes (source contains only a comment), exposing a defect in hosting prepare.sh's nonempty JavaScript check. Proposed focused fix: require a regular app.js file, allowing zero bytes, while retaining nonempty style.css validation. Hosting regression and owner approval of this fix remain pending.

- 2026-12-07 — Owner approved the focused bundle validation fix. Changed app.js check from -s to -f; style.css still requires nonempty content. Isolated Bash predicate tests passed for empty JS, nonempty JS, missing JS, JS directory, empty CSS and missing CSS. Full hosting workflow remains untested.

- 2026-12-07 — Owner reported both Bash syntax checks and all four PHP lint checks passed locally. Owner approved a separate no-sudo hosting tools bootstrap. Added install-tools.sh and documented user-local PATH, verified-download approach, pinned Taskctl release and existing-tool preservation. Live downloads and hosting execution remain pending.

- 2026-12-07 — Reorganized README at owner request into independent local installation/update and hosting first installation/update/redeploy workflows. Hosting steps distinguish control-panel Git/database setup from terminal commands, simplify environment settings and preserve private checkout/publication separation. No hosting runtime execution in this documentation change.

- 2026-12-07 — Owner requested one environment template. Merged commented production alternatives into .env.dist, removed the separate hosting template and updated instructions and prepare.sh error text. Existing active local/Docker assignments preserved; runtime testing remains pending.

- 2026-12-07 — Hosting owner reported PHP 8.4.28, Composer 2.9.8, Taskctl 1.4.2, Node 20.19.2, npm 10.8.2 and missing rsync. Approved user-local Node bootstrap and removal of rsync dependency. Replaced managed static tree synchronization with staged regular-file copying and scoped replacement, preserving uploads and Yii-generated assets. Added basic PHP extension checks. Real hosting downloads, full deployment and runtime regression remain pending.

- 2026-12-07 — Owner requested hosting-only environment initialization using the existing Taskctl convention. Added hosting build:env task and dedicated no-overwrite shell script, with manual equivalent. Local taskctl.yaml, .env.dist and local README instructions remain unchanged. Runtime Taskctl verification pending.

- 2026-12-07 — Owner narrowed hosting scope to first installation. Removed standalone update/redeploy pipelines and prepare modes; publication now refuses any existing target and never clears managed public directories. README and hosting guide updated. Local workflow unchanged. Runtime verification remains pending.

- 2026-12-07 — Owner clarified that hosting:install must cover repeat installation, update and redeployment without separate pipelines. Restored scoped managed-static replacement and existing-target validation, with an additional target preflight before dependency installation and migrations. Kept build:env separate, preserved existing generated keys via starter-kit placeholder-only generation, and documented backups/maintenance. Runtime verification pending.

- 2026-12-08 — Clarified manual database provisioning before environment configuration and hosting:install. Added a PDO connection check with selected-database validation before Yii console commands; errors do not print database credentials. Kept build:env independent. Live hosting verification pending.

- 2026-12-08 — Owner reported the hosting terminal still lists legacy pipelines and requested one deploy command. Replaced hosting Taskctl configuration with a single deploy task chaining preparation and publication with checked exits. Reused inherited make env, removed redundant hosting env-init script, and updated documentation. Hosting checkout must be synchronized; actual Taskctl execution remains pending.

- 2026-12-08 — Owner separated project initialization from publication. README now uses starter-kit setup and project migrations explicitly; deploy invokes only the publication script. Removed duplicate preparation script, retained publication guards and documented inherited setup exit-status limitation. Hosting runtime verification pending.

- 2026-12-08 — Owner approved the Yii2 News-style publication pipeline. Split publication into explicit Taskctl phases with shared Bash safety checks, scoped cleanup, preserved regular error_log files and HTTP denial. PHP 8.4 dependency changes deferred to local testing. Hosting verification pending.

- 2026-12-08 — Owner reported successful Symfony Mailer migration frontend/backend functional tests (37 tests, 5,591 assertions); actual SMTP delivery remains unverified. Added a narrowly scoped Sitemaped 2.0.2 nullable parameter compatibility callback; owner will register it in Composer autoload and post-autoload-dump. No Composer files changed by the agent. Local verification pending.

- 2026-12-08 — Owner approved interactive hosting target selection, calculated entry-point depth and flexible base URLs. Preserve hosting PHP configuration and private data; execute publication phases in one interactive Taskctl task. Hosting verification pending.
