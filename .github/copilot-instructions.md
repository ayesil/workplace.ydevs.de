# Copilot instructions — Workplace

All rules live in `docs/`. Do not duplicate them here.

1. Read `docs/01-rules/00-golden-rules.md` first. It is non-negotiable.
2. Work only on the current step in `docs/04-steps/PROGRESS.md` and follow its step file in `docs/04-steps/`.
3. Follow the rule files in `docs/01-rules/` (process, backend, frontend, security, AI, testing) and the design system in `docs/03-design/design-system.md`.
4. Architecture decisions are in `docs/02-architecture/adr/`. Accepted ADRs win over the product spec.
5. Symfony 8.2 specifics are in `AGENTS.md` (root keys per component, attributes over YAML).
6. Commands: `ddev composer qa`, `ddev composer test`, `ddev exec -d /var/www/html/frontend npm run qa`, `npm run test`, `npm run test:e2e` (see `README.md`).
7. Report the commands you ran and the ones you could not run (golden rule G51).
