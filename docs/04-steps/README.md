# Delivery Steps — how we move forward

> Workplace is built in **30 sequential steps**. Each step has a large checklist. A step is finished only when its checklist **and** the cumulative [master check](./master-check.md) pass. Only then does the next step start (golden rule G1).

---

## 1. The gate process

```mermaid
flowchart LR
  K[Kickoff<br/>refine step file<br/>module spec + ADRs] --> B[Build<br/>small PRs]
  B --> C{Step checklist<br/>100% ticked?}
  C -- no --> B
  C -- yes --> M{Master check<br/>all previous steps<br/>still green?}
  M -- no --> F[Fix regressions<br/>+ regression tests] --> M
  M -- yes --> R[Gate report<br/>tag step-NN-done<br/>update PROGRESS.md]
  R --> N[Next step kickoff]
```

### 1.1 Kickoff (start of every step)

1. Re-read the [golden rules](../01-rules/00-golden-rules.md) and this step file.
2. Write or refine the module spec in [05-modules/](../05-modules/README.md) using the [module spec template](../templates/module-spec-template.md).
3. Confirm the open questions (`TODO(decision)`) with the product owner.
4. Write ADRs for new technical decisions.
5. Expand the step checklist where the spec added detail. **Never remove items**; mark them `N/A` with a reason instead.
6. Set the step to `🟡 In progress` in [PROGRESS.md](./PROGRESS.md).

### 1.2 Build

- Small vertical-slice PRs ([process rules](../01-rules/01-process-and-git.md)).
- Each PR references the checklist IDs it completes, for example `S05-B03`.
- Tick checklist items only when they are merged **and** verified.

### 1.3 Step gate

1. Every checklist item is `[x]` or `N/A` with a justification.
2. Run the **full** [master-check.md](./master-check.md). It covers universal quality gates plus the regression checks of **all** completed steps.
3. Run the demo script of this step end to end, on staging from Step 10 onward.
4. Write the gate report from the [template](../templates/step-gate-report.md) into `docs/04-steps/gate-reports/step-NN.md`.
5. Tag `step-NN-done` and update [PROGRESS.md](./PROGRESS.md).

> **Hard rule:** if the master check finds a regression in an earlier step, the current step **cannot** pass until it is fixed with a regression test.

## 2. Structure of every step file

| Section | Content |
| --- | --- |
| Header | Goal, why now, prerequisites, ideas included, modules touched |
| **Scope** | In / out (explicitly deferred items) |
| **Deliverables** | Tangible outputs |
| **Checklist** | Grouped by area with IDs: `P` product & spec, `B` backend, `F` frontend & design, `A` AI, `S` security & privacy, `T` tests, `O` ops & DevOps, `D` docs |
| **R — Regression checks** | Short list of things that must *keep* working forever. These are copied into the master check. Each must be automated (E2E/API test tagged `@step-NN`) unless impossible. |
| **Demo script** | A 5–10 minute walkthrough proving the step works |
| **Exit criteria** | Summary conditions |
| **Open questions** | `TODO(decision)` items for the product owner |

## 3. Step overview

