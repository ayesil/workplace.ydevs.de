# Gate Report — Step 01: Platform kernel

- **Date:** 2026-12-17 (gate passed)
- **Gate commit:** `119a8d2` on `main` (merge commit of PR #9 from `step01`; full `bin/check` passed on it, 2026-12-17T14:23Z)
- **Tag:** `step-01-done` on `119a8d2`
- **Result:** ☒ PASSED ☐ FAILED — 97 / 97 items done (S01-O05 moved to S04-O07). One S3 finding (login p95 on staging) is moved to S10-O09.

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

- Items total: 97 · checked: 97 · open: 0.
- **S01-O04:** done on staging, see below.
- **S01-O05:** moved to S04-O07 by product-owner decision on 2026-12-17 (needed for the SMTP budget in Step 04).
- The product owner confirmed the three decisions of 2026-12-17 (permission catalogue, reset token in the URL fragment, ADR-0010/0011).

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

### Staging (2026-12-17)

| Check | Result |
| --- | --- |
| `MFA_ENCRYPTION_KEY` in staging `shared/.env.local` | ✅ generated on the server (32 random bytes, base64); never printed or copied; previous file kept as `.env.local.bak-20261217`. The product owner backs the key up with the other stage secrets |
| `vendor/bin/dep deploy staging` | ✅ release 11 runs `119a8d2`; deploy smoke test passed |
| Migrations | ✅ current `Version20261217120452`, none unavailable |
| `app:audit:verify` | ✅ (no chains yet: no tenant on staging) |
| Failed transport | ✅ empty |
| HTTP from the server | ✅ `/health` 200 (401 without Basic Auth), `/login` 200, `/api/v1/auth/session` 200 `anonymous`, `/api/v1/me` 401 Problem Details, `/health/ready` 200 with database, storage, heartbeat (9 s) and outbox true |
| E-mail settings | ✅ KAS mailbox `workplace@ydevs.de`; `MAILER_DSN` (SMTP, port 587) and `MAILER_FROM` written by a script that read the password silently and sent it on stdin; file mode 600; previous file kept as `.env.local.bak-mailer` |
| `mailer:test` | ✅ test e-mail arrived in the mailbox |
| Reset flow (S01-O04) | ✅ staging tenant `staging-test` (owner `workplace@ydevs.de`); `POST /api/v1/auth/password/forgot` 202; e-mail "Passwort zurücksetzen" arrived with a `/password/reset#…` link; product owner set the password, signed in at `/staging-test/login` and enrolled TOTP with recovery codes |
| Break-glass (S01-O04) | ✅ account flagged as operator; `app:platform:break-glass --minutes=5` with the product owner's TOTP code; owner notice "Support-Zugriff auf Workplace Staging Test gestartet" arrived; ended with `app:platform:break-glass:end`; `break_glass.started` and `.ended` in the platform and tenant chains; `app:audit:verify` OK (2 chains) |
| Security headers | ✅ HSTS, CSP, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Frame-Options` and COOP on HTML and API responses (checked on the responses; the external securityheaders.com grade cannot pass KAS Basic Auth) |
| Log sample | ✅ last 200 lines of `prod-*.log` and `security-*.log`: 0 e-mail addresses, 0 full IPv4 addresses, 0 secret-like values. No `prod` log for 2026-12-17, so no application errors that day |
| Login p95 | ⚠️ 994 ms (budget 500 ms). Breakdown: KAS Basic Auth ~215 ms (static file 267 ms vs. 53 ms without auth), Symfony baseline ~230 ms (`/health` ~500 ms with auth), login work ~450 ms (argon2id 64 MB / t=4 measured at 205 ms). S3, moved to S10-O09 by product-owner decision |

## 4. Master check (Part A) status

| Area | Status |
| --- | --- |
| A1 Build & static | ✅ full `bin/check` on `119a8d2` (`main`), clean tree |
| A2 Fresh install & upgrade | ✅ see §3 |
| A3 Tests | ✅; the AI eval suite starts in Step 07 |
| A4 Security & privacy | ✅ gitleaks, rate limits, personal-data snapshot, audit metadata allowlist, staging log sample and security headers |
| A5 Accessibility | ✅ axe 0 violations on all Step 01 routes; keyboard use covered by E2E forms and native `<dialog>`; the product owner used sign-in, reset and MFA enrolment on staging. The manual VoiceOver pass moves to Step 02 with the styled screens (as in Step 00) |
| A6 Performance | ✅ bundle budget; ⚠️ login p95 994 ms on staging (S3, S10-O09) |
| A7 Operations | ✅ staging deploy of `119a8d2`, health, cron heartbeat, empty failed transport |
| A8 Bugs & docs | ✅ no open S0–S2 defects (one S3: login p95, S10-O09); docs updated (spec, ADRs, module map, glossary, runbook, guide, CHANGELOG) |

## 5. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| securityheaders.com grade | KAS Basic Auth protects staging, so the external scanner sees only the 401 page | Headers checked on the responses (§3); external grade on live in Step 10 |
| Manual VoiceOver pass | Step 01 screens are unstyled placeholders for the Step 02 design system | Step 02 |
| SMTP hourly limit (S01-O05) | Not needed for Step 01 | S04-O07 |

## 6. Findings during the gate review

- **Recovery codes vanished after MFA enrolment on the security page.** The MFA status reloaded and unmounted the form that held the codes. Fixed: the parent keeps the codes; covered by `security.test.tsx`.
- **The reset token was in the URL path.** Server access logs on All-Inkl would store it. It now travels in the fragment (`/password/reset#token`). Backend mail tests and E2E were updated.
- **`BreakGlassTest` depended on a clean test database.** Expired grants of earlier runs were also ended. The test now checks its own grant.
- **Dev database:** two audit chains written at 11:53 UTC fail verification. They were written before the final audit commit (11:59 UTC) during development; every chain created afterwards verifies. This is not a product defect. Reset the dev database or ignore these two chains.
- **Dev-only limits:** DDEV raises the per-IP limits for login and reset links so that the E2E suite can run repeatedly. Production limits are unchanged.

- **Login p95 on staging is 994 ms (budget 500 ms).** See §3; S3, moved to S10-O09.

## 7. Residual risks

- A database administrator can drop the audit triggers and rewrite a whole chain. Detection needs the external head-hash export (Step 10).
- Database session writes on shared hosting are not measured yet (Step 10 load check).
- Personnel-number sign-in is proven only against a test resolver until Organisation (Step 03).
- Login latency on All-Inkl is above budget until S10-O09.
- Staging keeps the test tenant `staging-test` and the operator flag on `workplace@ydevs.de`; revoke the flag with `app:platform:operator --email=workplace@ydevs.de --revoke` when it is no longer needed.
