# Progress Tracker

> The single place that shows where the project stands. Update it at every kickoff and gate.
>
> Status: ⬜ Not started · 🟡 In progress · 🔍 In gate review · ✅ Done (gate passed) · ⛔ Blocked

## Current step

**Step 00 — Project bootstrap & quality toolchain** · Status: 🟡 In progress (local part done: 49 / 70 items; open items need GitHub and the All-Inkl server) · [interim report](./gate-reports/step-00.md)

## Steps

| Step | Title | Status | Kickoff | Gate passed | Tag | Gate report |
| --- | --- | --- | --- | --- | --- | --- |
| 00 | Project bootstrap & quality toolchain | 🟡 | 2026-12-11 | | | [interim](./gate-reports/step-00.md) |
| 01 | Platform kernel | ⬜ | | | | |
| 02 | Design system & app shell | ⬜ | | | | |
| 03 | Organisation administration | ⬜ | | | | |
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
| 14 | Service desk | ⬜ | | | | |
| 15 | Customer portal | ⬜ | | | | |
| 16 | Time tracking | ⬜ | | | | |
| 17 | Absence & attendance | ⬜ | | | | |
| 18 | Workplace resources | ⬜ | | | | |
| 19 | Shift planning & kiosk mode | ⬜ | | | | |
| 20 | People & HR core | ⬜ | | | | |
| 21 | Careers & recruitment | ⬜ | | | | |
| 22 | Voice: whistleblowing, ideas, kudos | ⬜ | | | | |
| 23 | Finance: offers & invoices | ⬜ | | | | |
| 24 | Expenses & travel | ⬜ | | | | |
| 25 | Reporting & automation | ⬜ | | | | |
| 26 | Integrations, API & SSO | ⬜ | | | | |
| 27 | SaaS & enterprise readiness | ⬜ | | | | |

## Decision log

| Date | Decision | By | Reference |
| --- | --- | --- | --- |
| 2026-12-11 | Docs in English; UI German-first | Product owner | — |
| 2026-12-11 | Start on All-Inkl (MySQL, cron-driven jobs), VPS migration in Step 13 | Product owner | [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) |
| 2026-12-11 | Symfony JSON API + React/TS SPA | Product owner | [ADR-0003](../02-architecture/adr/0003-application-stack.md) |
| 2026-12-11 | All-Inkl: SSH available, PHP 8.5, MariaDB 10.11.19 | Product owner | [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) |
| 2026-12-11 | UI form of address "Sie"; "du" possibly later as a tenant option | Product owner | [design-system §9](../03-design/design-system.md#9-voice-tone-and-micro-copy) |
| 2026-12-13 | Linter: Oxlint (type-aware) instead of ESLint, because the scaffold uses TypeScript 7 | Developer | [ADR-0003 amendments](../02-architecture/adr/0003-application-stack.md#amendments-step-00) |
| 2026-12-11 | Disk quota freed; deploy via Deployer 8 + GitHub Actions, copying the proven ID-project pattern | Product owner | [architecture-overview §7](../02-architecture/architecture-overview.md#7-deployment-phase-1) |

## Open decisions (global)

- `TODO(decision)` Final product name and trademark check (the working name is "Workplace").
- `TODO(decision)` AI provider shortlist and benchmark (Step 07).
- `TODO(decision)` Error-tracking service: Sentry EU vs. self-hosted GlitchTip.
- `TODO(decision)` VPS provider for Step 13.