| Phase | Step | Title | Main outcome |
| --- | --- | --- | --- |
| **A. Foundation** | [00](./step-00-project-bootstrap.md) | Project bootstrap & quality toolchain | Repo, DDEV, Symfony + React skeleton, CI with all quality gates, hosting verified, first deploy of "hello" to staging |
| | [01](./step-01-platform-kernel.md) | Platform kernel: tenancy, identity, permissions, audit | Secure multi-tenant core with login, MFA, permission system, audit log |
| | [02](./step-02-design-system-app-shell.md) | Design system & app shell | Tokens, component library in Storybook, app shell, auth screens, light/dark |
| | [03](./step-03-organisation-admin.md) | Organisation administration | Tenant setup wizard, users, invitations (incl. without email), departments, teams, locations, roles, module toggles, GDPR registry |
| | [04](./step-04-workspace-essentials.md) | Workspace essentials | Notifications, Unified Inbox, dashboard framework, `⌘K` command palette, global search, profiles, directory & org chart, files service |
| **B. Core MVP** | [05](./step-05-announcements.md) | Announcements | Audience targeting, acknowledgements, scheduling, AI writing help, auto-translation |
| | [06](./step-06-documents-knowledge.md) | Documents & knowledge base | Documents with versions, approvals, wiki pages, policy acknowledgements, search |
| | [07](./step-07-ai-assistant.md) | AI platform & assistant | AI gateway, RAG with citations, assistant panel, "Mein Tag" briefing, knowledge-gap radar, evals |
| | [08](./step-08-learning.md) | Learning & safety instructions | Courses, assignments, Unterweisungen, certificates, qualification expiry, AI course generation |
| | [09](./step-09-assessments.md) | Exams & assessments | Question banks, quizzes, exams, deterministic scoring, certificates |
| | [10](./step-10-pilot-release.md) | Pilot hardening & release 1.0 | Production deploy, demo tenant, GDPR self-service, legal docs, backups, monitoring, pilot feedback loop |
| **C. Collaboration** | [11](./step-11-messaging.md) | Messaging & channels | DMs, groups, channels, threads, reactions, attachments (polling real-time) |
| | [12](./step-12-work-calendar-surveys.md) | Tasks, projects, calendar & surveys | Tasks/boards, company calendar, polls & anonymous pulse surveys, meeting notes → tasks |
| **D. Scale-up** | [13](./step-13-infrastructure-upgrade.md) | Infrastructure upgrade (VPS) | Redis, workers, Mercure real-time, S3, ClamAV, streaming AI, zero-downtime migration |
| **E. Identity & secrets** | [14](./step-14-identity-provider-sso.md) | Workplace SSO: identity provider & app launcher | OIDC/SAML login for company apps (e.g. WordPress), connected-apps admin, App Launcher |
| | [15](./step-15-password-vault.md) | Team password vault (zero-knowledge) | End-to-end encrypted credentials shared by group, recovery kit, metadata audit |
| **F. Service** | [16](./step-16-service-desk.md) | Service desk | Tickets, queues, workflows, SLAs, macros, AI ticket co-pilot |
| | [17](./step-17-customer-portal.md) | Customer portal | External customers, portal, email-to-ticket, CSAT, knowledge base for customers |
| **G. Time & place** | [18](./step-18-time-tracking.md) | Time tracking | Arbeitszeit, project/ticket booking, approval engine, ArbZG rules, offline PWA clock-in |
| | [19](./step-19-absence-attendance.md) | Absence & attendance | Leave, sickness flag, holidays per Bundesland, team calendar, attendance status |
| | [20](./step-20-workplace-resources.md) | Workplace resources | Floor plans, desk/room/parking booking, visitors, equipment lending |
| | [21](./step-21-shifts-kiosk.md) | Shift planning & kiosk mode | Shift plans, swaps, terminal mode with badge + PIN |
| **H. People** | [22](./step-22-people-hr.md) | People & HR core | HR records, contracts, onboarding/offboarding journeys, qualification matrix |
| | [23](./step-23-careers.md) | Careers & recruitment | Career site, job postings, applications, pipeline, internal job market |
| | [24](./step-24-voice.md) | Voice: whistleblowing, ideas, kudos | HinSchG channel, ideas management, recognition |
| **I. Business** | [25](./step-25-finance-invoicing.md) | Finance: offers & invoices | Customers, offers, invoices, XRechnung/ZUGFeRD, time-to-invoice |
| | [26](./step-26-expenses-travel.md) | Expenses & travel | Expense claims, receipt OCR, Reisekosten rules |
| | [27](./step-27-reporting-automation.md) | Reporting & automation | Reports, KPI dashboards, no-code automations, forms builder |
| **J. Ecosystem** | [28](./step-28-integrations-api-sso.md) | Integrations, API & SSO | Public API, webhooks, OIDC/SAML SSO, SCIM, M365/Google, DATEV, passkeys |
| | [29](./step-29-saas-enterprise.md) | SaaS & enterprise readiness | Self-service signup, billing, branding, custom domains, template gallery, trust centre, pen test |

> Reordering steps is allowed only through a recorded product-owner decision in [PROGRESS.md](./PROGRESS.md) (decision log). Step 13 may be pulled forward if a migration trigger from [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) fires.
