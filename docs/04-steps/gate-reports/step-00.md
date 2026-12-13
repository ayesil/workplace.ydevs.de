# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-14 (interim report, updated after deliberate CI failure proofs)
- **Reviewed CI commit:** `622fd0b` (`chatgpt-codex`; GitHub Actions run `49178831625`)
- **Tag:** not yet (`step-00-done` after the remaining items)
- **Result:** ☐ PASSED ☒ NOT YET: local QA/tests and all five GitHub CI jobs pass on `622fd0b`; temporary draft PR #3 proved the five CI gate types fail on deliberate synthetic faults. Staging release 6, rollback, KAS directory protection, protected URL tick and recurring cron are verified. GitHub labels and `main` protection are configured, and the `staging`/`live` environments have their URL variables. Deployment secrets, pipeline verification, monitoring, and remaining All-Inkl checks are open.

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. GitHub Actions run `49178831625` passed all five jobs on `622fd0b`: backend QA, backend tests, frontend, secret scan and E2E/accessibility. Temporary draft PR #3 deliberately exercised failures in each gate type: backend QA, PHPUnit and Gitleaks failed on run `49180409030`; frontend typecheck failed on commit `ae3dabf` in runs `49180704291` and `49180756526`; E2E failed on PR run `49180797417`. The PR branch was force-reset to `622fd0b`, which closed the draft PR with no commits. The marker was synthetic and no actual credential was used. Local `ddev composer qa` passed and `ddev composer test` passed 31 tests / 115 assertions. CI runs on every branch push and pull request. The earlier PHPUnit error was caused by `tests/Application` existing locally as an empty directory, which Git does not track. A tracked `tests/Application/README.md` preserves the suite path in clean checkouts. The schema check skips only synchronization while there are no mapped ORM entities; mapping validation still runs. All-Inkl SSH, PHP CLI, Composer and CLI extensions were verified. Staging has valid Let's Encrypt TLS and serves the Workplace SPA at `/`. Release 6 runs runtime code `cf9c5a1`. KAS Verzeichnisschutz is active at the stable staging directory: `/` and `/health` return 401 without Basic Auth and 200 with it. The health endpoint and cron job use the same credentials. After that credential update, two successive automatic KAS ticks returned healthy readiness and were recorded in `cron.log`; heartbeat ages were 58 and 40 seconds. The cron log records duration and request ID, not credentials. A direct Deployer rollback to a prior release was exercised before release 6 was deployed. The original staging database password was rotated after a deploy task printed the runtime environment file; the deploy task was fixed and regression-tested so it validates configuration without printing secret values. On 2026-12-14, GitHub created the `main` branch rule with the five required CI jobs, PR review, conversation resolution, linear history and no bypass, and added the project step/severity/module/type labels. GitHub environments `staging` and `live` now contain their `APP_URL` variables; the live environment requires `ayesil` as reviewer and allows self-review. Deploy secrets are still open, so the GitHub Actions deployment has not been exercised.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and environment files instead of the Symfony secrets vault (accepted in ADR-0002). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 63 · open: 7. The checked count matches the Step 00 checklist. Some unchecked items are partly complete; their notes describe the remaining work. The gate is still open.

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
| Changelog | `ddev exec -d /var/www/html/frontend npm run changelog` | ✅ Updates the marked Conventional Commits summary and keeps the hand-written step notes intact |
| Frontend QA after changelog setup | `ddev exec -d /var/www/html/frontend npm run qa` | ✅ TypeScript, Oxlint, Prettier and i18n checks pass |
| E2E + axe | Playwright, Chromium + WebKit + mobile | ✅ GitHub run `49149738195` |
| Prod boot | `APP_ENV=prod cache:clear`, `about` | ✅ |
| Cron + heartbeat | Active minutely KAS URL cron, then `/health/ready` with its health token | ✅ two successive automatic intervals returned healthy database, storage and heartbeat checks; heartbeat age changed 91 → 30 → 43 seconds |
| Secrets | full-history gitleaks scan | ✅ local scan found no leaks; GitHub `Secret scan (gitleaks)` passed in run `49149738195` |
| Deploy config | `dep tree deploy` | ✅ task order correct (not run against a server) |
| All-Inkl SSH probe | SSH checks for PHP, Composer, extensions, runtime configuration and release paths | ✅ dedicated local Ed25519 key authenticates; PHP CLI 8.5.13, Composer 2.11.3 and required extensions are present. CLI startup emits an Imagick/ImageMagick version warning. Shell crontab is unavailable; KAS provides URL cron. The live root is configured to `/live/current/public` and awaits its first release. |
| Staging HTTP probe | HTTPS requests to `/`, `/health`, `/robots.txt`, `/security.txt`, and the protected cron endpoint; SSH path check | ✅ Let's Encrypt TLS is valid. KAS Verzeichnisschutz returns 401 for `/` and `/health` without credentials and 200 with valid Basic Auth. The protected tick returns 204 with matching Basic Auth. The document root resolves through `current` to release 6. |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, required checks, labels | All five jobs pass on `622fd0b` in run `49178831625`. Temporary draft PR #3 proved Backend QA, PHPUnit, Frontend typecheck, Gitleaks and E2E fail when given synthetic faults (runs `49180409030`, `49180704291`, `49180756526`, `49180797417`). The branch was reset to the clean baseline, and PR #3 closed with no commits. The `main` branch rule and all required checks were created in GitHub on 2026-12-14. The project labels cover all 30 steps, severities S0–S4, the active shared/platform modules and all three issue-form types. | None for S00-O04 / S00-R06 |
| Staging deploy, rollback and HTTP smoke test | Direct Deployer deploy from `chatgpt-codex` and rollback were verified. Release 6 runs `cf9c5a1`. Staging is protected; the deploy workflow now supplies Basic Auth for its staging smoke tests and offers manual deploy/rollback actions. `staging` and `live` environments contain their `APP_URL` variables; `live` requires reviewer `ayesil` and allows self-review. | Store the approved deployment and staging Basic Auth secrets, set `DEPLOY_ENABLED`, then exercise both Actions pipeline paths |
| Uptime monitor and error tracking | KAS URL cron is active; two automatic heartbeat intervals were verified. No uptime monitor is configured; Sentry EU vs GlitchTip remains undecided. | Add monitor and choose an error tracker |
| securityheaders.com, Lighthouse | Staging app is deployed; external header grading remains unrun. Lighthouse CI starts in Step 02. | Run the external header review; add Lighthouse CI in Step 02 |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Reconciliation notes

