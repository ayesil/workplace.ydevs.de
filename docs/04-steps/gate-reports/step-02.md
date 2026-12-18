# Gate Report — Step 02: Design system & app shell

- **Date:** 2026-12-18 (gate passed)
- **Gate commit:** `ec38aa0` on `main` (merge commit of PR #11; PR #10 `0bb5fa8` brought Step 02). Full `bin/check` passed on it with a clean tree, 2026-12-18T17:12Z.
- **Tag:** `step-02-done` on `ec38aa0`
- **Result:** ☒ PASSED ☐ FAILED — 77 / 77 items done (S02-T08 moved to S03-T08 by product-owner decision).

## 1. Summary

Step 02 delivers the design system and the app shell:

- **Tokens:** W3C tokens → Style Dictionary → CSS variables; three theme presets (`calm-teal`, `graphite-indigo`, `warm-sage`) in light, dark and high contrast; density; module colours; contrast matrix in CI ([ADR-0012](../../02-architecture/adr/0012-token-pipeline-and-theming.md)).
- **Font:** self-hosted Inter (Latin and Latin Extended), preloaded.
- **Components:** about 50 components in `frontend/src/ui` with Storybook docs, keyboard tests, axe on every story and visual baselines.
- **Shell:** collapsible sidebar, user menu, context panel, mobile bottom bar and menu drawer, skip link, route announcements, appearance page, error pages (403, 404, 500, offline).
- **Branding:** tenant default preset, accent colour with server and client contrast check and suggestion, sanitised logo upload; audit `branding.updated`.
- **Auth screens:** restyled login, MFA, enrolment, reset, session expired; 429 countdown; invite-accept page against the Step 03 contract.
- **i18n:** ICU messages, `Intl` helpers, pseudo-locale, a German and English text for every server problem.
- **Quality gate:** `bin/check` now also runs visual regression, Lighthouse budgets, a string lint and a CSP-violation check in every E2E test.

## 2. Step checklist

- Items total: 77 · checked: 77 · open: 0.
- **S02-T08:** moved to S03-T08 by product-owner decision on 2026-12-18. The manual VoiceOver pass covers the Step 02 and Step 03 screens together; NVDA before the pilot (Step 10).

## 3. Evidence (local, DDEV, 2026-12-18)

| Gate | Command | Result |
| --- | --- | --- |
| Full gate | `bin/check` on `ec38aa0` (`main`, clean tree) | ✅ 16 checks: composer validate + audit, backend QA, migrations, PHPUnit, npm audit, API types drift, frontend QA, Vitest + coverage, build + size, Infection, Storybook build, Playwright + axe, visual regression, Lighthouse, gitleaks (history and staged) |
| Backend tests | `php bin/phpunit` | ✅ 333 tests, 3006 assertions |
| Mutation | `infection` | ✅ covered-code MSI 89 % (minimum 80 %) |
| Frontend tests | `npm run test:coverage` | ✅ 802 tests (incl. every story with axe and its play function); lines 94.8 %, branches 85.3 % |
| E2E + axe | `npx playwright test` (Chromium, WebKit, mobile) | ✅ 56 passed, 1 skipped (keyboard test on mobile); `@step-00`, `@step-01`, `@step-02`; CSP-violation fixture on every test |
| Visual regression | `npm run test:visual` | ✅ 138 screenshots: every story × light/dark/high contrast; login and home × 360/768/1024/1440 × 3 themes. Three consecutive runs without a flaky screenshot |
| Lighthouse (mobile) | `npm run lighthouse` | ✅ login 1.0 / 1.0 / 1.0, 404 1.0 / 1.0 / 1.0, home 0.98 / 1.0 / 1.0 (performance / accessibility / best practices); CLS ≤ 0.05 |
| Bundle | `npm run size` | ✅ 198.9 kB of 200 kB (gzip); sign-in forms and the shell are lazy chunks |
| i18n | `npm run i18n:check` | ✅ de = en, no unused keys, ICU syntax and argument parity, a text for each of 33 problem slugs |
| Fresh install | scratch database: `doctrine:migrations:migrate` from empty, `doctrine:schema:validate`, `app:demo:seed` twice, `app:audit:verify` | ✅ |
| Upgrade | Step 02 adds no migration (branding uses the existing `tenant_setting` table) | ✅ schema valid |

Proofs that the new checks fail when they should:

- String lint: a probe file with JSX text, `title` and `alt` literals → 3 findings.
- Problem texts: a removed text and an extra text → 2 findings.
- CSP fixture: zod without `jitless` → 2 failing smoke tests (`script-src eval`).
- Lighthouse: performance budget raised to 0.99 → `categories.performance failure, found 0.97`.
- Visual regression: the field-spacing fix changed 39 screenshots; the baselines were reviewed and updated on purpose.

### Staging (2026-12-18)

| Check | Result |
| --- | --- |
| `vendor/bin/dep deploy staging` | ✅ release 12 runs `ec38aa0`; deploy smoke test passed; migrations up to date |
| HTTP (with the staging Basic Auth, from the server) | ✅ `/health` 200, `/login` 200, `/storybook/` 200, `/api/v1/tenant/branding` 401 without session; `/health/ready` ok (database, storage, heartbeat 50 s, outbox 0) |
| Storybook (S02-O02) | ✅ `/storybook/` behind the staging Verzeichnisschutz, `X-Robots-Tag: noindex, nofollow` |
| Cache headers (S02-O03) | ✅ hashed JS and Inter WOFF2 `public, max-age=31536000, immutable`; `theme-boot.js` and favicon `public, no-cache` |
| CSP | ✅ `style-src 'self' 'nonce-…'`, `script-src 'self'` |
| Failed transport | ✅ empty |
| `app:audit:verify` | ✅ 2 chains verified |
| Log sample | ✅ last 200 lines of each recent log (408 lines): 0 e-mail addresses, 0 IPv4 addresses, 0 errors |

## 4. Master check (Part A) status

| Area | Status |
| --- | --- |
| A1 Build & static | ✅ full `bin/check` on `ec38aa0` (`main`), clean tree |
| A2 Fresh install & upgrade | ✅ see §3 |
| A3 Tests | ✅; the AI eval suite starts in Step 07 |
| A4 Security & privacy | ✅ gitleaks; rate limit on the invitation lookup (429 test); logo sanitiser test set; per-response style nonce, no `unsafe-inline`; audit metadata allow-list; no new personal fields; staging log sample clean |
| A5 Design & accessibility | ✅ design QA checklist; axe 0 on all stories and routes; keyboard E2E; visual baselines reviewed; Lighthouse budgets. manual VoiceOver pass moved to S03-T08 (product-owner decision) |
| A6 Performance | ✅ size and Lighthouse budgets; no new API endpoint on a hot path |
| A7 Operations | ✅ staging deploy of `ec38aa0` with Storybook; cache headers; health; empty failed transport |
| A8 Bugs & docs | ✅ no open S0–S2 defects; docs updated (design system, ADR-0012, guide, module map, glossary, runbook, CHANGELOG, OpenAPI) |

## 5. Commands that could not be run

| Command / check | Reason | Follow-up |
| --- | --- | --- |
| Manual VoiceOver / NVDA pass | No time for the product owner at the gate; NVDA needs Windows | S03-T08 (VoiceOver); NVDA before the pilot (Step 10) |

## 6. Findings during the step

- **Offline navigation replaced the app with the browser error page.** TanStack's lazy routes reload the window when a chunk is missing. Offline, chunk failures now show the offline page and retry when the connection returns (`lazyPage`, E2E).
- **zod probed `eval` and caused a CSP violation report** that the console did not show. Fixed with `jitless`; every E2E test now fails on a `securitypolicyviolation` event.
- **The font preload was missing in the build** (Vite drops `/src/…` links). A build plugin injects the hashed file.
- **The branding page showed English preset names in German.** Fixed; covered by the E2E test.
- **Legacy Step 01 CSS added margins to fields** and pushed the auth card off-centre on some pages. Removed; visual baselines updated.
- **A home screenshot was flaky on the merge commit `0bb5fa8`** (1988 pixels): the random E2E company name changed the width of the masked area. The visual test now writes a fixed synthetic name (`Muster GmbH`) before the capture instead of masking; three full runs without a diff.
- **Gitleaks flagged test passwords** in new tests; replaced with low-entropy passphrases.

## 7. Residual risks

- The initial bundle is 198.9 kB of 200 kB. The next shell feature needs a lazy split or a budget review.
- The accent algorithm exists in PHP and TypeScript; the shared vectors keep them equal only for the listed colours.
- Invitations are a stub until Step 03; the accept endpoint answers 404 for every token on staging and live.
- High-contrast mode uses fixed accent values, so a tenant accent has less effect there (by design).
- Screen-reader behaviour is checked only by automated tests (axe, keyboard E2E, focus and announcement tests) until the manual pass in S03-T08.
