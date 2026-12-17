# ADR-0011 — Append-only audit log with one hash chain per tenant

- **Status:** Accepted
- **Date:** 2026-12-17
- **Deciders:** Abdullatif Yeşil
- **Step:** S01

## Context

Security-relevant actions (sign-ins, role changes, MFA, break-glass) must be traceable for 2 years, and a change to the log must be detectable. On All-Inkl the application's database user holds all privileges, so the database cannot refuse UPDATE or DELETE by grants alone. Tenants must see only their own entries; the platform operator's actions must be visible to the tenant too.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Plain table, write-only code path | Simple | Silent edits are undetectable |
| One global hash chain | Simple verification | Every write in every tenant locks one head row; a tenant export would leak the other tenants' hashes |
| **One chain per tenant + a platform chain, triggers, verification command** | Detects edits per tenant; writes of different tenants do not block each other | More rows to manage (`audit_chain_head`); purge needs an anchor |
| External append-only store (WORM storage, ledger service) | Strong guarantee | Not available on shared hosting; cost |

## Decision

Each entry belongs to a chain: the tenant ID, or `platform` for operator actions and failed sign-ins. An entry's hash is `SHA-256(previous hash + canonical JSON of its fields)`. The writer locks the chain head row (`audit_chain_head`, created with `INSERT … ON DUPLICATE KEY UPDATE` to avoid a deadlock between parallel first writers), appends the entry with the next sequence and updates the head in the same transaction as the business change. Break-glass start and end are written to both the platform chain and the tenant chain.

`BEFORE UPDATE` and `BEFORE DELETE` triggers reject changes. Only the retention purge may delete: it sets `@workplace_audit_purge`, deletes entries older than 2 years and stores the last purged hash as the chain's anchor, so verification starts from the anchor. Metadata keys are limited per action (`AuditAction::allowedMetadata()`), so secrets and content cannot be logged. `app:audit:verify` recomputes every chain.

## Consequences

- Positive: any edit, insert in the middle, or deletion outside the purge is detected and located by sequence; tenants are isolated.
- Negative / trade-offs: someone with database credentials can drop the triggers and rewrite a whole chain consistently; the hash chain then detects nothing unless the head hash is also stored elsewhere.
- Follow-up tasks: export chain head hashes to a system outside the database on a schedule (Step 10); a separate insert-only database user on the VPS (Step 13); the audit viewer UI (Step 03).

## Verification

`AuditHashTest`, `AuditAppendOnlyTest`, `AuditLogTest` (parallel writers, purge with anchor, tamper detection), `AuditTrailTest` (every action is written), and `app:audit:verify` at every step gate.
