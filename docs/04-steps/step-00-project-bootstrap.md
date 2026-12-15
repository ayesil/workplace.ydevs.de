# Step 00 — Project bootstrap & quality toolchain

> **Goal:** A clean repository where *any* change is automatically checked against every quality gate, the app runs locally with one command, and a "hello" build is deployed to staging on All-Inkl.
> **Why now:** Premium quality is impossible to add later. The toolchain, rules and pipeline must exist before the first feature.
> **Prerequisites:** none (first step)
> **Modules touched:** Shared (skeleton only)
> **Ideas included:** —
> **Module spec:** not needed (infrastructure step). Decisions go into ADR-0002 and ADR-0003.

---

## Scope

**In scope**

- Git repository, branch protection and templates
- DDEV local environment matching production
- Symfony skeleton + React/Vite skeleton in one repo
- All quality tooling (backend + frontend) with the strictest settings
- CI pipeline with every gate from [testing rules §6](../01-rules/06-testing-rules.md#6-ci-pipeline-all-must-pass) (stubs where a suite is still empty)
- All-Inkl hosting verification and a staging deployment pipeline
- Health endpoint, security headers, error page, structured logging

**Out of scope (deferred)**

- Authentication, tenants and permissions → Step 01
- Design tokens and components → Step 02 (Step 00 uses an unstyled placeholder page)
- Production deployment → Step 10

## Deliverables

1. Repository `ayesil/workplace.ydevs.de` with a protected `main`.
2. `ddev start` → working app at `https://workplace.ddev.site` (API + SPA).
3. GitHub Actions CI with all gates green on an empty skeleton.
4. Staging at `https://staging.workplace.ydevs.de` showing the placeholder page and `/health`.
5. ADR-0002 verification checklist completed and ADR-0003 versions pinned.

---

## Checklist

### P — Product & governance

- [x] S00-P01 The `docs/` folder is committed as the first commit (this documentation).
- [x] S00-P02 Root `README.md` has the project intro, quick start (≤ 10 lines) and links into `docs/`.
- [x] S00-P03 `.github/copilot-instructions.md` created as a thin pointer to `docs/01-rules/` and `docs/04-steps/PROGRESS.md` (no duplicated rules).
- [x] S00-P04 `.github/pull_request_template.md` copied from [templates/pull-request-template.md](../templates/pull-request-template.md).
- [x] S00-P05 Issue templates: bug (with severity S0–S4), feature, decision.
- [x] S00-P06 `CODEOWNERS`, `LICENSE` (proprietary notice), `SECURITY.md` (how to report vulnerabilities).
- [x] S00-P07 GitHub labels: `step:NN`, `severity:S0–S4`, `module:<name>`, `type:*`. _Done on 2026-12-14: created `step:00`–`step:29`, `severity:S0`–`severity:S4`, `module:shared`, `module:platform`, and the three types used by the issue forms (`type:bug`, `type:feature`, `type:decision`). The issue form labels match the created labels._

### B — Backend skeleton

- [x] S00-B01 Symfony (latest stable) project on PHP 8.5; the version is pinned in [ADR-0003](../02-architecture/adr/0003-application-stack.md). _Done: Symfony 8.2.1._
- [x] S00-B02 Packages: ORM pack, Migrations, Messenger, Scheduler, Workflow, Security, RateLimiter, Uid, Validator, Serializer, Mailer, Monolog, Nelmio API Doc (or equivalent), Flysystem bundle, `brick/money`.
- [x] S00-B03 Folder structure `src/Shared/{Domain,Application,Infrastructure}` created. The module folder convention is documented in [backend rules §2](../01-rules/02-backend-rules.md#2-module-structure).
- [x] S00-B04 Doctrine configured: UUID type, `datetime_immutable` default, UTC enforced (`date.timezone=UTC` + a DB session timezone), `utf8mb4`. _Done: UUID type via the Symfony Doctrine bridge, UTC in PHP (Kernel) and the DB session (`UtcSessionMiddleware`, tested), utf8mb4. Immutable date types are set per field from Step 01._
- [x] S00-B05 Messenger configured with the Doctrine transport + a `failed` transport. `app:cron:tick` command (runs the scheduler + consumes messages with a 50 s time limit) exists with a test. _Done: Tested in `CronTickCommandTest` (consumes the queue; overlapping ticks are skipped by a lock)._
- [x] S00-B06 Problem Details (RFC 9457) exception listener with a translation key and a request ID. Tested for 404, 405, 422 and 500 (no stack trace in prod). _Done: Tested: 404, 405 (API tests), 422, 500 without message (unit tests)._
- [x] S00-B07 `/health` (public: `{"status":"ok"}`) and `/health/ready` (token-protected: DB, storage, queue lag) endpoints with tests. _Done: Readiness checks DB, storage and a scheduler heartbeat (queue lag proxy); hidden (404) without token._
- [x] S00-B08 Security headers subscriber (HSTS, CSP with nonce, nosniff, Referrer-Policy, Permissions-Policy, frame-ancestors) with tests. _Done: Deviation: CSP without nonce. The SPA build has no inline scripts, so `script-src 'self'` is stricter than a nonce._
- [x] S00-B09 Monolog JSON formatter with `request_id` processor. A PII-scrubbing processor exists with a unit test.
- [x] S00-B10 `Clock` (PSR-20) and `IdGenerator` (UUIDv7) abstractions in `Shared` with test doubles. _Done: PSR-20 clock from `symfony/clock` (`MockClock` in tests), `IdGenerator` → UUIDv7._
- [x] S00-B11 SPA fallback controller serves `public/app/index.html` for non-API routes. API routes return JSON 404, never HTML.
- [x] S00-B12 OpenAPI generation command + committed `openapi.json` + CI drift check. _Done: `composer api:dump` / `api:check` (part of `composer qa`)._

### F — Frontend skeleton

- [x] S00-F01 `frontend/` with Vite + React + TypeScript (strict flags from [frontend rules §1](../01-rules/03-frontend-rules.md#1-stack)). _Done: TypeScript 7 with extra strict flags._
- [x] S00-F02 TanStack Router + Query, i18next (de default, en), the folder structure from [frontend rules §2](../01-rules/03-frontend-rules.md#2-folder-structure).
- [x] S00-F03 Generated API client from `openapi.json` (`npm run api:generate`) and a typed fetch wrapper with CSRF header and Problem Details parsing. _Done: `openapi-fetch` client with CSRF and Problem Details middleware (unit-tested). Types from an isolated generator (ADR-0003 amendments)._
- [x] S00-F04 Vite build outputs to `public/app/` with hashed assets and a manifest. Dev server proxies `/api` through DDEV. _Done: Dev server proxy is configured; the default local flow serves the built app through Symfony._
- [x] S00-F05 Placeholder page "Workplace — coming soon" with translation keys, `lang="de"` and a correct `<title>`.
- [x] S00-F06 Storybook initialised (empty) with the a11y addon and interaction tests enabled. _Done: Storybook 11 with the a11y addon (`a11y.test: 'error'`), play-function interaction tests run in Vitest through portable stories, and the project cockpit (overview + document browser). Runs as a DDEV daemon at `https://workplace.ddev.site:6006`._
- [x] S00-F07 PWA manifest + icons placeholder (the service worker comes later).

### A — AI

- [x] S00-A01 N/A for features. Confirm that the `src/AI` folder will be created in Step 07 and that no AI SDK is installed yet. _Done: N/A: no AI SDK installed; `src/AI` arrives in Step 07._

### S — Security & privacy

- [x] S00-S01 `.gitignore` covers `.env.local`, `.env.*.local`, `.env.deploy.local`, `server.local.md`, `var/`, `vendor/`, `node_modules/`, `public/app/`, storage and IDE files.
- [x] S00-S02 `.env` contains only non-secret defaults. Runtime secrets use ignored `.env.local` files in DDEV and `shared/.env.local` (mode 600, outside the document root) on All-Inkl; GitHub Environment secrets hold deployment credentials. The Symfony secrets vault is not used (ADR-0002). _Done: `deploy:check_env` validates required keys and file permissions._
- [x] S00-S03 gitleaks runs in CI on every branch push and pull request (full history). _Done: `Secret scan (gitleaks)` passed on branch `chatgpt-codex` at `815b59f`._
- [x] S00-S04 Dependabot or Renovate configured for Composer, npm and GitHub Actions (weekly, grouped).
- [x] S00-S05 `composer audit` and `npm audit` are in CI.
- [x] S00-S06 Staging is protected with HTTP basic auth or an IP allowlist until Step 10, and `robots.txt` contains `Disallow: /`. _Done: KAS Verzeichnisschutz protects the stable `/workplace.ydevs.de/staging/` directory; unauthenticated `/` and `/health` return 401, and valid Basic Auth returns 200. `robots.txt` disallows all._

### T — Tests & quality tooling

- [x] S00-T01 PHPUnit configured with the suites `unit`, `application`, `integration`, `api` and the group `regression`.
- [x] S00-T02 PHPStan **max** + Symfony, Doctrine and strict-rules extensions, zero errors, no baseline. _Done: 0 errors at level max, no baseline._
- [x] S00-T03 PHP-CS-Fixer (`@Symfony`, `@PER-CS`, risky), Rector (PHP 8.5 + Symfony sets), both clean.
- [x] S00-T04 Deptrac with layer rules (Domain/Application/Infrastructure/UI) and module rules (initially only `Shared`). _Done: 0 violations._
- [x] S00-T05 Infection configured for `src/*/Domain` (threshold enforced from Step 01). _Done: Configured for `src` (82 mutants, 57 killed); the Domain MSI threshold starts in Step 01 when Domain code exists._
- [x] S00-T06 Vitest + Testing Library + coverage thresholds. _Done: Thresholds 75 %; current coverage 96 % lines._
- [x] S00-T07 ESLint (typescript-eslint strict-type-checked, react-hooks, jsx-a11y, boundaries, import order) + Prettier, both clean. _Done: Done with **Oxlint** (type-aware, react, jsx-a11y, import, vitest) instead of ESLint, see ADR-0003 amendments._
- [x] S00-T08 Playwright with Chromium, WebKit and a mobile project + axe. A smoke test (`@step-00`) checks the placeholder page and `/health`. _Done: 15 tests pass (3 projects)._
- [x] S00-T09 `size-limit` configured with the budgets from [frontend rules §5](../01-rules/03-frontend-rules.md#5-performance-budgets). _Done: 121 kB of 200 kB._
- [x] S00-T10 Translation check script (de = en keys, no unused keys) in CI. _Done: checks locale parity, missing keys and unused static keys, including template-literal keys. Frontend CI passed on `88fd802`._
- [x] S00-T11 Factories/fixtures framework installed (Foundry) with a `TenantA/TenantB` placeholder plan documented. _Done: Foundry is installed; Step 01 defines `TenantA` and `TenantB` fixtures for the first tenant-owned resources._
- [x] S00-T12 Pre-commit hooks (CaptainHook or Husky + lint-staged) run fast checks: CS-Fixer, ESLint and Prettier on staged files. _Done: CaptainHook installed: commit-msg (Conventional Commits) and pre-commit (CS-Fixer, Oxlint, Prettier)._

### O — Ops & DevOps

- [x] S00-O01 **DDEV** config (mirrors the proven ID project): PHP 8.5, `webserver_type: nginx-fpm`, **MariaDB 10.11** (same as All-Inkl production 10.11.19), `nodejs_version: "24"`, Mailpit, a cron emulation for `app:cron:tick`. _Done: Plus PCOV and Playwright browsers in the web image._
- [x] S00-O02 One-command setup: `ddev start && ddev composer setup` (install, migrate, seed, build frontend). Documented in the README. _Done: Verified from empty databases: 7 s._
- [x] S00-O03 Composer scripts: `setup`, `test`, `qa` (all static checks), `fix`; npm scripts: `dev`, `build`, `test`, `test:e2e`, `lint`, `api:generate`, `i18n:check`, `changelog`.
- [x] S00-O04 GitHub Actions CI and branch rules: parallel jobs for backend QA, backend tests (MariaDB 10.11 service), frontend QA, frontend tests, build + size, E2E + axe, security scans. Caching for Composer and npm. Protect `main` with PR-only changes, required current checks, resolved conversations, stale approval dismissal, no force-push/delete and no bypass. _Done: Workflow runs on all branch pushes and pull requests, with SHA-pinned actions and Composer/npm caches. All five jobs pass on exact branch commit `009153a` (run `49187325042`). On 2026-12-14, GitHub created the `main` rule with PRs, one independent approval, stale approval dismissal, all five required CI checks, up-to-date branches, conversation resolution, linear history and no bypass; force-push and deletion remain disabled. Temporary draft PR #3 deliberately failed Backend QA, PHPUnit, Frontend, Gitleaks and E2E; see S00-R06._
- [x] S00-O05 **All-Inkl verification:** every item in the [ADR-0002 verification checklist](../02-architecture/adr/0002-hosting-allinkl-first.md#verification-checklist-step-00) is filled in and committed. _Done: SSH (dedicated Ed25519 key, pinned host key), PHP 8.5.13 CLI, Composer 2.11.3, CLI extensions, MariaDB 10.11.19, disk, document roots, staging TLS, release symlink deploy + rollback, URL cron (1 min). By product-owner decision on 2026-12-14 the remaining measurements moved to the steps that need them: SMTP hourly limit → S01-O05, PHP-FPM limits → S04-O06, SSE/streaming → S07-O07, live TLS → S10 production setup._
- [x] S00-O05a Disk quota resolved (space freed by the product owner on 2026-12-11). Disk usage is still added to monitoring (see S00-O10).
- [x] S00-O05b SSH deploy key set up: a **dedicated** Ed25519 key for Workplace CI (not reused from the ID project), authorised on All-Inkl only. The host key is pinned in `KAS_KNOWN_HOSTS`. Hostname, SSH user and account path are stored only in GitHub environment secrets and the git-ignored `server.local.md` / `.env.deploy.local`. _Done: GitHub's `staging` and `live` environments contain the approved deploy host, user, base path, dedicated key and pinned host key. Staging HTTP Basic Auth secrets are stored only in the `staging` environment. SSH preflight succeeded in Actions run `49187606914`._
- [x] S00-O06 Subdomain `staging.workplace.ydevs.de` with Let's Encrypt TLS. The document root points to `…/workplace.ydevs.de/staging/current/public` (live: `…/live/current/public`). _Done: Staging release 7 deployed exact commit `009153a` and passed the authenticated `/health`, `/.well-known/security.txt` and CSP smoke checks. Actions rollback then switched `current` back to release 6 and marked release 7 as bad; the post-rollback smoke test passed. The stable staging URL still serves the Workplace SPA and health endpoints. KAS Verzeichnisschutz and the active minutely URL cron remain configured; prior automatic ticks returned healthy readiness and wrote success entries to `cron.log`. KAS document-root target matches the configured path._
- [x] S00-O07 `deploy.php` (Deployer 8, `recipe/symfony.php`) follows the [proven pattern](../02-architecture/architecture-overview.md#7-deployment-phase-1): `local_archive`, `/usr/bin/php85`, asset build + upload + chmod, `writable_mode: chmod`, shared `.env.local` + `var/log` + `var/storage`, `deploy:check_env` guard, migrations, OPcache touch, 5 releases, rollback task. _Done: Task tree verified locally; first real run is part of S00-O06/R07._
- [x] S00-O08 GitHub Actions `deploy.yml`: `main` → staging after CI success, tag `v*` → live with required reviewers, `DEPLOY_ENABLED` kill switch, SHA-pinned actions, `contents: read`, concurrency group, post-deploy smoke test (`/health`, `security.txt`). No secrets in logs. _Done: Workflow triggers and protections are configured; `DEPLOY_ENABLED` is true. Manual staging deploy of exact commit `009153a` and rollback both succeeded, including authenticated post-action smoke checks (runs `49187606914` and `49187862905`). Live has reviewer `ayesil`, with self-review allowed; no live deployment was run._
- [x] S00-O09 Cron on All-Inkl runs `app:cron:tick` every minute (or the minimum interval). Verify through the log entry and the `/health/ready` queue lag. _Done: The owner created the active minutely KAS URL cron. Two successive one-minute checks returned readiness `ok`; heartbeat age changed 91 → 30 → 43 seconds. After release 6, KAS wrote a successful tick to the rotating `cron.log` with a 20,095 ms duration, and readiness remained healthy._
- [ ] S00-O10 External uptime monitor on `/health` (staging) with email alerts. _Status: Implemented as the scheduled GitHub Actions workflow `uptime.yml` (every 15 min, Basic Auth, 3 attempts, failure notification by GitHub e-mail; decision 2026-12-14). GitHub runs scheduled workflows only from the default branch, so this item is ticked after the first green scheduled run on `main`. A dedicated EU uptime service replaces it before live traffic (Step 10)._
- [ ] S00-O11 Error tracking project created (decision: Sentry EU or GlitchTip). The DSN is in secrets and the PII scrubber is active. _Status: Sentry EU chosen (2026-12-14); `sentry/sentry-symfony` 5.17 active in `prod` with `send_default_pii: false` and the `SentryEventScrubber` `before_send` hook (unit-tested); a real test event was accepted by Sentry (ID `d4742702aaa44fd0a682e0abd978277f`, environment `local-verification`). The DSN is set only in the staging `shared/.env.local` (mode 600), never in git. Ticked after the next staging deploy carries the bundle; live gets the DSN at its first deploy._

### D — Docs

- [x] S00-D01 ADR-0002 verification results and ADR-0003 pinned versions filled in. _Done: ADR-0003 versions pinned; ADR-0002 records all Step 00 verification results and names the steps that own the remaining measurements (see S00-O05)._
- [x] S00-D02 `docs/02-architecture/runbook.md` started: how to deploy, roll back, read logs and run cron manually.
- [x] S00-D03 `CHANGELOG.md` initialised (Conventional Commits generator configured). _Done: `conventional-changelog` with the Conventional Commits preset is configured as `ddev exec npm --prefix frontend run changelog`._
- [x] S00-D04 [PROGRESS.md](./PROGRESS.md) updated. _Done: current checklist count, CI evidence and external hosting blockers are recorded._

---

## R — Regression checks

- [x] S00-R01 A fresh clone sets up locally with the documented command(s) and the app loads. _Automated: fresh install verified._
- [x] S00-R02 `/health` returns 200 `{"status":"ok"}`. `/health/ready` without a token returns 401/404. _Automated: `PlatformEndpointsTest`, E2E._
- [x] S00-R03 Unknown `/api/*` routes return Problem Details JSON 404. Unknown app routes return the SPA shell. _Automated: `PlatformEndpointsTest`, E2E._
- [x] S00-R04 All security headers are present on HTML and API responses. _Automated: `PlatformEndpointsTest`, E2E._
- [x] S00-R05 Production mode never shows a stack trace. _Automated: `ProblemDetailsListenerTest`, prod boot._
- [x] S00-R06 CI fails when any quality gate fails (verified once by a deliberate failing PR per gate type, then reverted). _Done: Temporary draft PR #3 used synthetic-only failures. Backend QA, PHPUnit and Gitleaks failed on run `49180409030`; the frontend typecheck failed on commit `ae3dabf` in run `49180704291` and PR run `49180756526`; E2E failed in PR run `49180797417`. The clean baseline `622fd0b` passed all five jobs in run `49178831625`. The canary branch was force-reset to `622fd0b`, and PR #3 closed with no commits._
- [x] S00-R07 Staging deploy + rollback work through the pipeline. _Done: Actions run `49187606914` deployed exact commit `009153a` as release 7 and passed authenticated HTTP smoke checks. Run `49187862905` rolled back to release 6, marked release 7 bad and passed the post-rollback smoke checks._
- [x] S00-R08 Cron tick processes a test message from the queue within 2 minutes on staging. _Done: The scheduled Heartbeat message was consumed by the active KAS cron. Readiness stayed healthy across two successive one-minute intervals; after release 6 the heartbeat age was 25 seconds and the cron log recorded a successful tick._

## Demo script

1. Clone the repo on a clean machine → `ddev start && ddev composer setup` → open the app (placeholder in German, toggle to English).
2. Show `/health` and a Problem Details 404 from `/api/v1/nope`.
3. Open a PR with a deliberate PHPStan error → CI red → fix → CI green.
4. Merge → watch `deploy-staging` → open staging → check securityheaders.com.
5. Dispatch a test message → watch cron process it → show the log line with the request ID.
6. Run the rollback task → the previous release is live → roll forward.

## Exit criteria

- Every checklist item is ticked or `N/A` with a reason.
- All CI gates exist and are green. A deliberate failure was proven for each gate type.
- Staging deploy and rollback work without manual server changes.
- The [master check](./master-check.md) Parts A and D passed (Part B has no previous steps yet).

## Open questions

- Resolved 2026-12-14: Sentry EU for error tracking.
- Resolved: disk quota (space freed), deploy tooling (Deployer 8, as in the ID project).
