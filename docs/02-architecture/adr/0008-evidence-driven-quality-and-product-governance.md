# ADR-0008 — Evidence-driven quality and product governance

- **Status:** Accepted
- **Date:** 2026-12-13
- **Deciders:** Abdullatif Yeşil
- **Step:** S00

## Context

The project has a broad product vision, 30 sequential delivery steps and strict quality language. A “zero bugs” promise cannot be proved. Quality thresholds also appear in multiple files, while the product hypothesis, idea backlog, current roadmap and release gate do not have clearly separated authority. The current GitHub CI run on `main` failed at backend schema validation and the gitleaks action, which shows why a claim of quality needs current evidence and visible blockers.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Keep the existing rules as-is | No documentation work | Conflicting claims remain; the plan can overstate certainty and scope |
| Remove strict quality gates | Faster feature delivery | Higher risk to tenant data, accessibility, maintainability and customer trust |
| **Keep hard safety gates and adopt risk-based, evidence-driven product and quality management** | Clear blockers; honest residual-risk decisions; prioritisation tied to user evidence | More explicit kickoff and release records; does not promise defect-free software |

## Decision

Adopt the [Quality Management rules](../../01-rules/07-quality-management.md) as the common model for risk classification, Ready/Done, defect severity, traceability and release safety. Product direction is recorded in [Product Strategy](../../00-product/product-strategy.md); the detailed spec remains the capability catalogue and innovation ideas remain non-committed proposals.

This ADR clarifies the following rules and supersedes only their absolute wording where noted:

- The Documentation Hub's “zero known bugs” mantra becomes “no open release-blocking defects; residual risk is explicit.”
- Golden Rule G2 remains: required CI and release checks must pass on the candidate commit. S0/S1/S2 defects block promotion. S3/S4 disposition follows the quality rules.
- Golden Rule G3 remains mandatory for software defects. Documentation-only or configuration changes use the most appropriate regression evidence; a test is not fabricated when no executable behavior exists.
- Golden Rule G5's 400-line figure is a review heuristic, not a hard limit. A PR stays one reviewable vertical slice; large changes are split by safe, independently reviewable behavior.
- Coverage, Lighthouse, mutation and AI evaluation thresholds are signals and floors defined by the relevant rules. They do not prove correctness or replace behavior, security, accessibility and reliability checks.
- The product strategy is a provisional, evidence-seeking hypothesis. It does not reorder the sequential steps. Product scope, step changes and architecture changes still require their defined owner decision and documentation.

## Consequences

- Positive: the team can state what evidence supports a release, what remains uncertain and who owns accepted issues.
- Positive: product ideas are separated from validated commitments and executable step scope.
- Trade-off: kickoff and gate reports require more useful evidence and fewer unchecked claims.
- Follow-up: align the Documentation Hub, golden rules, testing rules, master check, step workflow and templates with this decision.
- Follow-up: the schema failure was caused by running ORM schema synchronization with no mapped entities while the Doctrine Messenger migration creates an infrastructure table. CI now skips only the synchronization comparison until the first entity is mapped; mapping validation still runs. The schema check and gitleaks pass in GitHub CI. The latest run still fails in PHPUnit with exit code 2; its job log requires authenticated GitHub access. The same test suite passes locally on a fresh MariaDB 10.11 test database. Resolve the CI-only test failure before closing Step 00.

## Verification

At every gate, compare the exact gate commit with its CI run, review the risk/defect register, verify each regression and manual check, and inspect gate-report evidence. Revisit this ADR at the Step 10 pilot review and after any production incident that exposes a gap in the process.
