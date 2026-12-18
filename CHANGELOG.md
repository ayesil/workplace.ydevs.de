# Changelog

All notable changes are listed here. Entries follow [Conventional Commits](https://www.conventionalcommits.org/) and are grouped by release tag (`step-NN-done`, then SemVer from `1.0.0`).

## Unreleased

### Added

- Platform kernel (Step 01): tenants and memberships with enforced tenant isolation, sign-in with e-mail or personnel number (tenant login URL), database sessions with a session list, password reset and change, TOTP MFA with recovery codes and re-authentication, roles and permissions with templates, module entitlements, tenant security policy, transactional outbox, append-only audit log with hash chains (ADR-0010, ADR-0011), read-only break-glass access.
- Frontend: sign-in, MFA, password reset, security page, tenant switcher and session-expired dialog (German and English).
- Design system and app shell (Step 02): W3C design tokens with three theme presets (`calm-teal`, `graphite-indigo`, `warm-sage`) in light, dark and high contrast, density and module colours (ADR-0012); self-hosted Inter; UI component library with Storybook docs; app shell with collapsible sidebar, user menu, context panel, mobile bottom bar, skip link and route announcements; appearance page; error pages for 403, 404, 500 and offline.
- Tenant branding: default preset, accent colour with contrast check and suggestion, logo upload with SVG sanitising (`/api/v1/tenant/branding`, permission `tenant.branding.manage`, audit `branding.updated`).
- Invitation lookup and accept endpoints with the Step 03 contract stubbed; invite-accept page.
- German and English text for every server problem (`app:problems:dump`, `problems` namespace).
- Quality gate: visual regression of all stories and the shell, Lighthouse budgets, string lint, ICU validation, CSP-violation check in every E2E test.

### Changed

- GitHub Actions run only when started by hand; `bin/check` runs the full quality gate locally (ADR-0009).

### Security

- Styles injected at runtime need a per-response CSP nonce; zod runs without `eval` (`jitless`).
- Symfony 8.2.1 → 8.2.2: fixes the advisories published on 2026-12-16 (among them CVE-2026-151738 in `symfony/validator` and CVE-2026-151742 in `symfony/workflow`).

## step-00-done — 2026-12-15

<!-- BEGIN GENERATED COMMIT SUMMARY -->
### Features

* add protected URL cron endpoint for shared hosting ([609f9a8](https://github.com/ayesil/workplace.ydevs.de/commit/609f9a8819afeaa6fefa80930011bac6aeb1d066))
* log shared-hosting cron tick results ([cf9c5a1](https://github.com/ayesil/workplace.ydevs.de/commit/cf9c5a1d3ab1550b4dac7d82d2c8f9f8a07b5d2b))
* **quality:** detect unused translation keys ([88fd802](https://github.com/ayesil/workplace.ydevs.de/commit/88fd8024b4eebf8e08fe906979e1f6dade3cd901))
* **storybook:** add Storybook with project cockpit and component stories ([cb4a9e6](https://github.com/ayesil/workplace.ydevs.de/commit/cb4a9e65c045728c75c30282c60b8a084ba6dcce))

### Bug Fixes

* **ci:** validate empty ORM bootstrap state ([439f833](https://github.com/ayesil/workplace.ydevs.de/commit/439f833170ef734649fb501d44652412760f1a6c))
* **deploy:** use runtime validator exit status ([4d404dc](https://github.com/ayesil/workplace.ydevs.de/commit/4d404dc49c7c9cec3561e34799bb16cde540fd1c))
* **deploy:** validate runtime config without logging secrets ([8fa5138](https://github.com/ayesil/workplace.ydevs.de/commit/8fa51380455c9ce8e53eb6351e49ac529d313950))
* **test:** preserve application suite in clean checkouts ([4fa9390](https://github.com/ayesil/workplace.ydevs.de/commit/4fa93909dc02549b0967d0cadb5525c14879ee40))
<!-- END GENERATED COMMIT SUMMARY -->

### Step 00 — Project bootstrap & quality toolchain

- Symfony 8.2 API skeleton with health endpoints, Problem Details, security headers, request IDs, PII-safe JSON logging and a cron tick for scheduler and queue.
- React 19 + TypeScript 7 SPA skeleton with i18n (de, en), generated API types and a placeholder page.
- Quality gates: PHPStan max, PHP-CS-Fixer, Rector, Deptrac, PHPUnit, Infection, Oxlint (type-aware), Prettier, Vitest, Playwright + axe, size-limit, gitleaks.
- DDEV environment (PHP 8.5, MariaDB 10.11, Node 24, PCOV, Playwright), GitHub Actions CI and Deployer-based deployment to All-Inkl.
- Storybook 11 with the project cockpit: a live overview of all steps, checklists, decisions and quality evidence generated from `docs/`, a document browser with working cross-links, and component stories with interaction and accessibility tests.

- Error tracking with Sentry (EU region) in production, with a scrubber that removes personal data before sending.
- Scheduled uptime check of staging through GitHub Actions.

### Plan changes

- Login with e-mail or personnel number + password (Steps 01, 03).
- New Step 14: Workplace SSO as identity provider for company apps such as WordPress (ADR-0006).
- New Step 15: team password vault with zero-knowledge encryption (ADR-0007).
- Former Steps 14–27 are now Steps 16–29.
