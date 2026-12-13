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

- Backend line coverage ≥ 85 %, `Domain/` ≥ 95 %.
- Frontend `ui/` ≥ 90 %, features ≥ 75 %.
- Coverage is a floor, not a goal: a PR must not lower the coverage of the module it touches.

## 4. Test data

- Use factories (Foundry for PHP, fishery or plain builders for TS) with **synthetic German data**: names, addresses, IBANs from the official test ranges, `@example.test` emails.
- The two-tenant fixture set `TenantA` / `TenantB` is always loaded in integration and API tests.
- The demo tenant "Muster Maschinenbau GmbH" is maintained as a seed for demos and E2E.

## 5. Bug policy

- Severity: **S1** (data leak, data loss, security) blocks everything, so fix it immediately. **S2** (core flow broken) blocks the gate. **S3** (minor) must be fixed or explicitly accepted in the gate report. **S4** (cosmetic) goes to the backlog.
- **A step gate cannot pass with any open S1 or S2 bug in any module.**
- Every bug fix includes a regression test that references the issue ID.

## 6. CI pipeline (all must pass)

1. `composer validate`, `composer audit`, `npm audit --audit-level=high`
2. PHP-CS-Fixer (dry run), Rector (dry run), PHPStan max, Deptrac
3. Oxlint (type-aware), Prettier check, `tsc -b`
4. PHPUnit (unit, integration, API) with MySQL service
5. Vitest + Storybook tests
6. Build (Vite) + size-limit
7. Playwright E2E + axe
8. OpenAPI drift check + translation completeness check
9. AI eval (mock provider)
10. Lighthouse CI (from Step 02)
