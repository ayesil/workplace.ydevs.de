# Gate Report — Step 01: Platform kernel

- **Date:** 2026-12-17 (gate review started)
- **Candidate commit:** `79c423a` on branch `step01` (last full `bin/check` on `4c303f8`; `79c423a` changes documentation and one Storybook label only)
- **Tag:** — (after the merge to `main` and the staging checks below)
- **Result:** ☐ PASSED ☐ FAILED — **in gate review**: 95 / 97 items done; S01-O04 and S01-O05 need staging and the product owner.

## 1. Summary

Step 01 delivers the platform kernel:

- **Tenancy:** tenants, memberships and four-layer tenant isolation.
- **Sign-in:** e-mail address, or personnel number through the tenant login URL.
- **Sessions:** database sessions with a session list.
- **Passwords:** password policy with a breached-password check; reset and change.
- **MFA:** TOTP with recovery codes and re-authentication.
- **Permissions:** roles and permissions with templates and a delegation rule; module entitlements; tenant security policy.
- **Infrastructure:** transactional outbox; tenant-stamped messages.
- **Audit:** append-only audit log with one hash chain per tenant.
- **Support access:** read-only break-glass access.
- **Frontend:** sign-in, MFA, password reset, security page, tenant switcher and session-expired dialog, in German and English.

Decisions are recorded in ADR-0010 (database sessions) and ADR-0011 (audit hash chain). Implementation notes were added to ADR-0005.

## 2. Step checklist

- Items total: 97 · checked: 95 · open: 2.
- **S01-O04:** reset and break-glass e-mails on staging over SMTP.
- **S01-O05:** All-Inkl SMTP hourly limit, measured or confirmed by KAS support.
- Three engineering decisions of 2026-12-17 wait for product-owner confirmation:
  - a shorter permission catalogue;
  - the reset token in the URL fragment;
  - ADR-0010/0011 as written.

  See the [PROGRESS](../PROGRESS.md) decision log.

## 3. Evidence (local, DDEV, 2026-12-17)

| Gate | Command | Result |
| --- | --- | --- |
| Full gate | `bin/check` on `4c303f8`, clean tree | ✅ all 14 checks: composer validate + audit, backend QA (CS, Rector, PHPStan max, Deptrac, OpenAPI drift), migrations, PHPUnit, npm audit, API types drift, frontend QA, Vitest + coverage, build + size, Infection, Storybook build, Playwright + axe, gitleaks (history and staged) |
| Backend tests | `php bin/phpunit` | ✅ 292 tests, 2689 assertions |
| Mutation | `infection` (Domain + tenancy) | ✅ covered-code MSI 89 % (minimum 80 %) |
| Frontend tests | `npm run test:coverage` | ✅ 60 tests; lines 97.0 %, branches 86.2 % |
| E2E + axe | `npx playwright test` (Chromium, WebKit, mobile) | ✅ 33 tests: Step 00 smoke and Step 01 identity flows, 0 axe violations |
| Bundle | `npm run size` | ✅ 171.4 kB of 200 kB (gzip) |
| Fresh install | scratch database: `doctrine:migrations:migrate` from empty, `doctrine:schema:validate` | ✅ |
| Upgrade | scratch database at the `step-00-done` migration with a queued message, then migrate to head | ✅ 9 migrations, data kept, schema valid |
| Seed idempotent | `app:demo:seed` twice | ✅ (also `SeedDemoTest`) |
| Audit verify / tamper (S01-R06) | `app:audit:verify` on the seeded scratch database; manual UPDATE; UPDATE after dropping the trigger | ✅ OK; trigger rejected the change; verify reported `BROKEN at sequence 1`, exit 1 |
| Cross-tenant coverage | `TenantCoverageTest` (`app:tests:tenant-coverage`) | ✅ no entity missing |
| AI SDK | lockfile search | ✅ none installed |

## 4. Master check (Part A) status

| Area | Status |
| --- | --- |
| A1 Build & static | ✅ local; repeat on the exact `main` commit |
| A2 Fresh install & upgrade | ✅ see §3 |
| A3 Tests | ✅; the AI eval suite starts in Step 07 |
| A4 Security & privacy | ✅ local (gitleaks, rate limits, personal-data snapshot, audit metadata allowlist). **Open:** 200-line staging log sample; securityheaders.com grade on staging |
| A5 Accessibility | ✅ axe 0 violations on all Step 01 routes; keyboard use covered by E2E forms and native `<dialog>`. **Open:** manual VoiceOver pass of the sign-in and security flows (product owner) |
| A6 Performance | ✅ bundle budget. **Open:** login p95 on staging |
| A7 Operations | **Open:** staging deploy of the merge commit, health and cron after the deploy, empty failed transport |
| A8 Bugs & docs | ✅ no open S0–S2 defects; docs updated (spec, ADRs, module map, glossary, runbook, guide, CHANGELOG) |

## 5. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| Reset and break-glass e-mail on staging (S01-O04) | Deploys go from `main` only; staging `shared/.env.local` still needs `MAILER_FROM` and `MFA_ENCRYPTION_KEY` | Product owner sets the keys; merge, deploy, request a reset link on staging |
| SMTP hourly limit (S01-O05) | Needs a KAS support answer or a measurement on the hosting account | Product owner asks KAS support; record the value in ADR-0002 |
| Staging log sample, security headers grade, login p95 | Need the deployed gate commit | After the staging deploy |
| Manual screen-reader pass | Needs a person | Product owner, VoiceOver on macOS |

## 6. Findings during the gate review

- **Recovery codes vanished after MFA enrolment on the security page.** The MFA status reloaded and unmounted the form that held the codes. Fixed: the parent keeps the codes; covered by `security.test.tsx`.
- **The reset token was in the URL path.** Server access logs on All-Inkl would store it. It now travels in the fragment (`/password/reset#token`). Backend mail tests and E2E were updated.
- **`BreakGlassTest` depended on a clean test database.** Expired grants of earlier runs were also ended. The test now checks its own grant.
- **Dev database:** two audit chains written at 11:53 UTC fail verification. They were written before the final audit commit (11:59 UTC) during development; every chain created afterwards verifies. This is not a product defect. Reset the dev database or ignore these two chains.
- **Dev-only limits:** DDEV raises the per-IP limits for login and reset links so that the E2E suite can run repeatedly. Production limits are unchanged.

## 7. Residual risks

- A database administrator can drop the audit triggers and rewrite a whole chain. Detection needs the external head-hash export (Step 10).
- Database session writes on shared hosting are not measured yet (Step 10 load check).
- Personnel-number sign-in is proven only against a test resolver until Organisation (Step 03).
