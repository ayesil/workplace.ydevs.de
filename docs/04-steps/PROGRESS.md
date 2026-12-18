# Progress Tracker

> The single place that shows where the project stands. Update it at every kickoff and gate.
>
> Status: ⬜ Not started · 🟡 In progress · 🔍 In gate review · ✅ Done (gate passed) · ⛔ Blocked

## Current step

**Step 03 — Organisation administration** · Status: 🟡 In progress (kickoff decisions recorded; next: module spec and permission catalogue) · Step 02 ✅ passed on 2026-12-18 ([gate report](./gate-reports/step-02.md))

## Steps

| Step | Title | Status | Kickoff | Gate passed | Tag | Gate report |
| --- | --- | --- | --- | --- | --- | --- |
| 00 | Project bootstrap & quality toolchain | ✅ | 2026-12-11 | 2026-12-15 | `step-00-done` | [report](./gate-reports/step-00.md) |
| 01 | Platform kernel | ✅ | 2026-12-15 | 2026-12-17 | `step-01-done` | [report](./gate-reports/step-01.md) |
| 02 | Design system & app shell | ✅ | 2026-12-18 | 2026-12-18 | `step-02-done` | [report](./gate-reports/step-02.md) |
| 03 | Organisation administration | 🟡 | 2026-12-18 | | | |
| 04 | Workspace essentials | ⬜ | | | | |
| 05 | Announcements | ⬜ | | | | |
| 06 | Documents & knowledge base | ⬜ | | | | |
| 07 | AI platform & assistant | ⬜ | | | | |
| 08 | Learning & safety instructions | ⬜ | | | | |
| 09 | Exams & assessments | ⬜ | | | | |
| 10 | Pilot hardening & release 1.0 | ⬜ | | | | |
| 11 | Messaging & channels | ⬜ | | | | |
| 12 | Tasks, projects, calendar & surveys | ⬜ | | | | |
| 13 | Infrastructure upgrade (VPS) | ⬜ | | | | |
| 14 | Workplace SSO: identity provider & app launcher | ⬜ | | | | |
| 15 | Team password vault (zero-knowledge) | ⬜ | | | | |
| 16 | Service desk | ⬜ | | | | |
| 17 | Customer portal | ⬜ | | | | |
| 18 | Time tracking | ⬜ | | | | |
| 19 | Absence & attendance | ⬜ | | | | |
| 20 | Workplace resources | ⬜ | | | | |
| 21 | Shift planning & kiosk mode | ⬜ | | | | |
| 22 | People & HR core | ⬜ | | | | |
| 23 | Careers & recruitment | ⬜ | | | | |
| 24 | Voice: whistleblowing, ideas, kudos | ⬜ | | | | |
| 25 | Finance: offers & invoices | ⬜ | | | | |
| 26 | Expenses & travel | ⬜ | | | | |
| 27 | Reporting & automation | ⬜ | | | | |
| 28 | Integrations, API & SSO | ⬜ | | | | |
| 29 | SaaS & enterprise readiness | ⬜ | | | | |

## Decision log

