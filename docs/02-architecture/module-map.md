# Module Map

> All modules, their responsibilities, their public dependencies and the step that introduces them. Deptrac and Oxlint import restrictions enforce this map. Change the map only through an ADR.

## 1. Layers of modules

```mermaid
flowchart TB
  subgraph Kernel["Platform kernel (Step 01–04)"]
    Shared --- Identity --- Tenant --- Organisation --- Notification --- Audit --- Search --- Files
  end
  subgraph AIL["AI layer (Step 07)"]
    AI
  end
  subgraph Core["Core workplace (Step 05–12)"]
    Dashboard --- Communication --- Messaging --- Knowledge --- Learning --- Assessment --- Work --- Calendar --- Surveys
  end
  subgraph Trust["Identity & secrets (Step 14–15)"]
    IdentityProvider --- Vault
  end
  subgraph Business["Business modules (Step 16–27)"]
    ServiceDesk --- CustomerPortal --- TimeTracking --- Absence --- Resources --- Shifts --- People --- Careers --- Voice --- Finance --- Expenses --- Reporting --- Automation
  end
  subgraph Ecosystem["Ecosystem (Step 28–29)"]
    Integration --- PublicApi --- Billing
  end
  Core --> Kernel
  Core --> AIL
  Business --> Kernel
  Business --> AIL
  Business -. events .-> Core
  AIL --> Kernel
  Ecosystem --> Kernel
  Trust --> Kernel
  Dashboard -. app launcher .-> IdentityProvider
```

## 2. Module catalogue

| Module | Code folder | Responsibility | May depend on (facades) | Step |
| --- | --- | --- | --- | --- |
| Shared | `src/Shared` | IDs, clock, money, tenancy context, outbox, base exceptions | — | 01 |
| Identity | `src/Identity` | Accounts, login, MFA, sessions, password reset | Shared | 01 |
| Tenant | `src/Tenant` | Tenants, memberships, entitlements (modules on/off), settings; roles and permissions until the Step 03 review (then possibly Organisation) | Shared, Identity | 01 |
| Audit | `src/Audit` | Append-only audit trail, audit viewer | Shared | 01 |
| Platform | `src/Platform` | Platform operators, read-only break-glass access to one tenant | Shared, Identity, Tenant (facades) | 01 |
| Organisation | `src/Organisation` | Departments, teams, locations, roles, permissions, invitations, people directory | Tenant, Identity, Audit | 03 |
| Notification | `src/Notification` | In-app notifications, email, digests, preferences, push (PWA) | Organisation | 04 |
| Files | `src/Files` | Upload, storage, scanning port, signed downloads | Tenant | 04 |
| Search | `src/Search` | Global search index, command palette backend | All read facades (through providers) | 04 |
| Dashboard | `src/Dashboard` | Widget registry, layouts, "My Day" | Widget providers from modules | 04 |
| Communication | `src/Communication` | Announcements, acknowledgements, audiences, translations | Organisation, Notification, AI | 05 |
| Knowledge | `src/Knowledge` | Documents, versions, wiki pages, approvals, collections | Files, Organisation, Search | 06 |
| AI | `src/AI` | AI gateway, skills, RAG, conversations, metering, evals | Knowledge (read facade), Tenant | 07 |
| Learning | `src/Learning` | Courses, lessons, assignments, safety briefings (Unterweisungen), certificates | Knowledge, Organisation, AI | 08 |
| Assessment | `src/Assessment` | Question banks, exams, attempts, scoring | Learning | 09 |
| Messaging | `src/Messaging` | DMs, groups, channels, threads, reactions | Organisation, Files, Notification | 11 |
| Work | `src/Work` | Tasks, projects, boards | Organisation, Notification | 12 |
| Calendar | `src/Calendar` | Company calendar, events, iCal feeds | Organisation | 12 |
| Surveys | `src/Surveys` | Polls, pulse surveys (anonymous, k ≥ 5) | Organisation | 12 |
| IdentityProvider | `src/IdentityProvider` | Workplace as OIDC/SAML identity provider for company apps (e.g. WordPress), connected apps, signing keys, App Launcher | Identity, Organisation, Audit | 14 |
| Vault | `src/Vault` | Zero-knowledge team password vault: collections, encrypted items, key grants, recovery, metadata audit. **Never** a source for AI or search. | Identity, Organisation, Audit, Files | 15 |
| ServiceDesk | `src/ServiceDesk` | Tickets, queues, workflows, SLAs, macros | Organisation, Files, AI, Notification | 16 |
| CustomerPortal | `src/CustomerPortal` | External customers, portal UI, email-to-ticket | ServiceDesk | 17 |
| TimeTracking | `src/TimeTracking` | Working time (Arbeitszeit), project/ticket bookings, approvals | Organisation, Work, ServiceDesk | 18 |
| Absence | `src/Absence` | Leave, sickness flag, holidays, attendance status | Organisation, Calendar | 19 |
| Resources | `src/Resources` | Desks, rooms, parking, equipment, visitors, floor plans | Organisation, Calendar | 20 |
| Shifts | `src/Shifts` | Shift planning, swaps, kiosk/terminal mode | Organisation, Absence, TimeTracking | 21 |
| People | `src/People` | HR records, contracts, lifecycle, onboarding/offboarding, qualifications | Organisation, Files, Learning | 22 |
| Careers | `src/Careers` | Jobs, career site, applications, pipeline, internal mobility | Organisation, Files | 23 |
| Voice | `src/Voice` | Whistleblowing (HinSchG), ideas (Vorschlagswesen), kudos | Organisation | 24 |
| Finance | `src/Finance` | Customers, offers, invoices, e-invoicing, payments | ServiceDesk, TimeTracking | 25 |
| Expenses | `src/Expenses` | Expense claims, travel costs (Reisekosten), receipts OCR | Finance, Organisation | 26 |
| Reporting | `src/Reporting` | Reports, KPIs, exports, scheduled reports | Read facades | 27 |
| Automation | `src/Automation` | No-code workflows (trigger → condition → action), forms builder | Events from all modules | 27 |
| Integration | `src/Integration` | Webhooks, public API keys, SSO as relying party of Entra ID/Google (OIDC/SAML), SCIM, DATEV, calendar sync | Tenant, Identity | 28 |
| Billing | `src/Billing` | Plans, subscriptions, metering, invoices to tenants | Tenant | 29 |

## 3. Rules

1. **Facades only:** `<Module>/Application/Api/*Facade.php` is the only class other modules may call. It returns DTOs, never entities.
2. **Events for reactions:** a module reacts to another module through domain events (for example `TicketClosed` → TimeTracking asks for a booking). Synchronous cross-module writes are not allowed.
3. **No cycles:** Deptrac fails on circular module dependencies.
4. **Feature entitlements:** each module registers itself with `FeatureEntitlements`. Disabled modules return 404 on their API, hide their navigation, and their widgets disappear.
5. **AI skills per module:** a module registers its AI skills in `<Module>/Infrastructure/Ai/`. The AI module provides the gateway only.
6. **Search providers per module:** a module contributes indexable items through `SearchProvider` and is responsible for the permission filter for its items.
7. **Frontend layers (Step 02):** `frontend/src/ui` is the design-system package: tokens, components, i18n namespace `ui`. It imports nothing from `app/` or `features/`. `frontend/src/app` (router, shell, error pages) composes the features; a feature exposes routes and components through its `index.ts` only. Theme and accent logic lives in `frontend/src/lib/theme`; server problem texts live in `frontend/src/lib/problems`.
