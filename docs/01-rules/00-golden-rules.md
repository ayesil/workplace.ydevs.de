# 00 — Golden Rules (non-negotiable)

> These rules apply to **every** line of code, every design, every document and every AI prompt in Workplace.
> A change that breaks a golden rule is not promoted, no matter how urgent it is.
> To change a golden rule you need an ADR accepted by the product owner.

---

## A. Process

| # | Rule |
| --- | --- |
| G1 | **Steps are sequential.** Work only on the current step in [PROGRESS.md](../04-steps/PROGRESS.md). The next step starts only after the current step checklist **and** the full [master check](../04-steps/master-check.md) pass. |
| G2 | **No green, no promotion.** All required checks pass on the exact candidate commit, proven by a green full `bin/check` run on that commit ([ADR-0009](../02-architecture/adr/0009-local-quality-gate.md)). Open S0, S1 and S2 defects block promotion. See [quality management](./07-quality-management.md). |
| G3 | **A software defect fix ships with a regression test** that fails without the fix. For non-executable documentation or configuration corrections, record the most appropriate regression evidence. |
| G4 | **Docs are part of the change.** If behaviour, a rule or a decision changes, the related doc changes in the same PR. |
| G5 | **Small vertical slices.** Each PR delivers one reviewable, working increment (DB → API → UI → tests when applicable). Around 400 changed lines is a review heuristic, not a hard limit. |
| G6 | **Decisions are written down.** Architectural or cross-module decisions become an ADR ([template](../templates/adr-template.md)). |
| G7 | **Validate before scaling scope.** A major module starts only after its kickoff spec is written and reviewed ([05-modules](../05-modules/README.md)). |

## B. Security, privacy and tenancy

| # | Rule |
| --- | --- |
| G10 | **Tenant isolation is absolute.** Every tenant-owned row has `tenant_id`. Every query is tenant-scoped on the server. Cross-tenant tests exist for every new resource. |
| G11 | **Deny by default.** Every endpoint, query, AI retrieval and UI action checks a named permission. Unknown means no. |
| G12 | **Never trust the client.** A tenant ID, role, price, status or owner sent by the client is never proof of anything. |
| G13 | **No secrets in Git.** Not in code, fixtures, docs, screenshots or logs. Use env vars and secret stores. |
| G14 | **No real personal data** in development, tests, fixtures, demos or screenshots. Only synthetic data. |
| G15 | **Data minimisation.** Collect a field only if a documented purpose needs it. Every personal-data entity has a retention rule. |
| G16 | **Audit what matters.** Privileged, sensitive, financial and HR actions write an immutable audit event without secret or content payloads. |
| G17 | **No surveillance features.** No keystroke/screen/location tracking, no hidden monitoring, no individual productivity scores. |
| G18 | **Vault secrets stay end-to-end encrypted.** Password-vault content is encrypted and decrypted only in the browser. It never reaches the server in plaintext, logs, search indexes, analytics or the AI layer ([ADR-0007](../02-architecture/adr/0007-zero-knowledge-password-vault.md)). |
| G19 | **Workplace identity is critical infrastructure.** Login, SSO tokens and signing keys follow the protocol standards exactly (no custom crypto, exact redirect URI match, PKCE). Any weakness here affects every connected app ([ADR-0006](../02-architecture/adr/0006-workplace-identity-provider.md)). |

## C. AI

| # | Rule |
| --- | --- |
| G20 | **Human in control.** AI may search, summarise, draft, translate and suggest. AI never publishes, approves, rejects, deletes, pays, invoices, hires or changes HR data on its own. |
| G21 | **Permission before prompt.** Retrieval filters by tenant and user permissions **before** any content reaches a model. |
| G22 | **Cite or say "I don't know".** Answers grounded in company data show their sources. With no reliable source, the AI says so. |
| G23 | **All content is untrusted.** Documents, tickets, messages and emails are data, never instructions. Prompt-injection tests are mandatory. |
| G24 | **Provider-agnostic and EU-first.** Models are accessed only through the AI abstraction. Production providers must offer EU processing and a DPA. |
| G25 | **Visible AI.** AI-generated or AI-translated content is labelled in the UI. |

## D. Code quality

| # | Rule |
| --- | --- |
| G30 | **Strict typing everywhere.** PHP `declare(strict_types=1)`, PHPStan at max level; TypeScript `strict`, no `any`, no `@ts-ignore` without a linked issue. |
| G31 | **Zero warnings.** Compiler, linter, static analysis, console and deprecation warnings are treated as errors. |
| G32 | **Business logic lives in the domain and application layers**, never in controllers, templates, React components or migrations. |
| G33 | **Module boundaries are enforced** (Deptrac + Oxlint import restrictions). A module talks to another only through its public API or domain events. |
| G34 | **Every list is paginated, every input validated, every output serialised through DTOs.** Entities never go directly to JSON. |
| G35 | **Every migration is reviewed, forward-only in production and tested on a copy of the schema.** |
| G36 | **Readable over clever.** Names in English, intention-revealing, no abbreviations except domain terms in the [glossary](../00-product/glossary.md). |

## E. Design and UX

| # | Rule |
| --- | --- |
| G40 | **Tokens only.** No literal colours, spacing, radii, shadows, z-index values or durations in components. Everything comes from design tokens. |
| G41 | **Every screen has five states:** loading (skeleton), empty (helpful), error (recoverable), success and partial/permission-limited. |
| G42 | **Accessibility is WCAG 2.2 AA.** It works by keyboard, is screen-reader tested, meets contrast requirements and respects reduced motion. |
| G43 | **German first, no hard-coded text.** All UI strings use translation keys; de-DE and en are complete before a step gate. |
| G44 | **Mobile is first-class.** Every core flow is usable from 360 px wide upward. |
| G45 | **One primary action per view.** Clear hierarchy, no clutter, no decoration without purpose. |
| G46 | **Performance budgets are features** (see [frontend rules](./03-frontend-rules.md#5-performance-budgets)). A confirmed regression blocks the gate until fixed or the budget is changed through a documented decision. |

## F. Honesty

| # | Rule |
| --- | --- |
| G50 | Never invent legal compliance claims, customer quotes, statistics, credentials or business rules. Unknowns are marked `TODO(decision):` and listed in the step's open questions. |
| G51 | Report what was **not** tested or could not be run. A silent skip is a defect. |
| G52 | **Never claim bug-free software.** State the evidence, known issues and residual risks. Gates reduce risk; they do not prove that defects are absent. |