| Date | Decision | By | Reference |
| --- | --- | --- | --- |
| 2026-12-11 | Docs in English; UI German-first | Product owner | — |
| 2026-12-11 | Start on All-Inkl (MySQL, cron-driven jobs), VPS migration in Step 13 | Product owner | [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) |
| 2026-12-11 | Symfony JSON API + React/TS SPA | Product owner | [ADR-0003](../02-architecture/adr/0003-application-stack.md) |
| 2026-12-11 | All-Inkl: SSH available, PHP 8.5, MariaDB 10.11.19 | Product owner | [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) |
| 2026-12-11 | UI form of address "Sie"; "du" possibly later as a tenant option | Product owner | [design-system §9](../03-design/design-system.md#9-voice-tone-and-micro-copy) |
| 2026-12-13 | Linter: Oxlint (type-aware) instead of ESLint, because the scaffold uses TypeScript 7 | Developer | [ADR-0003 amendments](../02-architecture/adr/0003-application-stack.md#amendments-step-00) |
| 2026-12-13 | Login with e-mail **or** personnel number + password (PIN only on kiosk terminals) | Product owner | [Step 01](./step-01-platform-kernel.md), [Step 03](./step-03-organisation-admin.md) |
| 2026-12-13 | New Step 14: Workplace as SSO identity provider (OIDC first, SAML second); old Steps 14–27 renumbered to 16–29 | Product owner | [ADR-0006](../02-architecture/adr/0006-workplace-identity-provider.md) |
| 2026-12-13 | New Step 15: team password vault with zero-knowledge encryption | Product owner | [ADR-0007](../02-architecture/adr/0007-zero-knowledge-password-vault.md) |
| 2026-12-13 | Storybook 11 with the project cockpit (`https://workplace.ddev.site:6006`) | Developer | [Step 00](./step-00-project-bootstrap.md) |
| 2026-12-14 | Error tracking: Sentry (EU region) | Product owner | [Step 00](./step-00-project-bootstrap.md) |
| 2026-12-14 | Uptime: scheduled GitHub Actions check until Step 10 | Product owner | [runbook §7](../02-architecture/runbook.md#7-monitoring) |
| 2026-12-14 | Remaining hosting measurements moved: SMTP → S01-O05, PHP-FPM limits → S04-O06, SSE → S07-O07 | Product owner | [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) |
| 2026-12-15 | `main` protection for a single developer: pull request and green CI required, no approval required (re-enable approvals when a second developer joins) | Product owner | [process rules §3](../01-rules/01-process-and-git.md#3-pull-requests) |
| 2026-12-15 | Step-final PRs are merged with a merge commit (keeps the commit SHAs cited as gate evidence); all other PRs are squash-merged | Product owner | [process rules §1](../01-rules/01-process-and-git.md#1-branching-model) |
| 2026-12-15 | Step 00 gate passed; tag `step-00-done` on `0299e6c` | Product owner | [gate report](./gate-reports/step-00.md) |
| 2026-12-16 | No automatic GitHub Actions runs (cost); the local `bin/check` is the binding quality gate; deploy from the developer machine | Product owner | [ADR-0009](../02-architecture/adr/0009-local-quality-gate.md) |
| 2026-12-16 | Step 01 kickoff: sessions 30 min / 12 h (tenant range 15 min–24 h), audit retention 2 years, HIBP on by default, roles in the Tenant module, audit triggers + hash chain, break-glass read-only for the product owner only | Product owner | [platform-kernel spec](../05-modules/platform-kernel.md) |
| 2026-12-16 | Ticketing scope extended (Jira-like): restricted internal notes per queue/role, requester-facing status mapping, watchers and escalation, ticket ↔ task links, composer undo and collision hint, customer request participants | Product owner | [Step 16](step-16-service-desk.md), [Step 17](step-17-customer-portal.md) |
| 2026-12-17 | Step 01 permission catalogue limited to permissions that guard an existing endpoint (`view`/`manage` pairs); membership, audit export and revoke-any permissions arrive with their endpoints in Step 03 | Product owner (confirmed 2026-12-17) | [platform-kernel spec §6](../05-modules/platform-kernel.md#6-permissions) |
| 2026-12-17 | Database sessions with a session record; audit log with one hash chain per tenant | Product owner (confirmed 2026-12-17) | [ADR-0010](../02-architecture/adr/0010-database-sessions.md), [ADR-0011](../02-architecture/adr/0011-audit-hash-chain.md) |
| 2026-12-17 | Password reset link carries the token in the URL fragment (not in server logs or Referer headers) | Product owner (confirmed 2026-12-17) | [platform-kernel spec §4](../05-modules/platform-kernel.md#4-screens--ux) |
| 2026-12-17 | S01-O05 (All-Inkl SMTP hourly limit) moved to S04-O07, where the SMTP budget is built | Product owner | [Step 04](step-04-workspace-essentials.md) |
| 2026-12-17 | Login p95 on staging (994 ms, budget 500 ms) accepted as S3 for Step 01 and moved to S10-O09 | Product owner | [Step 01 gate report](gate-reports/step-01.md) |
| 2026-12-17 | Manual VoiceOver pass moves to Step 02 with the styled screens, as in Step 00 | Engineering (Step 00 precedent; product owner may object) | [Step 01 gate report](gate-reports/step-01.md) |
| 2026-12-18 | Step 02 kickoff: no display face; three theme presets (`calm-teal` default, `graphite-indigo`, `warm-sage`), tenant default + user choice, tenant accent replaces the preset accent; subtle module colours on sidebar icon and page-header rule only; in-house illustrations; self-hosted Playwright visual regression; placeholder terms checkbox on invite accept | Product owner | [Step 02](step-02-design-system-app-shell.md), [design system §2.1](../03-design/design-system.md#21-colour) |
| 2026-12-18 | Passkeys stay in Step 28; Step 14 references corrected | Product owner | [Step 28](step-28-integrations-api-sso.md) |
| 2026-12-18 | Manual VoiceOver pass for the Step 02 screens moves to S03-T08 (one pass with the Step 03 screens); NVDA before the pilot | Product owner | [Step 02 gate report](gate-reports/step-02.md) |
| 2026-12-18 | Step 03 kickoff: email-less accounts use the standard lockout, admin or HR resets (audited, forced change); SMS invitations in Step 28; automatic anonymisation 6 months after deactivation (configurable); roles stay in Tenant; works-council sheet as template with labour-law review before the pilot; municipal holidays as company extra days | Product owner | [Step 03](step-03-organisation-admin.md#open-questions) |
| 2026-12-13 | Initial product focus is a frontline-first German SME workplace. The candidate pilot focuses on employee communication, knowledge and learning; service desk and customer portal remain later, separately validated expansions. This hypothesis does not change the step order. | Product owner | [Product Strategy](../00-product/product-strategy.md) |
| 2026-12-13 | Ticketing terminology distinguishes organisational teams, service queues and external customer organisations. Internal memberships and customer portal identities have separate access boundaries. Final contracts belong to the Step 16/17 kickoffs. | Product owner | [Product spec §3.9](../00-product/WORKPLACE_PRODUCT_SPEC.md#39-service-desk-and-customer-ticket-portal-jira-like) |
| 2026-12-13 | Quality decisions use risk classes, exact-commit evidence, explicit residual risk and a defect policy. No gate may claim bug-free software. | Product owner | [ADR-0008](../02-architecture/adr/0008-evidence-driven-quality-and-product-governance.md) |
| 2026-12-11 | Disk quota freed; deploy via Deployer 8 + GitHub Actions, copying the proven ID-project pattern | Product owner | [architecture-overview §7](../02-architecture/architecture-overview.md#7-deployment-phase-1) |

## Open decisions (global)

- `TODO(decision)` Final product name and trademark check (the working name is "Workplace").
- `TODO(decision)` AI provider shortlist and benchmark (Step 07).
- `TODO(decision)` VPS provider for Step 13.
