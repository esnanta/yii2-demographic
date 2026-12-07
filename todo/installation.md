# TODO — Manual Installation, Hosting Deployment and Documentation

Status: planning, 2026-12-07. Hosting implementation and runtime verification are pending.

## Goals

- Make manual installation the primary project workflow, with Taskctl as an optional runner for equivalent shell/console commands. Keep Docker as a supported secondary route.
- Adapt the [Yii2 News hosting configuration](https://github.com/esnanta/yii2-news/blob/main/taskctl.hosting.yaml) to this project without exposing the private checkout.
- Make the root README a concise, technical project guide for local and hosting installation, requirements and configuration. Link detailed documentation rather than duplicating it.
- Preserve starter-kit bootstrap, the four migration streams, existing local/Docker workflows, license and upstream attribution.

## Batch 1 — Inspect and settle deployment contract

- [x] Verify dev branch and inspect AGENTS.md, README.md, taskctl.yaml, .env.dist, application entry points, installation guides, console and testing documentation.
- [x] Inspect the Yii2 News reference; identify missing root .htaccess, hosting entry points and taskctl.hosting.yaml in this project.
- [ ] Inspect the reference rewrite/entry-point files, existing project web .htaccess files, aliases, asset paths, setup controller, Composer scripts and storage configuration before implementation.
- [ ] Confirm hosting prerequisites and URL layout. Proposed checkout: $HOME/repositories/yii2-demographic; public target: $HOME/public_html/demographic; frontend/backend/storage only, API excluded unless separately requested.
- [ ] Reconcile hosting URL prefixes with the existing local Apache aliases in docs/installation_project.md; verify Yii request, asset and storage URLs rather than assuming they match.
- [ ] Confirm owner approval of implementation scope and any material changes.

## Batch 2 — Hosting entry points and publication

- [ ] Add root .htaccess and backend/frontend/storage web index-hosting.php only if required by the verified publication design. Preserve existing index.php and local Apache behavior.
- [ ] Publish only intended web files; keep .env, vendor, application configuration and repository metadata outside public_html. Disable directory listing and executable uploads; verify rewrite and symlink support.
- [ ] Preserve persistent storage and existing unrelated public files. Validate paths and required files before changing the target; avoid unconditional recursive deletion, broad HOME permission changes and world-writable modes. Fail safely on unexpected files or symlinks.
- [ ] Check PHP syntax and review entry-point/bootstrap, asset and storage behavior.

## Batch 3 — Taskctl hosting and manual parity

- [ ] Add taskctl.hosting.yaml with hosting:deploy for publication only; hosting:install for first-time dependencies/setup/build/publication; hosting:update for dependencies, pending migrations, asset rebuild and publication.
- [ ] Keep taskctl.yaml and Docker workflows intact unless a verified defect requires a focused change.
- [ ] Require a manually configured .env and existing database; never overwrite .env or commit credentials. Check production settings, PHP 8.4+, Composer 2, MySQL 8.4+, Node.js 24+ for asset builds, extensions and hosting permissions. Verify compatibility of production Composer flags and npm build dependencies.
- [ ] Install: run app/setup, project-migrate/up and project-rbac-migrate/up in order, then build assets. Update: apply all four pending migration streams (migrate/up, rbac-migrate/up, project-migrate/up, project-rbac-migrate/up), without rerunning initial setup or resetting keys. Use noninteractive flags where supported.
- [ ] Never run fresh, dummy migrations, reset, automatic git pull or destructive database operations in hosting pipelines. Require backup and maintenance planning before production updates.
- [ ] Verify actual Taskctl pipeline syntax, failure propagation, dependency order and equivalence to direct commands. Check repeated deploys and failure before publication with disposable directories; never test destructive operations against live hosting.
- [ ] If hosting lacks Node.js, assess a documented prebuilt-asset alternative separately; do not silently skip asset builds.

## Batch 4 — Concise project README and installation documentation

- [ ] Rewrite root README in English under Yii2 Demographic identity. Retain license and upstream attribution; remove irrelevant template marketing and avoid implying an unimplemented feature is available.
- [ ] Cover requirements, manual installation (Taskctl and equivalent Composer/npm/console commands), database provisioning and .env, local web server, hosting deployment and safe updates. Docker is optional and linked, not the default.
- [ ] Document local versus production settings: YII_ENV, YII_DEBUG, DB_DSN/credentials/prefix, HOST_INFO/BASE_URL, asset linking and generated keys as applicable. Use placeholders, not real credentials. Require changing default accounts before public exposure.
- [ ] Use docs/installation_project.md for detailed local Apache and hosting instructions; retain docs/installation.md for general starter-kit/Docker reference and correct contradictory setup guidance where necessary.
- [ ] Link existing docs/configuration.md, docs/console.md, docs/console_project.md, console/components/generator/README.md, tests/README.md and relevant project guides. Do not create a duplicate console README merely for navigation.
- [ ] Exclude AGENTS.md and all todo/ links from the root README. AGENTS.md is internal agent guidance; todo/ contains temporary work plans that may be removed after completion.
- [ ] Keep dummy/reset, test database, Gii and detailed Docker procedures in their dedicated documents; link only from root README where relevant.
- [ ] Verify all relative links and commands against the implemented files.

## Batch 5 — Verification and closeout

- [ ] Review focused diffs, run YAML parsing, Taskctl validation, PHP lint and isolated filesystem deployment checks; record actual results.
- [ ] Owner-local verification: clean manual setup, console bootstrap, four migration histories, asset build, local frontend/backend/storage and authentication smoke checks.
- [ ] Owner-hosting verification: deploy and redeploy in a safe target, test existing upload preservation, URL generation, login/logout, assets and known storage file; verify private files and executable uploads cannot be served. Confirm backups and rollback procedures.
- [ ] Verify existing Docker workflow remains compatible; run relevant regression checks per tests/README.md. Do not claim unexecuted tests passed.
- [ ] Commit each coherent batch separately on dev, review remote HEAD after authorized publication, and record commit hashes, owner-reported test outcomes and outstanding limitations here.

## Progress log

- 2026-12-07 — Reference configuration and existing project documentation inspected. Roadmap requested by owner; no hosting implementation or README rewrite verified yet.
