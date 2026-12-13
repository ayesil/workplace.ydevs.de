# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-13 (interim report, reconciled during review)
- **Reviewed CI commit:** `cf9c5a1d3ab1550b4dac7d82d2c8f9f8a07b5d2b` (`chatgpt-codex`; GitHub Actions run `49161870727`)
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: local QA/tests and all five GitHub CI jobs pass on `cf9c5a1`; staging release 6, rollback, protected URL tick and recurring KAS cron are verified. The master check and Step 00 still have external blockers, including GitHub settings, staging access protection and monitoring.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. GitHub Actions run `49161870727` passed all five jobs on `cf9c5a1`: backend QA, backend tests, frontend, secret scan and E2E/accessibility. Local `ddev composer qa` passed and `ddev composer test` passed 31 tests / 115 assertions. CI runs on every branch push and pull request. The earlier PHPUnit error was caused by `tests/Application` existing locally as an empty directory, which Git does not track. A tracked `tests/Application/README.md` preserves the suite path in clean checkouts. The schema check skips only synchronization while there are no mapped ORM entities; mapping validation still runs. All-Inkl SSH, PHP CLI, Composer and CLI extensions were verified. Staging has valid Let's Encrypt TLS and serves the Workplace SPA at `/`. Release 6 runs the exact reviewed commit. `/health`, `/robots.txt` and `/security.txt` return 200. The URL cron endpoint returns 404 without credentials, 404 with incorrect Basic Auth and 204 with the staging credentials over HTTPS. The owner created the active minutely KAS cron; two successive automatic intervals returned healthy readiness, and a post-release check reported heartbeat age 25 seconds. The rotating `cron.log` recorded `Scheduled cron tick completed` with a 20,095 ms duration and request ID, without recording credentials. A direct Deployer rollback to a prior release was exercised before release 6 was deployed. The original staging database password was rotated after a deploy task printed the runtime environment file; the deploy task was fixed and regression-tested so it validates configuration without printing secret values. GitHub branch protection, staging access protection and the Actions pipeline deploy remain open.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and environment files instead of the Symfony secrets vault (accepted in ADR-0002). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 56 · open: 14. The checked count matches the Step 00 checklist. Some unchecked items are partly complete; their notes describe the remaining work. The gate is still open.

## 3. Evidence (local, 2026-12-13)

| Gate | Command | Result |
| --- | --- | --- |
| Fresh install | `ddev composer setup` on empty databases | ✅ 7 s, migrations from empty, frontend built |
| Composer validate + audit | `composer validate --strict`, `composer audit --locked` | ✅ (fixed advisory PKSA-s9y9-sdrj-61sj: `colinodell/json5` 3.0.0 → 3.1.1) |
| Backend static | `composer qa`: CS-Fixer, Rector, lint:container, lint:yaml, PHPStan **max**, Deptrac, OpenAPI drift | ✅ 0 errors, 0 violations |
| Schema | `doctrine:mapping:info` conditional + `doctrine:schema:validate --skip-sync --env=test` when no mapped entities exist | ✅ mapping validation passes; synchronization is intentionally deferred until entity mappings exist |
| Backend tests | Exact CI PHPUnit command (`--coverage-text --only-summary-for-coverage-text`) | ✅ GitHub run `49149738195`: 25 tests, 95 assertions |
| Regression group | `bin/phpunit --group regression` | ✅ |
| Mutation | `infection` | ✅ runs; 82 mutants, 57 killed (threshold starts in Step 01) |
| npm audit | `npm audit --audit-level=high` | ✅ |
| Frontend static | `npm run qa`: `tsc -b`, Oxlint type-aware, Prettier, locale parity, missing and unused key checks | ✅ local and GitHub run `49133050243` |
| API types drift | `npm run api:generate` + `git diff` | ✅ |
| Frontend tests | `npm run test:coverage` | ✅ 7 tests, 96 % lines |
| Build + size | `npm run build`, `npm run size` | ✅ 121 kB of 200 kB (gzip) |
| E2E + axe | Playwright, Chromium + WebKit + mobile | ✅ GitHub run `49149738195` |
| Prod boot | `APP_ENV=prod cache:clear`, `about` | ✅ |
| Cron + heartbeat | Active minutely KAS URL cron, then `/health/ready` with its health token | ✅ two successive automatic intervals returned healthy database, storage and heartbeat checks; heartbeat age changed 91 → 30 → 43 seconds |
| Secrets | full-history gitleaks scan | ✅ local scan found no leaks; GitHub `Secret scan (gitleaks)` passed in run `49149738195` |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |
| All-Inkl SSH probe | SSH checks for PHP, Composer, extensions, runtime configuration and release paths | ✅ dedicated local Ed25519 key authenticates; PHP CLI 8.5.13, Composer 2.11.3 and required extensions are present. CLI startup emits an Imagick/ImageMagick version warning. Shell crontab is unavailable; KAS provides URL cron. The live root is configured to `/live/current/public` and awaits its first release. |
| Staging HTTP probe | HTTPS requests to `/`, `/health`, `/robots.txt`, `/security.txt`, and the protected cron endpoint; SSH path check | ✅ Let's Encrypt TLS is valid. `/` serves the Workplace SPA, health/static endpoints return 200, cron returns 404 without valid credentials and 204 with valid HTTPS Basic Auth. The document root resolves through `current` to release 6. KAS directory protection remains open. |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, required checks, labels | All five jobs pass on `cf9c5a1` in run `49161870727`. GitHub CLI/authenticated settings access is unavailable, so branch protection, required-check policy and project labels were not verified or changed. | Configure labels and `main` protection in GitHub; verify required checks and deliberate-failure behavior, then update S00-P07, S00-O04 and S00-R06 |
| Staging deploy, rollback and HTTP smoke test | Direct Deployer deploy from `chatgpt-codex` and rollback were verified. Release 6 runs `cf9c5a1`; `/`, `/health`, `/robots.txt`, `/security.txt` return 200 and the protected tick endpoint returns expected auth statuses. | Configure GitHub environment secrets and `DEPLOY_ENABLED`, then exercise the standard Actions pipeline; configure KAS directory protection (runbook §2) |
| Uptime monitor and error tracking | KAS URL cron is active; two automatic heartbeat intervals were verified. No uptime monitor is configured; Sentry EU vs GlitchTip remains undecided. | Add monitor and choose an error tracker |
| securityheaders.com, Lighthouse | Staging app is deployed; external header grading remains unrun. Lighthouse CI starts in Step 02. | Run the external header review; add Lighthouse CI in Step 02 |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Reconciliation notes

- The Step 00 checklist has 70 items: 58 checked and 12 unchecked. Staging hostname, TLS, document-root target, application deployment and recurring KAS cron are verified; S00-O06, S00-O09 and S00-R08 are complete.
- The schema check is aligned with the current bootstrap state. The PHPUnit failure was caused by an untracked empty test suite directory and is fixed with a tracked README; all five jobs passed on `cf9c5a1`. Branch protection still needs authenticated verification.
- `deploy:check_env` used to print the complete runtime environment file in deployment logs. It now runs a dedicated validator that reports missing/invalid keys without values; a regression test checks that secret values never appear in output. The exposed staging DB credential was rotated immediately.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 6. Bugs

Fixed during the step: PHPUnit could not find `tests/Application` in clean checkouts because the local empty directory was not tracked; a README now preserves it. Also fixed: schema validation during the no-entity bootstrap phase, wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed, and the deploy environment validator printing secret values. A regression test covers the validator output. Remaining risks include public staging access until KAS directory protection is enabled, no recurring scheduler, and no external uptime/error monitor.
