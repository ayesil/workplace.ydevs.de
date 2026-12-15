# Gate Report — Step 00: Project bootstrap & quality toolchain

- **Date:** 2026-12-15 (gate passed)
- **Reviewed CI commit:** `484f3c4` (branch `step00_final`, formerly `chatgpt-codex`; CI runs `49628856468` (push) and `49628869826` (pull request), all five jobs green)
- **Tag:** `step-00-done` on merge commit `0299e6c` (PR #5, merged into `main` with a merge commit)
- **Result:** ☒ PASSED ☐ FAILED — 70 / 70 items done. `main` CI green on `0299e6c` (run `49635285609`); staging deploy of `0299e6c` as release 9 with smoke test (Deploy run `49635830119`, attempt 2); Sentry test event from staging accepted; first scheduled Uptime run on `main` green (`49638287044`).

## 1. Summary

The local platform works end to end. Symfony 8.2.1 on PHP 8.5 and MariaDB 10.11 serves a JSON API (health, Problem Details, security headers, request IDs, PII-safe logs) and the built React 19 / TypeScript 7 SPA. GitHub Actions run `49178831625` passed all five jobs on `622fd0b`: backend QA, backend tests, frontend, secret scan and E2E/accessibility. Temporary draft PR #3 deliberately exercised failures in each gate type: backend QA, PHPUnit and Gitleaks failed on run `49180409030`; frontend typecheck failed on commit `ae3dabf` in runs `49180704291` and `49180756526`; E2E failed on PR run `49180797417`. The PR branch was force-reset to `622fd0b`, which closed the draft PR with no commits. The marker was synthetic and no actual credential was used. Local `ddev composer qa` passed and `ddev composer test` passed 31 tests / 115 assertions. CI runs on every branch push and pull request. The earlier PHPUnit error was caused by `tests/Application` existing locally as an empty directory, which Git does not track. A tracked `tests/Application/README.md` preserves the suite path in clean checkouts. The schema check skips only synchronization while there are no mapped ORM entities; mapping validation still runs. All-Inkl SSH, PHP CLI, Composer and CLI extensions were verified. Staging has valid Let's Encrypt TLS and serves the Workplace SPA at `/`. Release 6 runs runtime code `cf9c5a1`. KAS Verzeichnisschutz is active at the stable staging directory: `/` and `/health` return 401 without Basic Auth and 200 with it. The health endpoint and cron job use the same credentials. After that credential update, two successive automatic KAS ticks returned healthy readiness and were recorded in `cron.log`; heartbeat ages were 58 and 40 seconds. The cron log records duration and request ID, not credentials. A direct Deployer rollback to a prior release was exercised before release 6 was deployed. The original staging database password was rotated after a deploy task printed the runtime environment file; the deploy task was fixed and regression-tested so it validates configuration without printing secret values. On 2026-12-14, GitHub created the `main` branch rule with the five required CI jobs, PR review, conversation resolution, linear history and no bypass, and added the project step/severity/module/type labels. GitHub environments `staging` and `live` now contain their `APP_URL` variables; the live environment requires `ayesil` as reviewer and allows self-review. Deploy secrets are still open, so the GitHub Actions deployment has not been exercised.

Deviations from the plan: Oxlint instead of ESLint (TypeScript 7), CSP without nonce (no inline scripts), and environment files instead of the Symfony secrets vault (accepted in ADR-0002). Storybook was added after the original interim report.

## 2. Step checklist

- Items total: 70 · checked: 70 · open: 0. By product-owner decision on 2026-12-14 the remaining hosting measurements moved to S01-O05 (SMTP), S04-O06 (PHP-FPM limits) and S07-O07 (SSE).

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
| GitHub Actions staging pipeline | Manual deploy and rollback on `chatgpt-codex` | ✅ Run `49187606914` deployed exact commit `009153a` as release 7; authenticated `/health`, `/.well-known/security.txt` and CSP smoke checks passed. Run `49187862905` restored release 6, marked release 7 bad, and passed the post-rollback smoke test. Staging currently serves release 6. |

## 4. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| GitHub Actions CI, required checks, labels | All five jobs pass on `622fd0b` in run `49178831625`. Temporary draft PR #3 proved Backend QA, PHPUnit, Frontend typecheck, Gitleaks and E2E fail when given synthetic faults (runs `49180409030`, `49180704291`, `49180756526`, `49180797417`). The branch was reset to the clean baseline, and PR #3 closed with no commits. The `main` branch rule and all required checks were created in GitHub on 2026-12-14. The project labels cover all 30 steps, severities S0–S4, the active shared/platform modules and all three issue-form types. | None for S00-O04 / S00-R06 |
| Staging deploy, rollback and HTTP smoke test | GitHub Actions run `49187606914` deployed release 7 from `009153a`; run `49187862905` rolled back to release 6. Both authenticated smoke tests passed. `DEPLOY_ENABLED` and the approved environment secrets are configured. The `live` environment requires reviewer `ayesil` and allows self-review; no live deployment was run. | None for the staging pipeline. Keep live self-review and the untested live deployment as an explicit operational risk |
| Uptime monitor and error tracking | Sentry EU integrated (`prod` only, PII scrubber, unit-tested); a real test event was accepted (ID `d4742702aaa44fd0a682e0abd978277f`). The staging DSN is in `shared/.env.local`. Uptime runs as the scheduled `uptime.yml` workflow. | Merge PR #4, check the first scheduled uptime run and the first staging error event |
| securityheaders.com, Lighthouse | Staging app is deployed; external header grading remains unrun. Lighthouse CI starts in Step 02. | Run the external header review; add Lighthouse CI in Step 02 |
| Manual screen-reader pass | Placeholder page only; axe is clean | Step 02 |

## 5. Final verification (2026-12-15)

| Check | Result |
| --- | --- |
| Branch `step00_final` (formerly `chatgpt-codex`) = `main` + 37 commits, fast-forward possible | ✅ |
| CI on `484f3c4` (runs `49628856468`, `49628869826`) | ✅ 5 / 5 jobs each |
| Independent code review of `main..step00_final` | ✅ 4 findings (Sentry stack-frame arguments, deploy commit on `workflow_run`, fork/PR deploy trigger, Sentry environment default) fixed in `484f3c4` with tests |
| Local full gate after the Sentry change (`composer qa`, PHPUnit 34 tests, Infection, Vitest 31 tests, build + size, Storybook build, Playwright 15 tests, audits) | ✅ |
| gitleaks (full history) and grep for server details | ✅ no findings |
| Staging externally: HTTPS, Let's Encrypt valid until 2027-03-13, Basic Auth (401 without credentials) | ✅ |
| Live externally: Let's Encrypt valid until 2027-03-11, no app deployed yet (403/404, expected until Step 10) | ✅ |
| Sentry test event | ✅ accepted |

### After the merge to `main` (done 2026-12-15)

1. ✅ CI on `main` green (run `49635285609`); `Deploy` deployed `0299e6c` to staging as release 9 and the smoke test passed (run `49635830119`, attempt 2 — attempt 1 failed, see incident below).
2. ✅ `sentry:test` on staging accepted (event `d4d05333ab7d42318522c1dbf580024b`) → S00-O11 ticked.
3. ✅ First scheduled `Uptime` run on `main` green (run `49638287044`) → S00-O10 ticked.
4. ✅ Report PASSED, tag `step-00-done` on `0299e6c`, Step 00 ✅ and Step 01 🟡 in [PROGRESS.md](../PROGRESS.md).

### Incident during the gate: staging database access (2026-12-15)

- **What:** From 13:35 the staging application could not connect to its database (`SQLSTATE[HY000] [1045] Access denied`); `/health/ready` and the app returned 503, and the first deploy of `0299e6c` stopped at `database:migrate` (no partial release went live).
- **Cause:** the database password stored in staging `shared/.env.local` no longer matched the KAS database user (credential changed on the hosting side).
- **Fix:** the product owner set the password in KAS; the value was written to `shared/.env.local` with a script that reads it silently and changes only the password part of `DATABASE_URL` (never printed or stored locally). Connection verified, deploy re-run green.
- **Follow-ups:** (1) the uptime check now runs and would alert on such an outage; (2) the deploy log showed the database user name in the Doctrine error — Step 01 adds masking of connection errors in deploy output (S01-O06).

## 6. Reconciliation notes

- The Step 00 checklist has 70 items: 66 checked and 4 unchecked. Staging hostname, TLS, document-root target, Actions deploy and rollback, Basic Auth protection and recurring KAS cron are verified; S00-S06, S00-O05b, S00-O06, S00-O08, S00-O09, S00-R07 and S00-R08 are complete. S00-P07 is complete. S00-O04 and S00-R06 are complete after the deliberate CI failure proofs in temporary PR #3.
- The schema check is aligned with the current bootstrap state. The PHPUnit failure was caused by an untracked empty test suite directory and is fixed with a tracked README; all five jobs passed on exact branch commit `009153a` in run `49187325042`. The `main` branch protection rule is present and its required checks and policy were saved through GitHub settings. The draft PR has no independent approval yet.
- `deploy:check_env` used to print the complete runtime environment file in deployment logs. It now runs a dedicated validator that reports missing/invalid keys without values; a regression test checks that secret values never appear in output. The exposed staging DB credential was rotated immediately.
- Storybook is now present and its setup is described in the Step 00 checklist and Progress decision log.

## 7. Bugs

Fixed during the step: PHPUnit could not find `tests/Application` in clean checkouts because the local empty directory was not tracked; a README now preserves it. Also fixed: schema validation during the no-entity bootstrap phase, wrong SHAs for two GitHub Actions (verified against tags), CSP `upgrade-insecure-requests` broke WebKit on HTTP, empty `openapi.json` from `composer -q`, stale `composer.lock`, codegen `node_modules` almost committed, deploy environment validation printing secret values, and GitHub Actions ignoring its SSH-agent key. Regression tests cover the validator and SSH identity helper. Remaining risks are unverified PHP-FPM/SSE/SMTP limits, the CLI Imagick/ImageMagick warning, unverified live TLS, no external uptime/error monitor, and live environment self-review being allowed.
