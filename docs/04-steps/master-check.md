# Master Check — cumulative gate

> Run this **complete** check at the end of every step. It proves that the new step is done **and** that nothing from earlier steps has broken. A single failing item blocks the gate (golden rule G1).
>
> Copy this file's checklists into the gate report (`gate-reports/step-NN.md`) and tick them there. Do not tick them here.
>
> This check is release evidence, not proof that software contains no bugs. Record the exact candidate SHA, the `bin/check` result line, applicable manual evidence, known defects and residual risks. Use [quality management](../01-rules/07-quality-management.md) to classify risk and decide what blocks promotion.

---

## Part A — Universal quality gates (every step)

### A1. Build & static quality

- [ ] A full `bin/check` is green on the exact gate commit on `main` with a clean working tree; no check is skipped or masked ([testing rules §6](../01-rules/06-testing-rules.md#6-quality-gate-pipeline-all-applicable-checks-must-pass), [ADR-0009](../02-architecture/adr/0009-local-quality-gate.md)).
- [ ] Zero warnings: PHPStan max, Deptrac, PHP-CS-Fixer, Rector dry run, Oxlint, `tsc`, Vite build, PHP deprecations.
- [ ] `composer audit` and `npm audit --audit-level=high` show no unresolved high or critical issues (or accepted risks are documented in the gate report).
- [ ] `openapi.json` is up to date; the generated TS client has no drift.
- [ ] Translation completeness: de = en for shipped strings; unused keys are reported and removed or explicitly retained with a reason.

### A2. Fresh-install & upgrade proof

- [ ] **Fresh clone → `ddev start && ddev composer setup`** (or the documented command) produces a working app with the demo tenant in ≤ 10 minutes, following only `README.md`.
- [ ] Migrations run from an **empty database** to head without errors.
- [ ] Migrations run from the **previous step tag's schema + data** to head without errors or data loss (upgrade test).
- [ ] `doctrine:schema:validate` passes.
- [ ] Seed/fixture command is idempotent.

### A3. Tests

- [ ] Full backend suite (unit, application, integration, API) passes.
- [ ] Full frontend suite (Vitest, Storybook interaction tests) passes.
- [ ] Full Playwright E2E suite passes, **including all `@step-NN` regression tags of previous steps**, on Chromium, WebKit and a mobile viewport.
- [ ] **Cross-tenant suite** passes. Every tenant-owned resource is covered (the coverage report lists none missing).
- [ ] Permission tests cover every protected operation's allow and deny paths. Public routes and cross-tenant cases use their documented 401/403/404 contract.
- [ ] Mutation score on `Domain/` ≥ 80 %. Coverage did not decrease in any module.
- [ ] AI eval suite passes hard gates (0 permission leaks, 0 successful injections, citation precision 100 %) — from Step 07.

### A4. Security & privacy

- [ ] No secrets in the repository (gitleaks scan on full history).
- [ ] Security headers verified on staging (securityheaders.com grade ≥ A) — from Step 00 staging.
- [ ] Rate limits verified on login, reset, invitations, AI and uploads.
- [ ] The personal-data registry (`#[PersonalData]`) covers all new fields. Export and deletion tooling includes them — from Step 03.
- [ ] Audit events exist for all new sensitive actions, and the audit log contains no secrets or content.
- [ ] Logs sampled from staging contain no personal content (manual sample of 200 lines).
- [ ] Works-council information sheet generated for new employee-related modules — from Step 03.

### A5. Design, UX & accessibility

- [ ] [Design QA checklist](../03-design/design-system.md#10-design-qa-checklist-used-at-every-gate) passed for all new screens.
- [ ] axe: 0 violations on all routes (automated).
- [ ] Manual screen-reader pass (VoiceOver + NVDA) for the new flows.
- [ ] Keyboard-only pass for the new flows.
- [ ] Visual regression baselines are reviewed; no unintended diffs in earlier screens.
- [ ] Route-specific Lighthouse budgets and field performance targets pass on stable, repeatable runs — from Step 02. Scores are recorded as diagnostics, not used as a single quality proxy.

### A6. Performance

- [ ] Frontend budgets met (size-limit, LCP/INP/CLS) ([frontend rules §5](../01-rules/03-frontend-rules.md#5-performance-budgets)).
- [ ] API p95 budgets met on staging for the key endpoints of all modules.
- [ ] No N+1 queries (query-count assertions green).
- [ ] Queue lag p95 < 2 min on staging during the demo script (from Step 04; < 10 s after Step 13).

### A7. Operations (from Step 00 staging / Step 10 production)

- [ ] Staging deployment of the gate commit succeeded through the standard pipeline (no manual hotfixes on the server).
- [ ] Rollback was tested (symlink switch back to the previous release) — at least at every **phase end** (Steps 04, 10, 12, 13, 15, 17, 21, 24, 27, 29).
- [ ] Backup + **restore test** passed on a scratch database — from Step 10, at every gate.
- [ ] Health endpoints green; error tracking shows no new unresolved errors from the gate test run.
- [ ] Cron/scheduler and queue workers are running; no messages in the failed transport.

### A8. Bugs & documentation

- [ ] **No open S0, S1 or S2 defects** in any module. Every accepted S3/S4 defect has an owner, impact, workaround where relevant and follow-up. No security, privacy, tenant-isolation or data-integrity defect is accepted as ordinary residual risk.
- [ ] All docs touched by the step are updated: product strategy when priorities change, module spec, ADRs, module map, glossary, OpenAPI and CHANGELOG as applicable.
- [ ] Open questions of the step are resolved or explicitly moved to a later step with a note.
- [ ] Risk class, verification evidence and any unrun checks are recorded; a passing gate does not claim that the release is bug-free.

---

## Part B — Regression ledger (all completed steps)

For **every** step marked ✅ in [PROGRESS.md](./PROGRESS.md), re-verify its **section R (Regression checks)**. Most are automated through Playwright/API tests tagged `@step-NN`. Run backend checks via `ddev composer test:regression`; run frontend/E2E checks via the documented `ddev exec` commands in the [README](../../README.md), then confirm manually the items marked *(manual)*. Use the same database engine version as production.

| Step | R-section | Automated tag | Result |
| --- | --- | --- | --- |
| 00 | [R](./step-00-project-bootstrap.md#r--regression-checks) | `@step-00` | ☐ |
| 01 | [R](./step-01-platform-kernel.md#r--regression-checks) | `@step-01` | ☐ |
| 02 | [R](./step-02-design-system-app-shell.md#r--regression-checks) | `@step-02` | ☐ |
| 03 | [R](./step-03-organisation-admin.md#r--regression-checks) | `@step-03` | ☐ |
| 04 | [R](./step-04-workspace-essentials.md#r--regression-checks) | `@step-04` | ☐ |
| 05 | [R](./step-05-announcements.md#r--regression-checks) | `@step-05` | ☐ |
| 06 | [R](./step-06-documents-knowledge.md#r--regression-checks) | `@step-06` | ☐ |
| 07 | [R](./step-07-ai-assistant.md#r--regression-checks) | `@step-07` | ☐ |
| 08 | [R](./step-08-learning.md#r--regression-checks) | `@step-08` | ☐ |
| 09 | [R](./step-09-assessments.md#r--regression-checks) | `@step-09` | ☐ |
| 10 | [R](./step-10-pilot-release.md#r--regression-checks) | `@step-10` | ☐ |
| 11 | [R](./step-11-messaging.md#r--regression-checks) | `@step-11` | ☐ |
| 12 | [R](./step-12-work-calendar-surveys.md#r--regression-checks) | `@step-12` | ☐ |
| 13 | [R](./step-13-infrastructure-upgrade.md#r--regression-checks) | `@step-13` | ☐ |
| 14 | [R](./step-14-identity-provider-sso.md#r--regression-checks) | `@step-14` | ☐ |
| 15 | [R](./step-15-password-vault.md#r--regression-checks) | `@step-15` | ☐ |
| 16 | [R](./step-16-service-desk.md#r--regression-checks) | `@step-16` | ☐ |
| 17 | [R](./step-17-customer-portal.md#r--regression-checks) | `@step-17` | ☐ |
| 18 | [R](./step-18-time-tracking.md#r--regression-checks) | `@step-18` | ☐ |
| 19 | [R](./step-19-absence-attendance.md#r--regression-checks) | `@step-19` | ☐ |
| 20 | [R](./step-20-workplace-resources.md#r--regression-checks) | `@step-20` | ☐ |
| 21 | [R](./step-21-shifts-kiosk.md#r--regression-checks) | `@step-21` | ☐ |
| 22 | [R](./step-22-people-hr.md#r--regression-checks) | `@step-22` | ☐ |
| 23 | [R](./step-23-careers.md#r--regression-checks) | `@step-23` | ☐ |
| 24 | [R](./step-24-voice.md#r--regression-checks) | `@step-24` | ☐ |
| 25 | [R](./step-25-finance-invoicing.md#r--regression-checks) | `@step-25` | ☐ |
| 26 | [R](./step-26-expenses-travel.md#r--regression-checks) | `@step-26` | ☐ |
| 27 | [R](./step-27-reporting-automation.md#r--regression-checks) | `@step-27` | ☐ |
| 28 | [R](./step-28-integrations-api-sso.md#r--regression-checks) | `@step-28` | ☐ |
| 29 | [R](./step-29-saas-enterprise.md#r--regression-checks) | `@step-29` | ☐ |

Rows for steps that are not completed yet are left empty.

---

## Part C — Cross-module integrity (from Step 05 onward)

- [ ] Disabling each module (entitlement off) hides its navigation, widgets, search results, AI sources and inbox items, and its API returns 404. Re-enabling restores everything.
- [ ] Deactivating a user removes their sessions immediately and excludes them from audiences, assignments and pickers. Their historical records stay intact.
- [ ] Deleting or anonymising a test user (GDPR) works across **all** modules that hold their data.
- [ ] Global search and the AI assistant never return items the user cannot open (sample 20 queries with a restricted user).
- [ ] The Unified Inbox shows items from all enabled modules and nothing from disabled ones.
- [ ] Notifications respect user preferences and digest settings for all modules.

---

## Part D — Sign-off

| Role | Name | Date | Signature / comment |
| --- | --- | --- | --- |
| Developer | | | |
| Reviewer (code/security) | | | |
| Product owner | Abdullatif Yeşil | | |

**Gate result:** ☐ PASSED → tag `step-NN-done` · ☐ FAILED → list blocking items in the gate report.
