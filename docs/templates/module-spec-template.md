# Module Spec — <Module name>

- **Code folder:** `src/<Module>` · `frontend/src/features/<module>`
- **Step:** SNN · **Status:** Draft | Reviewed | Implemented
- **Owner:** <name>

## 1. Purpose

What validated problem does the module solve, for whom, and how will we know the workflow works? Separate observed evidence from assumptions. State the smallest useful scope and what this module does not own.

Risk class: R0 | R1 | R2 (see [Quality Management](../01-rules/07-quality-management.md)).

| Outcome signal | Baseline / source | Target or decision rule | Privacy limits |
| --- | --- | --- | --- |
| | | | |

## 2. Personas & jobs-to-be-done

| Persona | Job | Frequency |
| --- | --- | --- |

## 3. User stories & acceptance criteria

### US-<MOD>-001 — <title>

As a … I want … so that …

Acceptance criteria (Given / When / Then):

- …

## 4. Screens & UX

| Screen | Route | Primary action | States (loading / empty / error / limited) | Mobile notes |
| --- | --- | --- | --- | --- |

Link to wireframes or Figma frames.

## 5. Domain model

```mermaid
classDiagram
```

- Aggregates, invariants, state machine (with a transition table)

## 6. Permissions

| Permission | Description | Default roles |
| --- | --- | --- |
| `<module>.<resource>.<action>` | | |

## 7. API

| Method | Path | Permission | Notes |
| --- | --- | --- | --- |

## 8. Events

| Event | Emitted when | Consumers |
| --- | --- | --- |

## 9. Personal data & retention

| Field / entity | Category | Purpose | Legal basis (to review) | Retention | Visible to |
| --- | --- | --- | --- | --- | --- |

Works-council relevance: yes/no. If yes, describe what the information sheet must state.

## 10. AI skills

| Skill | Input | Output | Permission | Risk class (AI Act) | Eval set |
| --- | --- | --- | --- | --- | --- |

## 11. Notifications, search, dashboard, inbox

| Integration | Detail |
| --- | --- |
| Notifications | |
| Search provider | |
| Dashboard widgets | |
| Inbox items | |
| Command palette actions | |

## 12. Non-functional requirements

Performance, limits (file sizes, list sizes), accessibility specifics.

## 13. Risks & open questions

- `TODO(decision)` …

## 14. Operations and recovery

- Alerts and owner:
- Retry / idempotency behavior:
- Backup, restore, rollback or forward-recovery needs:
- Failure modes visible to users:
- Support and retention tasks:
