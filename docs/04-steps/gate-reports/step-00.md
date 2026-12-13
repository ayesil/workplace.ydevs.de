# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-13 (interim report, reconciled during review)
- **Reviewed CI commit:** `1658952` (`chatgpt-codex`)
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: local checks and all five GitHub CI jobs pass on `943a7a7`; GitHub repository settings and release preparation remain open.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. A cron tick runs the scheduler and the queue. GitHub Actions run `49152466880` passed all five jobs on `1658952`: backend QA, backend tests (25 tests, 95 assertions), frontend, gitleaks and E2E/accessibility. The earlier PHPUnit error was caused by `tests/Application` existing locally as an empty directory, which Git does not track. A tracked `tests/Application/README.md` preserves the suite path in clean checkouts. The earlier schema failure was reproduced: there are no mapped ORM entities yet, while the Doctrine Messenger migration creates an infrastructure table, so full schema synchronization reports a mismatch. CI validates mappings and skips only that synchronization comparison while no ORM entities exist; it performs full validation as soon as a mapped entity is added. CI runs on every branch push and pull request. SSH access, PHP CLI, Composer and CLI extensions were verified on All-Inkl. A read-only check on 2026-12-13 verified a Let's Encrypt certificate on the staging hostname. SSH found that `staging/current` is a directory rather than a release symlink and that `staging/shared/.env.local` is missing. The root serves the hosting placeholder; `/health` and `/robots.txt` return 404. GitHub branch protection, staging protection and deployment remain open.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and environment files instead of the Symfony secrets vault (accepted in ADR-0002). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 55 · open: 15. The checked count matches the Step 00 checklist. Some unchecked items are partly complete; their notes describe the remaining work. The gate is still open.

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
| Cron + heartbeat | `app:cron:tick`, then `/health/ready` | ✅ database, storage, heartbeat true |
| Secrets | full-history gitleaks scan | ✅ local scan found no leaks; GitHub `Secret scan (gitleaks)` passed in run `49149738195` |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |
| All-Inkl SSH probe | Read-only SSH checks for PHP, Composer, extensions, limits, cron and live paths | ✅ local Ed25519 key authenticates; PHP CLI 8.5.13, Composer 2.11.3 and required extensions are present. CLI startup emits an Imagick/ImageMagick version warning. No SSH-user crontab is available. The owner set KAS to `/live/current/public`; remote `current` is an empty directory and `current/public` does not exist until the first release. |
| Staging HTTP probe | Read-only HTTPS requests to `/`, `/health` and `/robots.txt`; SSH path check | ⚠️ Let's Encrypt TLS is valid. `/` returns 200 with the hosting placeholder; `/health` and `/robots.txt` return 404. `staging/current` is a directory and `staging/shared/.env.local` is missing; the app release, KAS document-root target and staging protection are not verified. |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, required checks, labels | All five jobs pass on `943a7a7` in run `49149738195`. GitHub CLI/authenticated write access is unavailable in this environment, so repository branch protection and project label settings could not be verified or changed. | Configure labels and `main` protection in GitHub; verify required status checks and deliberate-failure behavior, then update S00-P07, S00-O04 and S00-R06 |
| `dep deploy staging`, rollback, smoke test | Not run. The hostname currently serves a hosting placeholder, and the staging release, document root, protected runtime configuration and CI secrets are not verified. The local SSH key is not confirmed as the dedicated CI key. | Verify the staging document root and isolated runtime/database configuration, protect staging, then run deployment, smoke test and rollback (runbook §2) |
| Cron on All-Inkl, uptime monitor, error tracking | Not verified in this review; the earlier report records these as open | Verify cron and monitoring on staging; decide Sentry EU or GlitchTip |
| securityheaders.com, Lighthouse | Need the Workplace release deployed on the public staging URL; Lighthouse CI starts in Step 02 | After the app is deployed to staging |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Reconciliation notes

- The Step 00 checklist has 70 items: 55 checked and 15 unchecked. The prior review had 54 checked and 16 unchecked.
- The schema check is aligned with the current bootstrap state. The PHPUnit failure was caused by an untracked empty test suite directory and is fixed with a tracked README; all five jobs passed on `943a7a7`. Branch protection still needs authenticated verification.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 6. Bugs

No application defect was identified. Fixed during the step: PHPUnit could not find `tests/Application` in clean checkouts because the local empty directory was not tracked; a README now preserves it. Also fixed: schema validation during the no-entity bootstrap phase, wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed. Confirm PHPUnit on the next GitHub run.
