# Workplace — The AI Workplace Platform

Modular, AI-powered company workspace for German SMBs: dashboard, communication, knowledge, learning, service desk, time, workplace resources, HR and more.

**All documentation lives in [`docs/`](docs/README.md).** Start with the [golden rules](docs/01-rules/00-golden-rules.md) and the [current step](docs/04-steps/PROGRESS.md).

## Quick start (local)

Requirements: [DDEV](https://ddev.com) and Docker.

```bash
git clone git@github.com:ayesil/workplace.ydevs.de.git && cd workplace.ydevs.de
ddev start
ddev composer setup        # install, migrate dev + test DB, build the frontend
open https://workplace.ddev.site
```

## Everyday commands

| Task | Command |
| --- | --- |
| **Quality gate (required before merge)** | `bin/check` (full) · `bin/check --quick` (fast loop) |
| Backend static checks | `ddev composer qa` |
| Backend tests | `ddev composer test` (regression only: `ddev composer test:regression`) |
| Apply code style fixes | `ddev composer fix` |
| Frontend checks | `ddev exec -d /var/www/html/frontend npm run qa` |
| Frontend unit tests | `ddev exec -d /var/www/html/frontend npm test` |
| Storybook (project cockpit + components) | runs automatically with `ddev start`: <https://workplace.ddev.site:6006> |
| E2E + accessibility | `ddev exec -d /var/www/html/frontend "E2E_BASE_URL=http://localhost npm run test:e2e"` |
| Regenerate API contract + TS types | `ddev composer api:dump && ddev exec -d /var/www/html/frontend npm run api:generate` |
| Run the cron tick by hand | `ddev exec php bin/console app:cron:tick --time-limit=55` |
| Deploy staging (after a green `bin/check`) | `vendor/bin/dep deploy staging` (see [runbook](docs/02-architecture/runbook.md)) |

## Stack

PHP 8.5 · Symfony 8.2 · Doctrine ORM 3 · MariaDB 10.11 · React 19 · TypeScript 7 · Vite 8 · TanStack Router/Query · Oxlint · Vitest · Playwright · Deployer 8 · All-Inkl (phase 1) — see [ADR-0002](docs/02-architecture/adr/0002-hosting-allinkl-first.md) and [ADR-0003](docs/02-architecture/adr/0003-application-stack.md).
