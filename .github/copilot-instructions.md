# Copilot instructions — Workplace

All rules live in `docs/`. Do not duplicate them here.

1. Read `docs/01-rules/00-golden-rules.md` and `docs/01-rules/07-quality-management.md` first. They are binding.
2. Work only on the current step in `docs/04-steps/PROGRESS.md` and follow its step file in `docs/04-steps/`.
3. Use `docs/00-product/product-strategy.md` for current product priorities. The product specification is a broad capability catalogue; `innovation-ideas.md` is not a delivery commitment.
4. Follow the rule files in `docs/01-rules/` and the design system in `docs/03-design/design-system.md`.
5. Architecture decisions are in `docs/02-architecture/adr/`. An accepted ADR only amends a golden rule when it names that rule explicitly.
6. Symfony 8.2 specifics are in `AGENTS.md` (root keys per component, attributes over YAML).
7. Run local commands through DDEV: `ddev composer qa`, `ddev composer test`, `ddev exec -d /var/www/html/frontend npm run qa` and the frontend commands in `README.md`.
8. Report the commands you ran and the ones you could not run (golden rules G51–G52).
