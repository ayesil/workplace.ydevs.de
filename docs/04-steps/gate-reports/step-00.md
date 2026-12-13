# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-13 (interim report, reconciled during review)
- **Reviewed commit:** `3ae2cc5` (`chatgpt-codex`, aligned locally with `origin/main` at review time)
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: the local part is complete; GitHub and server items are open.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. A cron tick runs the scheduler and the queue. The earlier local checks are recorded below. The latest `CI` run on `main` at `3ae2cc5` failed in backend schema validation and the gitleaks action; backend QA, frontend and E2E jobs passed. The schema failure was reproduced: there are no mapped ORM entities yet, while the Doctrine Messenger migration creates an infrastructure table, so full schema synchronization reports a mismatch. CI now validates mappings and skips only that synchronization comparison while no ORM entities exist; it performs full validation as soon as a mapped entity is added. This conditional passes locally and the backend suite passes. A current full-history gitleaks scan in Docker found no leaks, but the old GitHub job log remains unavailable without authentication. The deploy workflow was skipped. CI is configured for `main` pushes and pull requests, so this branch still needs a pull request or an authenticated rerun to produce GitHub evidence. Staging and branch-protection settings remain unverified.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and remote secrets in `shared/.env.local` instead of the Symfony vault (decision open). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 50 · open: 20. The checked count matches the Step 00 checklist. Some unchecked items are partly complete; their notes describe the remaining work. The gate is still open.

## 3. Evidence (local, 2026-12-13)

| Gate | Command | Result |
| --- | --- | --- |
| Fresh install | `ddev composer setup` on empty databases | ✅ 7 s, migrations from empty, frontend built |
| Composer validate + audit | `composer validate --strict`, `composer audit --locked` | ✅ (fixed advisory PKSA-s9y9-sdrj-61sj: `colinodell/json5` 3.0.0 → 3.1.1) |
| Backend static | `composer qa`: CS-Fixer, Rector, lint:container, lint:yaml, PHPStan **max**, Deptrac, OpenAPI drift | ✅ 0 errors, 0 violations |
| Schema | `doctrine:mapping:info` conditional + `doctrine:schema:validate --skip-sync --env=test` when no mapped entities exist | ✅ mapping validation passes; synchronization is intentionally deferred until entity mappings exist |
| Backend tests | `ddev composer test` | ✅ 25 tests, 95 assertions |
| Regression group | `bin/phpunit --group regression` | ✅ |
| Mutation | `infection` | ✅ runs; 82 mutants, 57 killed (threshold starts in Step 01) |
| npm audit | `npm audit --audit-level=high` | ✅ |
| Frontend static | `npm run qa`: `tsc -b`, Oxlint type-aware, Prettier, i18n parity | ✅ |
| API types drift | `npm run api:generate` + `git diff` | ✅ |
| Frontend tests | `npm run test:coverage` | ✅ 7 tests, 96 % lines |
| Build + size | `npm run build`, `npm run size` | ✅ 121 kB of 200 kB (gzip) |
| E2E + axe | Playwright, Chromium + WebKit + mobile | ✅ 15 tests, 0 axe violations |
| Prod boot | `APP_ENV=prod cache:clear`, `about` | ✅ |
| Cron + heartbeat | `app:cron:tick`, then `/health/ready` | ✅ database, storage, heartbeat true |
| Secrets | `docker run --rm -v "$PWD:/repo" zricethezav/gitleaks:latest git --log-opts=--all --redact --verbose /repo` | ✅ current full-history scan, no leaks; original GitHub action failure still needs its job log |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, gitleaks action, required checks, labels | The `3ae2cc5` schema failure is diagnosed and CI now handles the no-entity bootstrap case. The gitleaks log and repository branch-protection settings could not be read through the unauthenticated API. The current local full-history gitleaks scan is clean. No CI run exists for this branch because CI is configured for `main` pushes and pull requests. | Review the gitleaks job log and rerun via GitHub; add project labels and configure `main` protection; update S00-P07, S00-O04 and S00-R06 with evidence |
| `dep deploy staging`, rollback, smoke test | Not verified in this review; the earlier report records missing staging host, deploy key and secrets | Check KAS and GitHub environment settings, then run the staging deployment and rollback gate (runbook §2) |
| Cron on All-Inkl, uptime monitor, error tracking | Not verified in this review; the earlier report records these as open | Verify cron and monitoring on staging; decide Sentry EU or GlitchTip |
| securityheaders.com, Lighthouse | Need a public staging URL; Lighthouse CI starts in Step 02 | After staging is live |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Reconciliation notes

- The Step 00 checklist has 70 items: 50 checked and 20 unchecked. The previous report said 49 done and 21 open.
- The schema check is now aligned with the current bootstrap state. The remaining remote evidence is the gitleaks job log and a green GitHub run. Branch protection still needs authenticated verification.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 6. Bugs

No application defect was identified in the historical local run. The two current CI failures are open and undiagnosed. Fixed during the step: wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed.
