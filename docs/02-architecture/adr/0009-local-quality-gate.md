# ADR-0009 — Local quality gate instead of automatic GitHub Actions

- **Status:** Accepted
- **Date:** 2026-12-16
- **Deciders:** Abdullatif Yeşil
- **Step:** S01
- **Amends:** golden rule G2 (green checks before promotion) and the CI parts of the testing, process and quality rules

## Context

The repository is private. Automatic GitHub Actions runs (CI on every push and pull request, a staging uptime check every 15 minutes, the deploy chain) started to cost money for a single developer. The product owner decided on 2026-12-16 to stop automatic runs and to focus on programming.

The quality bar must not drop. The checks themselves are the same; only the place where they run changes.

## Decision

1. **`bin/check` is the binding quality gate.** It runs on the developer machine through DDEV and covers everything the CI pipeline covered: composer validate/audit, backend QA (CS-Fixer, Rector, container/YAML lint, PHPStan max, Deptrac, OpenAPI drift), migrations, PHPUnit, npm audit, API type drift, frontend QA (tsc, Oxlint, Prettier, i18n), Vitest with coverage, build + size budget, Infection, Storybook build, Playwright E2E + axe and gitleaks (git history plus the staged changes, so a secret is found before it is committed; exceptions are exact values in `.gitleaks.toml` or fingerprints in `.gitleaksignore`). `bin/check --quick` is the fast loop during development.
2. **G2 now reads:** all required checks pass on the exact candidate commit, proven by a green `bin/check` (full) run on that commit with a clean working tree. The pull request description contains the final `bin/check ... PASSED on <sha>` line.
3. **GitHub Actions workflows stay in the repository but run only by `workflow_dispatch`** (CI, Deploy, Uptime). Running them by hand is allowed, for example before a step gate or to deploy from GitHub.
4. **Deploy** runs from the developer machine with `vendor/bin/dep deploy staging` (and `live` from Step 10) after a green `bin/check`. The Deployer `deploy:smoke` task and the `/health` check after the deploy replace the workflow smoke test.
5. **Monitoring:** Sentry (error tracking) is not affected. The scheduled uptime check is stopped; until an external EU uptime service is set up (latest in Step 10), staging availability is checked after each deploy and at each step gate.
6. **Dependabot** runs monthly instead of weekly. `composer audit` and `npm audit` in `bin/check` still catch new advisories on every run.
7. **Branch protection on `main`:** pull request required, no required status checks (they would never run). Re-enable required checks if automatic CI is turned on again.

## Consequences

- Positive: no Actions minutes are used unless someone starts a workflow on purpose; the same checks still gate every merge.
- Negative: the gate depends on discipline — nothing stops a merge without `bin/check`. Mitigations: the PR template asks for the `bin/check` result line, pre-commit hooks run fast checks, and the master check of every step requires the full `bin/check` on the gate commit.
- Negative: no automatic availability alert for staging until an external monitor exists.
- Revisit: when a second developer joins, when the repository becomes public (Actions are free for public repositories), or before the pilot release (Step 10).
