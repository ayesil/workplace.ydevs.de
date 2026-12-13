# Changelog

All notable changes are listed here. Entries follow [Conventional Commits](https://www.conventionalcommits.org/) and are grouped by release tag (`step-NN-done`, then SemVer from `1.0.0`).

## Unreleased

### Step 00 — Project bootstrap & quality toolchain

- Symfony 8.2 API skeleton with health endpoints, Problem Details, security headers, request IDs, PII-safe JSON logging and a cron tick for scheduler and queue.
- React 19 + TypeScript 7 SPA skeleton with i18n (de, en), generated API types and a placeholder page.
- Quality gates: PHPStan max, PHP-CS-Fixer, Rector, Deptrac, PHPUnit, Infection, Oxlint (type-aware), Prettier, Vitest, Playwright + axe, size-limit, gitleaks.
- DDEV environment (PHP 8.5, MariaDB 10.11, Node 24, PCOV, Playwright), GitHub Actions CI and Deployer-based deployment to All-Inkl.
- Storybook 11 with the project cockpit: a live overview of all steps, checklists, decisions and quality evidence generated from `docs/`, a document browser with working cross-links, and component stories with interaction and accessibility tests.

### Plan changes

- Login with e-mail or personnel number + password (Steps 01, 03).
- New Step 14: Workplace SSO as identity provider for company apps such as WordPress (ADR-0006).
- New Step 15: team password vault with zero-knowledge encryption (ADR-0007).
- Former Steps 14–27 are now Steps 16–29.