- The Step 00 checklist has 70 items: 63 checked and 7 unchecked. Staging hostname, TLS, document-root target, application deployment, Basic Auth protection and recurring KAS cron are verified; S00-S06, S00-O06, S00-O09 and S00-R08 are complete. S00-P07 is complete. S00-O04 and S00-R06 are complete after the deliberate CI failure proofs in temporary PR #3.
- The schema check is aligned with the current bootstrap state. The PHPUnit failure was caused by an untracked empty test suite directory and is fixed with a tracked README; all five jobs passed on `622fd0b`. The `main` branch protection rule is now present and its required checks and policy were saved through GitHub settings.
- `deploy:check_env` used to print the complete runtime environment file in deployment logs. It now runs a dedicated validator that reports missing/invalid keys without values; a regression test checks that secret values never appear in output. The exposed staging DB credential was rotated immediately.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 6. Bugs

Fixed during the step: PHPUnit could not find `tests/Application` in clean checkouts because the local empty directory was not tracked; a README now preserves it. Also fixed: schema validation during the no-entity bootstrap phase, wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed, and the deploy environment validator printing secret values. A regression test covers the validator output. Remaining risks include unconfigured GitHub deployment secrets, open PHP-FPM/SSE/SMTP limits, and no external uptime or error monitor.
