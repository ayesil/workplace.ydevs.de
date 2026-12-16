## What & why

<!-- One paragraph. Link the step and checklist IDs, e.g. S05-B03, S05-F02 -->

Step: SNN · Checklist items: …

## Changes

- Backend:
- Frontend:
- Migrations:
- Docs:

## Screenshots / recording (UI changes)

| Light | Dark | Mobile (360 px) |
| --- | --- | --- |
| | | |

## Checklist (Definition of Done)

- [ ] Works end to end (DB → API → UI)
- [ ] Tests: happy path, validation, 401, 403, **cross-tenant 404**, audit
- [ ] E2E updated (tagged `@step-NN` if regression-relevant)
- [ ] Zero warnings: PHPStan max, Deptrac, CS-Fixer, Rector, Oxlint, tsc, build
- [ ] axe 0 violations, keyboard path checked, light/dark checked
- [ ] de + en translations complete
- [ ] `#[PersonalData]` + retention defined for new personal fields
- [ ] OpenAPI regenerated, TS client regenerated
- [ ] Docs / module spec / ADR updated
- [ ] No secrets, no real personal data, no debug leftovers

## Quality gate

<!-- Paste the last line of `bin/check` (full), e.g. `bin/check full PASSED on abc1234 (2026-12-16T10:00Z)` -->

## Not tested / could not run

<!-- Golden rule G51: be explicit -->
