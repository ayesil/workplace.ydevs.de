# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-13 (interim)
- **Commit:** `d6dcb51` + docs update
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: the local part is complete; GitHub and server items are open.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. A cron tick runs the scheduler and the queue. All local quality gates pass with zero warnings. CI and deploy workflows are written but have not run, because the repository is not pushed yet and the staging server is not set up.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), remote secrets in `shared/.env.local` instead of the Symfony vault (decision open), Storybook not initialised yet.

## 2. Step checklist

- Items total: 70 · done: 49 · open: 21 (see the `_Status:_` notes in [step-00](../step-00-project-bootstrap.md)).

## 3. Evidence (local, 2026-12-13)

| Gate | Command | Result |
| --- | --- | --- |
| Fresh install | `ddev composer setup` on empty databases | ✅ 7 s, migrations from empty, frontend built |
| Composer validate + audit | `composer validate --strict`, `composer audit --locked` | ✅ (fixed advisory PKSA-s9y9-sdrj-61sj: `colinodell/json5` 3.0.0 → 3.1.1) |
| Backend static | `composer qa`: CS-Fixer, Rector, lint:container, lint:yaml, PHPStan **max**, Deptrac, OpenAPI drift | ✅ 0 errors, 0 violations |
| Schema | `doctrine:schema:validate` | ✅ |
| Backend tests | `bin/phpunit` (unit, integration, api) | ✅ 25 tests, 95 assertions |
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
| Secrets | gitleaks (full history + staged), grep for server details | ✅ no leaks |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, gitleaks action, required checks, labels | Repository not pushed yet | Push `main`, configure branch protection |
| `dep deploy staging`, rollback, smoke test | Staging subdomain, deploy key and secrets missing | Owner actions in KAS and GitHub (runbook §2) |
| Cron on All-Inkl, uptime monitor, error tracking | Server not set up; tracker not decided | Runbook §2, decision Sentry EU / GlitchTip |
| securityheaders.com, Lighthouse | Need a public staging URL; Lighthouse CI starts in Step 02 | After staging is live |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Bugs

None open. Fixed during the step: wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed.
