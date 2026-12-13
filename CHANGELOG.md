# Changelog

All notable changes are listed here. Entries follow [Conventional Commits](https://www.conventionalcommits.org/) and are grouped by release tag (`step-NN-done`, then SemVer from `1.0.0`).

## Unreleased

### Step 00 — Project bootstrap & quality toolchain

- Symfony 8.2 API skeleton with health endpoints, Problem Details, security headers, request IDs, PII-safe JSON logging and a cron tick for scheduler and queue.
- React 19 + TypeScript 7 SPA skeleton with i18n (de, en), generated API types and a placeholder page.
- Quality gates: PHPStan max, PHP-CS-Fixer, Rector, Deptrac, PHPUnit, Infection, Oxlint (type-aware), Prettier, Vitest, Playwright + axe, size-limit, gitleaks.
- DDEV environment (PHP 8.5, MariaDB 10.11, Node 24, PCOV, Playwright), GitHub Actions CI and Deployer-based deployment to All-Inkl.
