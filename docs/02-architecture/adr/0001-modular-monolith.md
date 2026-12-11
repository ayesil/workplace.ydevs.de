# ADR-0001 — Modular monolith

- **Status:** Accepted
- **Date:** 2026-12-11
- **Deciders:** Abdullatif Yeşil
- **Step:** S00

## Context

Workplace will eventually contain more than 25 modules. The team is small, the first hosting environment is shared hosting (All-Inkl), and module boundaries are still being discovered.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Microservices | Independent scaling and deploys | Operational overhead; impossible on shared hosting; distributed transactions |
| Classic monolith (layer-first) | Simple | Modules blur together and become a "big ball of mud" |
| **Modular monolith (module-first, layered inside)** | One deploy, clear boundaries, can extract later | Needs discipline; enforced through tooling |

## Decision

We build a **modular monolith**. Each module in `src/<Module>` has Domain/Application/Infrastructure/UI layers. Modules communicate through facades (synchronous reads) and domain events through an outbox (asynchronous reactions). Deptrac enforces this in CI.

## Consequences

- Positive: one codebase, one deployment and one database. Refactoring is cheap and works on shared hosting.
- Negative: boundary violations are possible without tooling, so Deptrac is mandatory from Step 00.
- Follow-up: the module catalogue in [module-map.md](../module-map.md) is maintained per step.

## Verification

Deptrac runs in CI with zero violations. Review at Step 13 (VPS migration) and Step 27.
