# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-13 (interim report, reconciled during review)
- **Reviewed commit:** `3ae2cc5` (`chatgpt-codex`, aligned locally with `origin/main` at review time)
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: the local part is complete; GitHub and server items are open.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. A cron tick runs the scheduler and the queue. The earlier local checks are recorded below. The latest GitHub run at `815b59f` passed backend QA, frontend, gitleaks and E2E. Backend PHPUnit exited with code 2. The job log requires authenticated GitHub access. The same test suite passed locally on a fresh MariaDB 10.11 test database (25 tests, 95 assertions), so the CI difference remains unresolved. The earlier schema failure was reproduced: there are no mapped ORM entities yet, while the Doctrine Messenger migration creates an infrastructure table, so full schema synchronization reports a mismatch. CI now validates mappings and skips only that synchronization comparison while no ORM entities exist; it performs full validation as soon as a mapped entity is added. That check passes locally and the current GitHub run passed the backend test job's preceding schema step. CI runs on every branch push and pull request. The deploy workflow was skipped. Staging and branch-protection settings remain unverified.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and environment files instead of the Symfony secrets vault (accepted in ADR-0002). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 52 · open: 18. The checked count matches the Step 00 checklist. Some unchecked items are partly complete; their notes describe the remaining work. The gate is still open.

## 3. Evidence (local, 2026-12-13)

| Gate | Command | Result |
| --- | --- | --- |
| Fresh install | `ddev composer setup` on empty databases | ✅ 7 s, migrations from empty, frontend built |
| Composer validate + audit | `composer validate --strict`, `composer audit --locked` | ✅ (fixed advisory PKSA-s9y9-sdrj-61sj: `colinodell/json5` 3.0.0 → 3.1.1) |
| Backend static | `composer qa`: CS-Fixer, Rector, lint:container, lint:yaml, PHPStan **max**, Deptrac, OpenAPI drift | ✅ 0 errors, 0 violations |
| Schema | `doctrine:mapping:info` conditional + `doctrine:schema:validate --skip-sync --env=test` when no mapped entities exist | ✅ mapping validation passes; synchronization is intentionally deferred until entity mappings exist |
| Backend tests | `ddev composer test`; exact CI PHPUnit command on a fresh MariaDB 10.11 test database | ✅ local: 25 tests, 95 assertions; ❌ GitHub run `49131125913`: PHPUnit exited 2, log requires repository authentication |
| Regression group | `bin/phpunit --group regression` | ✅ |
| Mutation | `infection` | ✅ runs; 82 mutants, 57 killed (threshold starts in Step 01) |
| npm audit | `npm audit --audit-level=high` | ✅ |
| Frontend static | `npm run qa`: `tsc -b`, Oxlint type-aware, Prettier, locale parity, missing and unused key checks | ✅ local; new unused-key check is awaiting the next GitHub run |
| API types drift | `npm run api:generate` + `git diff` | ✅ |
| Frontend tests | `npm run test:coverage` | ✅ 7 tests, 96 % lines |
| Build + size | `npm run build`, `npm run size` | ✅ 121 kB of 200 kB (gzip) |
| E2E + axe | Playwright, Chromium + WebKit + mobile | ✅ 15 tests, 0 axe violations |
| Prod boot | `APP_ENV=prod cache:clear`, `about` | ✅ |
| Cron + heartbeat | `app:cron:tick`, then `/health/ready` | ✅ database, storage, heartbeat true |
| Secrets | full-history gitleaks scan | ✅ local scan found no leaks; GitHub `Secret scan (gitleaks)` passed at `815b59f` |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, PHPUnit logs, required checks, labels | Run `49131125913` passed backend QA, frontend, gitleaks and E2E; backend PHPUnit exited 2. The job logs and repository branch-protection settings require authenticated GitHub access. The local full-history gitleaks scan is clean. | Inspect the backend test log in GitHub, reproduce its exact failing test, and fix it; add project labels and configure `main` protection; update S00-P07, S00-O04 and S00-R06 with evidence |
| `dep deploy staging`, rollback, smoke test | Not verified in this review; the earlier report records missing staging host, deploy key and secrets | Check KAS and GitHub environment settings, then run the staging deployment and rollback gate (runbook §2) |
| Cron on All-Inkl, uptime monitor, error tracking | Not verified in this review; the earlier report records these as open | Verify cron and monitoring on staging; decide Sentry EU or GlitchTip |
| securityheaders.com, Lighthouse | Need a public staging URL; Lighthouse CI starts in Step 02 | After staging is live |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Reconciliation notes

- The Step 00 checklist has 70 items: 52 checked and 18 unchecked. The prior review had 50 checked and 20 unchecked.
- The schema check is aligned with the current bootstrap state. The latest CI run confirms the schema step and gitleaks pass; PHPUnit remains the only failing CI job. Branch protection still needs authenticated verification.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 6. Bugs

No application defect was identified in the historical local run. The current remote PHPUnit failure is unresolved because its log requires authenticated GitHub access; the same command passes locally on an empty test database. Fixed during the step: schema validation during the no-entity bootstrap phase, wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed.
