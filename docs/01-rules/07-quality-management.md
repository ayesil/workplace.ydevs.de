# 07 — Quality Management

> This document defines how Workplace prevents defects, detects them before release and responds when prevention fails. It complements the engineering rules and is binding for every step gate.

## 1. Quality is evidence, not a guarantee

No checklist, test suite or review process can guarantee that software has no bugs. Workplace aims to reduce the likelihood and impact of defects, expose uncertainty, and recover safely. Never describe a build as bug-free.

A gate may pass only when:

- The full `bin/check` and the applicable manual checks have passed on the exact candidate commit ([ADR-0009](../02-architecture/adr/0009-local-quality-gate.md)).
- No open S0, S1 or S2 defect remains in the product or its dependencies.
- Every accepted S3/S4 defect has an owner, rationale, user impact, workaround where relevant and a follow-up record.
- Unrun, flaky, blocked or inconclusive checks are listed with their risk and next action.
- The product owner accepts residual product risk; the reviewer confirms technical evidence. Neither sign-off overrides a security, privacy or data-integrity blocker.

## 2. Risk classes

Classify each change before implementation. Use the highest class that applies.

| Class | Examples | Required evidence |
| --- | --- | --- |
| R0 — Routine | Copy, static layout, isolated non-sensitive UI | Unit/component or visual check appropriate to the change; translation and accessibility review |
| R1 — Business data | CRUD, workflow, notifications, search, files | Domain and API tests, validation, permission denial, tenant isolation, migration and rollback review |
| R2 — High impact | Authentication, tenant boundary, external portal, employee/HR, financial records, AI retrieval/actions, cryptography, destructive bulk work | Threat model, abuse and failure cases, independent security review, audit/retention proof, negative tests and recovery plan |

Risk class determines review depth; it never waives the quality gate, authorization or privacy requirements.

## 3. Defect severity and release policy

Use the defect policy in [testing rules §5](./06-testing-rules.md#5-defect-and-incident-policy). A defect is not reclassified to unblock a release without a recorded reason and reviewer.

- S0/S1: stop promotion, contain active exposure or data loss, follow the incident process and verify the fix with a regression test.
- S2: block the current step gate; fix the defect or remove the affected scope from the release with an explicit product decision and safe behavior.
- S3/S4: the product owner may accept the issue for a bounded release when the risk and workaround are clear. Keep it visible in the backlog and gate report.
- A known security, privacy, tenant-isolation or data-corruption issue cannot be accepted as ordinary residual risk.

Track production defects from discovery through containment, root-cause analysis, fix, regression coverage and user communication where needed. A postmortem records contributing conditions and system improvements; it does not assign blame.

## 4. Requirement-to-evidence chain

Every user-facing change should be traceable through:

`user problem → acceptance criteria → design/API contract → implementation → automated/manual evidence → release decision → outcome signal`

Use stable IDs in step files and PRs. Acceptance criteria describe observable behavior, including unauthorized access, validation failures, empty state and service failure. A checklist item is checked only when merged and supported by evidence linked from the gate report.

## 5. Definition of Ready

Before implementation starts, the PR or vertical slice has:

- A current step ID, user outcome and testable acceptance criteria.
- The affected module/API and dependency direction.
- Risk class and security/privacy/data classification.
- Permission, tenant, audit, retention and deletion impact.
- Design state, mobile behavior, accessibility notes and de/en copy plan for UI work.
- Migration, compatibility, rollback and operational impact for persistence or deployment work.
- A verification plan, synthetic data plan and owner for open decisions.

If a decision blocks safe implementation, resolve it at kickoff. Do not replace it with an undocumented assumption.

## 6. Definition of Done

For code changes, the behavior is complete through the affected layers, applicable automated checks pass, the OpenAPI and generated client are current, translations are complete, observability and audit needs are met, and the documentation and demo are updated. The PR reports checks that were not run.

For documentation-only changes, code tests may not apply. Check links and formatting, confirm facts against the repository or cited evidence, and update the decision/progress record when scope or status changes.

## 7. Release and change safety

- Test new behavior on the exact commit proposed for release; a green run on a different commit is not evidence.
- Migrations use expand/migrate/contract when old and new code may overlap. Review lock time, data volume, backup and rollback limits.
- Use feature entitlements or flags for incomplete, tenant-selectable, or operationally risky behavior. A disabled feature must not leak via API, search, notifications, AI or navigation.
- Promote through staging. Run health checks and the critical user journey before enabling the release broadly.
- Define the rollback trigger and who can execute it. If data changes cannot be rolled back, define a forward recovery plan before release.
- Keep secrets, personal data and customer content out of logs, test artifacts and incident reports.

## 8. Production feedback

Monitor service health, failed jobs, latency, error rates, storage, delivery failures and security events using the minimum data needed. For product usage, prefer aggregate completion and reliability measures. Do not infer individual productivity. Define an alert owner and action in the runbook for every production alert.

Review quality signals at each phase gate: escaped defects, rollback or recovery events, flaky tests, unresolved vulnerabilities, accessibility findings, support themes, and customer outcomes. Change a rule only when the evidence explains the problem and an ADR records the trade-off.
