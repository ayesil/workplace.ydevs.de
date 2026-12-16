# 06 — Testing & Quality Rules

## 1. Test pyramid

| Layer | Tool | Scope | Rule |
| --- | --- | --- | --- |
| Unit (backend) | PHPUnit | Domain entities, value objects, policies, state machines | Fast, no DB, no framework |
| Application | PHPUnit + in-memory adapters | Use-case handlers | Each handler: success, validation, permission, not-found |
| Integration | PHPUnit + MySQL (DDEV/CI service) | Repositories, Doctrine filters, migrations | Real MySQL with the same version as production |
| API | PHPUnit `WebTestCase` | HTTP contracts, auth, Problem Details, pagination | Each endpoint: 2xx, 400/422, 401, 403, 404, **cross-tenant 404** |
| Contract | OpenAPI validation | Requests and responses match `openapi.json` | Runs in the API tests |
| Component | Vitest + Testing Library + Storybook | `ui/` and feature components | All five states + keyboard interaction |
| E2E | Playwright | Critical user journeys | Chromium + WebKit + mobile viewport |
| Accessibility | axe (Playwright + Storybook) | Every route and story | 0 violations |
| Visual | Playwright screenshots | Key screens, light and dark | Diffs reviewed in the PR |
| AI eval | Custom harness | Each AI skill | See [AI rules §6](./05-ai-rules.md#6-evaluation-quality-gate) |
| Mutation | Infection | `Domain/` | MSI ≥ 80 % |
| Performance | k6 (Step 10+) + Lighthouse CI | Key endpoints and routes | Within budgets |

## 2. Mandatory test cases per resource

For every new tenant-owned resource:

- [ ] Create/read/update/delete happy paths
- [ ] Validation failure returns 422 with field paths
- [ ] Unauthenticated request returns 401
- [ ] Missing permission returns 403
- [ ] **Other tenant's ID returns 404, never 403, so existence is not leaked**
- [ ] List results never include other tenants' rows (seed 2 tenants)
- [ ] An audit event is written for sensitive actions
- [ ] Optimistic-lock conflict returns 409 (if versioned)

## 3. Coverage targets

- Backend line coverage ≥ 85 %, `Domain/` ≥ 95 % after the kernel step introduces domain behavior.
- Frontend `ui/` ≥ 90 %, features ≥ 75 %.
- Coverage is a floor and a diagnostic, not proof of correctness. A PR must not lower the covered behavior of the module it touches; meaningful tests target outcomes and failure modes, not lines for their own sake.

## 4. Test data

- Use factories (Foundry for PHP, fishery or plain builders for TS) with **synthetic German data**: names, addresses, IBANs from the official test ranges, `@example.test` emails.
- The two-tenant fixture set `TenantA` / `TenantB` is always loaded in integration and API tests.
- The demo tenant "Muster Maschinenbau GmbH" is maintained as a seed for demos and E2E.

## 5. Defect and incident policy

- **S0 — Active emergency:** ongoing compromise, broad outage, or destructive data loss. Stop promotion, contain immediately, invoke the incident runbook and notify the responsible owner.
- **S1 — Critical:** credible cross-tenant exposure, authentication/authorization bypass, major data loss/corruption or severe security/privacy impact. Blocks all promotion and needs incident handling.
- **S2 — High:** a core journey is unusable, a sensitive workflow is unsafe, or a serious defect has no safe workaround. Blocks the current gate.
- **S3 — Moderate:** limited impact with a known workaround. May be accepted for a bounded release by the product owner with an owner, rationale and follow-up date/step.
- **S4 — Low:** cosmetic or low-impact issue. Track in the backlog with a priority decision.

Severity describes impact, not how difficult a fix is. Security, privacy, tenant-isolation and data-integrity findings cannot be downgraded just to pass a gate. A software defect fix includes a regression test referencing its issue. Incidents also require containment, root-cause review and user communication where appropriate; see [quality management](./07-quality-management.md).

## 6. Quality gate pipeline (all applicable checks must pass)

The pipeline runs locally with `bin/check` (full) and `bin/check --quick` ([ADR-0009](../02-architecture/adr/0009-local-quality-gate.md)). The GitHub Actions `CI` workflow runs the same checks, but only when started by hand.

1. `composer validate`, `composer audit`, `npm audit --audit-level=high`
2. PHP-CS-Fixer (dry run), Rector (dry run), PHPStan max, Deptrac
3. Oxlint (type-aware), Prettier check, `tsc -b`
4. PHPUnit (unit, integration, API) with MariaDB 10.11
5. Vitest + Storybook tests
6. Build (Vite) + size-limit
7. Playwright E2E + axe
8. OpenAPI drift check + translation completeness check
9. AI eval (mock/recorded provider, after Step 07 introduces AI skills)
10. Lighthouse CI and route performance budgets (after Step 02 introduces the app shell)

Checks are activated when the relevant capability exists. Before then, the gate report records `N/A` and the step that introduces the check. A required check may never be marked green by skipping or masking a failure.
