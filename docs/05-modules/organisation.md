# Module Spec — Organisation

- **Code folder:** `src/Organisation` · `frontend/src/features/organisation`, `frontend/src/features/admin`
- **Step:** S03 · **Status:** Draft — kickoff decisions confirmed by the product owner on 2026-12-18; full-text review at the gate
- **Owner:** Abdullatif Yeşil (product owner)

## 1. Purpose

A tenant admin sets up the company in about 15 minutes. The setup covers company data, locations, departments, teams, people, roles and modules. The admin invites employees with or without an e-mail address and governs personal data and the audit trail from one admin area. Every content module from Step 05 onward targets audiences (department, team, location) and checks scoped roles, so this module comes before them.

Organisation owns the **structure** (company, locations, departments, teams, profiles, invitations, holiday calendars, setup) and the **privacy tooling** (registry view, subject export and erasure). It does not own accounts and passwords (Identity), memberships, roles and entitlements (Tenant) or the audit log (Audit); it uses their facades.

Risk class: **R2**. The module holds employee data, assigns rights and can erase data.

| Outcome signal | Baseline / source | Target or decision rule | Privacy limits |
| --- | --- | --- | --- |
| Time to a usable structure | none (new) | Wizard completed in ≤ 15 min in a moderated test with one person who did not build it | Test with synthetic data only |
| Frontline staff can sign in without e-mail | none | QR card → password → shell works on a phone in the E2E and the demo | No phone numbers collected |
| Scoped admins see only their scope | none | 0 leaks in scope tests (S03-S02, S03-R03) | — |
| Subject requests can be served | none | Export and erasure finish for the seeded user; contract check green | Exports encrypted, deleted after 7 days |

## 2. Personas & jobs-to-be-done

| Persona | Job | Frequency |
| --- | --- | --- |
| Tenant owner (Geschäftsführung) | Set up the company once, decide modules, keep one admin as backup | Once, then rarely |
| Tenant admin (IT / Office) | Maintain locations, departments, teams; invite and deactivate people; assign roles | Weekly |
| HR admin | Onboard and offboard people, reset passwords of employees without e-mail, answer data subject requests | Weekly |
| Department lead (scoped admin) | Invite and manage the people of the own department subtree | Monthly |
| Employee without e-mail (Lager, Produktion) | Sign in on a phone with personnel number and password | Daily |
| Works council (Betriebsrat) | Receive an information sheet per enabled module | Per module change |

## 3. User stories & acceptance criteria

### US-ORG-001 — Set up the company with the wizard

As a tenant owner I want to answer a few questions and get a suggested structure so that I do not start from an empty system.

- Given a new tenant, when the owner opens `/admin`, then the overview shows "Einrichtung starten" as the only primary action.
- The wizard has at most six questions (§4.1); every answer is saved per step and the wizard can be left and resumed.
- The summary lists every suggestion marked "Vorschlag"; each can be changed or removed before "Einrichtung abschließen".
- Applying twice creates no duplicates (idempotent by stable keys).

### US-ORG-002 — Maintain the structure

As an admin I want to manage locations, a department tree and teams so that audiences and scopes match the real company.

- A department cannot become its own ancestor (422 `department-cycle`); the move is audited with old and new parent.
- A location or department that still has people or content cannot be deleted (409); it can be archived.
- Teams can span departments; a team may have an optional home department and one lead.

### US-ORG-003 — Invite people with or without e-mail

As an admin I want to invite by e-mail, by printed QR card or by a one-time code so that office and frontline staff can join.

- E-mail invitations arrive through the throttled mail queue (ADR-0002 limit); the list shows "wird versendet (x von y)".
- A QR card shows first name, company name, a QR code with the invitation URL and a 6-character fallback code; it contains no other personal data.
- Tokens are single-use, expire after 14 days (tenant setting), are stored hashed, and an expired, revoked or used token returns the same 404.

### US-ORG-004 — Sign in with personnel number

As an employee without e-mail I want to sign in with my personnel number and password on the company login URL.

- The personnel number is resolved only inside the tenant of `/{tenantSlug}/login` (or the remembered tenant); the same number in another tenant never matches.
- Errors are the generic login error; timing matches e-mail login; lockout after 5 failures for 15 minutes as for every account.
- A start password set by an admin or HR is single-use, expires after 14 days and must be changed at the first sign-in.

### US-ORG-005 — Assign scoped roles

As an admin I want to give a role for a location, a department (with subtree) or a team so that department leads manage only their people.

- The UI summarises the assignment in plain language ("Darf Abteilung Logistik inkl. Unterabteilungen verwalten").
- An admin can assign only roles and scopes they hold themselves (Step 01 delegation rule per scope).
- A scoped admin gets 404 for users, units and invitations outside the scope, and 403 for actions on visible objects they may not change.

### US-ORG-006 — Deactivate, reactivate, anonymise

As HR I want to deactivate a leaver at once and have the data anonymised later.

- Deactivation ends all sessions on the next request, blocks login, removes the person from future audiences and keeps history.
- After 6 months (tenant setting) the anonymisation job runs every module's eraser; content stays and shows "Ehemalige:r Mitarbeiter:in".
- The last account with role management cannot be deactivated (Step 01 guard).

### US-ORG-007 — Answer a data subject request

As HR I want to export or erase one person's data.

- Export queues a job, builds a ZIP (JSON per module + README), stores it encrypted for 7 days and offers a single-use signed download.
- Erasure needs re-authentication, a typed confirmation and a recorded reason; it produces an erasure report.
- A module with `#[PersonalData]` fields but without exporter or eraser fails CI.

### US-ORG-008 — Enable modules and inform the works council

As an owner I want to switch modules on and off and hand the works council a sheet per module.

- Enabling a module whose dependency is off returns 422 with the missing dependency.
- The sheet is generated from code metadata (data categories, purposes, roles, retention, AI usage) with the disclaimer „Vorlage – keine Rechtsberatung“.

### US-ORG-009 — Holiday calendars

As an admin I want each location to have the statutory holidays of its Bundesland plus company days.

- Statutory holidays for all 16 Bundesländer are computed per year (fixed dates, Easter-relative, Buß- und Bettag).
- Municipal holidays (Augsburger Friedensfest, Fronleichnam in parts of Saxony and Thuringia) are added as company extra days.
- A company day applies to one location or, without a location, to every location. A location with its own company days cannot be deleted (409 `unit-in-use`).
- Rules and their sources: [organisation-holidays.md](organisation-holidays.md).

### US-ORG-010 — Read the audit log

As an auditor I want to filter, read and export the tenant's audit events and see that the chain is intact.

- Cursor pagination, filters by actor, action, subject and date; CSV export runs async for large ranges and is itself audited.

## 4. Screens & UX

| Screen | Route | Primary action | States (loading / empty / error / limited) | Mobile notes |
| --- | --- | --- | --- | --- |
| Admin overview | `/admin` | Next recommended action (wizard, invite, …) | skeleton cards; empty = start wizard; limited = only sections the admin may see | stacked cards |
| Setup wizard | `/admin/setup` | „Weiter“ / „Einrichtung abschließen“ | resumes saved step; error keeps answers | one question per screen |
| Company | `/admin/company` | „Speichern“ | form skeleton | — |
| Locations | `/admin/locations` | „Standort anlegen“ | empty teaches; holiday preview per location | list, not table |
| Departments | `/admin/departments` | „Abteilung anlegen“ | tree skeleton; empty teaches | tree with move via menu |
| Teams | `/admin/teams` | „Team anlegen“ | | |
| Users | `/admin/users`, `/admin/users/{id}` | „Einladen“ | DataTable states; detail tabs only if permitted | cards below 768 px |
| Invitations | `/admin/invitations` | „Einladen“ | sending progress | batch print on desktop |
| Roles | user detail → Rollen | „Rolle zuweisen“ | disabled options explain delegation | |
| Modules | `/admin/modules` | toggle per card | confirmation explains hiding | |
| Holidays | `/admin/holidays` | „Firmentag hinzufügen“ | year switch | |
| Privacy | `/admin/privacy` | „Export anfordern“ | job progress; report | |
| Works-council sheets | `/admin/modules` (per card) | download | | |
| Audit log | `/admin/audit` | „Exportieren“ | detail drawer; chain badge | |
| Tenant login | `/{tenantSlug}/login` | „Anmelden“ | from Step 01/02 | large targets |

### 4.1 Wizard (S03-P03)

| # | Question | Suggestion it produces |
| --- | --- | --- |
| 1 | Branche (Produktion, Handel, Dienstleistung, Handwerk, Gesundheit, Öffentlich, Sonstige) | Department set per industry (for example Produktion → Geschäftsführung, Produktion, Logistik, Einkauf, Vertrieb, Verwaltung) |
| 2 | Größe (bis 20, 21–100, 101–500, über 500) | Whether HR and department-lead roles are suggested (from 21) |
| 3 | Standorte mit Bundesland | Locations and their holiday calendars |
| 4 | Abteilungen (pre-filled from 1, editable) | Department tree (flat by default, nesting allowed) |
| 5 | Module | Entitlements, respecting dependencies |
| 6 | Wer verwaltet mit? (people by e-mail, role Admin or HR) | Invitations with preset roles |

Every suggestion is marked „Vorschlag“. Stable keys (industry template key + name) make applying idempotent.

Implementation: `SetupState` stores the answers, the step and the applied keys (`location:<name>`, `department:<name>`, `invitation:<email>`). A key applied once is never applied again, so a suggestion the admin deleted later does not come back. A unit with the same name counts as applied. Module answers go through the dependency check; one failing part rolls back the whole apply. Size answers stay stored for the frontend (role suggestions from 21 people). Department sets per industry: `DepartmentTemplates`.

## 5. Domain model

```mermaid
classDiagram
  Company "1" -- "1" Tenant
  Location "*" -- "1" HolidayCalendar
  Department "*" -- "0..1" Department : parent
  Team "*" -- "0..1" Department : home
  OrgProfile "1" -- "1" Membership
  OrgProfile "*" -- "0..1" Department
  OrgProfile "*" -- "0..1" Location
  OrgProfile "*" -- "0..1" OrgProfile : manager
  TeamMember "*" -- "1" Team
  TeamMember "*" -- "1" Membership
  Invitation "*" -- "0..1" Membership : accepted as
  HolidayCalendar "*" -- "*" HolidayRule : Bundesland (platform)
```

- **Company** (one per tenant): legal name, address, optional VAT ID, default locale, timezone.
- **Location**: name, address, Bundesland (`DE-BY` …), timezone, holiday calendar, status `active | archived`.
- **Department**: name, optional code, parent, head membership, status; **materialised path** (`/a/b/c/`) for subtree queries; invariant: no cycles, path updated on move for the whole subtree in one transaction.
- **Team**: name, description, optional home department, lead, members (`TeamMember`).
- **OrgProfile** (one per membership): job title, department, location, manager (membership), personnel number (unique per tenant, optional), start date (optional). Invariant: no manager cycles.
- **Invitation**: channel `email | qr | code`, token hash (SHA-256), fallback code hash, expiry, preset department/team/roles, invited e-mail (email channel only), first name (QR card), state machine below.
- **HolidayRule** (platform, code `StatutoryHolidays`): statutory holidays per Bundesland, 2024–2035; **HolidayCalendar**: not stored, it is the Bundesland of a location plus the **CompanyDay** rows (tenant; date, name, optional location). The calendar ID in the API is the location ID.
- **SetupState** (tenant): answers per question, current step, applied flag.
- **SubjectExport** / **ErasureReport** (tenant): job state, requester, encrypted file reference, expiry, counts per module.

Invitation states:

| From | Event | To |
| --- | --- | --- |
| `pending` | accepted with valid token | `accepted` |
| `pending` | revoked by admin | `revoked` |
| `pending` | expiry passed (job or on read) | `expired` |
| `pending` | resent | `pending` (new token, old token invalid) |
| `accepted`, `revoked`, `expired` | any | — (terminal) |

Membership lifecycle (Tenant) extended: `invited → active → suspended (= deaktiviert) → active` and `suspended → anonymised` by the job after the retention.

### 5.1 Scope model (S03-P04)

- A role assignment has an optional scope: **none** (whole tenant), **location**, **department** (the department and its subtree) or **team**.
- A member's effective rights are the **union** of all assignments. A permission held with tenant scope covers everything.
- "Subject in scope" means: the subject's profile location equals the scope location; or the subject's department is in the scope subtree; or the subject is a member of the scope team.
- **Managers** read (not change) the profiles of their direct and indirect reports through the manager relation, independent of roles. This read path comes with the directory and org chart in Step 04; the admin API of Step 03 checks roles only.
- A scoped assignment grants only permissions marked `scopable` (`organisation.user.read/manage/deactivate`, `organisation.invitation.manage`, `organisation.role.assign_scoped`); other permissions of the role have no effect in it.
- Delegation: a scoped assignment needs `organisation.role.assign_scoped` and every scopable permission of the role, each with a scope that contains the target scope (a department contains its sub-departments and the teams whose home department lies in it). A company-wide assignment needs `tenant.role.manage` and every permission of the role company-wide.
- Scoped invitation managers see invitations with a preset unit inside their scope and their own invitations; new invitations must preset a unit inside the scope.

### 5.2 Accounts without e-mail (S03-P05, decided 2026-12-18)

- Same password policy as every account (≥ 12 characters, breach check) and the same lockout: 5 attempts per account in 15 minutes, then 20 per hour (applies to every account since 2026-12-18).
- No e-mail reset: an admin or HR issues a start password (`kx7m-2pqa-9rtz-h4wc` pattern, single-use, 14 days, forced change at the next sign-in; the session may only call `/api/v1/me/password` until then). Issuing it also resets the sign-in limit, so it is the unlock procedure. Only accounts without e-mail get start passwords: an account with e-mail may belong to other companies too and resets its own password. Audited as `start_password.issued`.
- MFA by TOTP app on the employee's own phone is available; it is not required for employee roles.
- Permissions marked `administrative` (for example role management, entitlements, branding, erasure) can never be held by an account without e-mail; assignment returns 422 `email-required-for-role`.

### 5.3 Deactivation and anonymisation (S03-P06, decided 2026-12-18)

| State | Login | Content | Name shown | Data |
| --- | --- | --- | --- | --- |
| aktiv | yes | yes | name | all |
| deaktiviert | no; sessions end on the next request | kept | "Name (deaktiviert)" | kept |
| anonymisiert | no | kept | „Ehemalige:r Mitarbeiter:in“ | personal fields erased by every module's eraser |

Automatic anonymisation 6 months after deactivation (tenant setting, 1–36 months). Reactivation is possible until anonymisation.

## 6. Permissions

| Permission | Description | Default roles | Administrative |
| --- | --- | --- | --- |
| `organisation.company.update` | Change company data | Owner, Admin | yes |
| `organisation.location.manage` | Create, change, archive locations | Owner, Admin | no |
| `organisation.department.manage` | Create, change, move, archive departments | Owner, Admin | no |
| `organisation.team.manage` | Create, change teams and members | Owner, Admin, HR | no |
| `organisation.user.read` | Read users and profiles in scope | Owner, Admin, HR, Auditor | no |
| `organisation.user.manage` | Change profiles in scope, reset start passwords | Owner, Admin, HR | no |
| `organisation.user.deactivate` | Deactivate and reactivate users in scope | Owner, Admin, HR | yes |
| `organisation.invitation.manage` | Create, resend, revoke invitations and print cards in scope | Owner, Admin, HR | no |
| `organisation.role.assign_scoped` | Assign and remove roles of people (scopable) | Owner, Admin | yes |
| `organisation.setup.manage` | Run and apply the setup wizard | Owner | yes |
| `organisation.works_council_sheet.generate` | Download works-council sheets | Owner, Admin, HR | no |
| `tenant.entitlement.manage` | Enable or disable modules (Step 01) | Owner | yes |
| `organisation.holiday_calendar.manage` | Add and remove company days (named `tenant.holiday_calendar.manage` in the checklist; calendars belong to Organisation) | Owner, Admin, HR | no |
| `privacy.registry.read` | Read the personal-data registry | Owner, Admin, HR, Auditor | no |
| `privacy.subject.export` | Export one person's data | Owner, HR | yes |
| `privacy.subject.erase` | Erase one person's data | Owner | yes |
| `audit.event.view` | Read the audit log (Step 01 name; the Step 03 checklist says `audit.event.read`, the existing name is kept so that no role changes) | Owner, Auditor | no |
| `audit.event.export` | Export the audit log | Owner, Auditor | yes |

`organisation.setup.manage` is added to the Step 03 catalogue so that the wizard is not tied to `organisation.company.update`. Role templates: Owner, Admin, Employee, Auditor (Step 01) plus **HR** (new in Step 03). Department leads use the Admin or HR template with a department scope.

## 7. API

| Method | Path | Permission | Notes |
| --- | --- | --- | --- |
| GET / PATCH | `/api/v1/organisation/company` | session / `organisation.company.update` | |
| GET / POST | `/api/v1/organisation/locations` | session / `organisation.location.manage` | |
| GET / PATCH / DELETE | `/api/v1/organisation/locations/{id}` | as above | delete 409 when referenced |
| GET / POST | `/api/v1/organisation/departments` | session / `organisation.department.manage` | tree as flat list with path |
| GET / PATCH / DELETE | `/api/v1/organisation/departments/{id}` | as above | |
| POST | `/api/v1/organisation/departments/{id}/move` | `organisation.department.manage` | 422 on cycle |
| GET / POST | `/api/v1/organisation/teams` | session / `organisation.team.manage` | |
| GET / PATCH / DELETE | `/api/v1/organisation/teams/{id}` | as above | |
| PUT | `/api/v1/organisation/teams/{id}/members` | `organisation.team.manage` | |
| GET | `/api/v1/organisation/users` | `organisation.user.read` (scoped) | paginated, filters, search |
| GET / PATCH | `/api/v1/organisation/users/{id}` | `organisation.user.read` / `.manage` | DTO without credentials |
| POST | `/api/v1/organisation/users/{id}/start-password` | `organisation.user.manage` | returns the start password once |
| POST | `/api/v1/organisation/users/{id}/deactivate`, `…/reactivate` | `organisation.user.deactivate` | |
| POST | `/api/v1/organisation/users/import` | `organisation.invitation.manage` | CSV ≤ 500 rows, dry run |
| GET / POST | `/api/v1/organisation/invitations` | `organisation.invitation.manage` | |
| POST / DELETE | `/api/v1/organisation/invitations/{id}/resend`, `/{id}` | as above | |
| POST | `/api/v1/organisation/invitations/cards` | as above | PDF, ≤ 200; POST because printing replaces the secrets of the printed invitations |
| GET / POST | `/api/v1/auth/invitations/{token}`, `…/accept`, `/api/v1/auth/invitations/code` | public, rate-limited | contract from Step 02; the code endpoint returns a link token |
| GET / PUT | `/api/v1/organisation/users/{id}/roles` | `organisation.user.read` / `organisation.role.assign_scoped` | `{assignments: [{roleId, scopeType?, scopeId?}]}`; the Step 01 `PUT /api/v1/memberships/{id}/roles` changes only company-wide assignments |
| GET / PUT | `/api/v1/tenant/entitlements` | session / `tenant.entitlement.manage` | Step 01 endpoint; items carry `dependencies`; 422 `module-dependency-missing` (`missing`) or `module-required` (`requiredBy`) |
| GET / PUT / POST | `/api/v1/organisation/setup`, `…/apply` | `organisation.setup.manage` | resumable, idempotent |
| GET | `/api/v1/organisation/holiday-calendars/{locationId}?year=` | session | statutory and company days; years 2024–2035 |
| GET / POST | `/api/v1/organisation/company-days?year=` | `organisation.holiday_calendar.manage` | 409 `company-day-taken` |
| DELETE | `/api/v1/organisation/company-days/{id}` | as above | |
| GET | `/api/v1/privacy/registry` | `privacy.registry.read` | fields of enabled modules with export/erasure exemptions |
| GET | `/api/v1/privacy/erasures` | `privacy.registry.read` | latest 100 erasure reports |
| POST | `/api/v1/privacy/subjects/{membershipId}/exports` | `privacy.subject.export` | 202; built by `BuildSubjectExportsTask` (≤ 3 per minute) |
| GET | `/api/v1/privacy/exports` | `privacy.subject.export` | exports the current member requested |
| POST / GET | `/api/v1/privacy/exports/{id}/link`, `…/download` | `privacy.subject.export`, requester only | signed link valid 10 minutes; one download (then 410 `export-gone`); 409 `export-not-ready` |
| POST | `/api/v1/privacy/subjects/{membershipId}/erasure` | `privacy.subject.erase` + re-auth | `{confirmation, reason}`; the person must be deactivated (409 `erasure-needs-deactivation`); confirmation = display name (422 `erasure-confirmation-mismatch`) |
| GET | `/api/v1/organisation/works-council-sheets/{moduleKey}.{pdf,md}` | `organisation.works_council_sheet.generate` | |
| GET | `/api/v1/audit/events`, `/api/v1/audit/events/{id}` | `audit.event.view` | cursor pagination |
| POST | `/api/v1/audit/exports` | `audit.event.export` | async CSV |

## 8. Events

| Event | Emitted when | Consumers |
| --- | --- | --- |
| `CompanySettingsUpdated` | company data changed | Branding (name), later Billing |
| `LocationCreated`, `LocationChanged` | location saved | Absence (Step 19), Resources (Step 20) |
| `DepartmentChanged` | created, renamed, moved, archived | audience caches (Step 05) |
| `TeamMembershipChanged` | members of a team changed | audience caches |
| `InvitationCreated`, `InvitationAccepted` | invitation lifecycle | Notification (Step 04) |
| `MembershipSuspended` (deactivated), `MembershipActivated` (reactivated), `MembershipAnonymised` (erased) | lifecycle; Tenant events, the first two with their Step 01 names | every module with personal data |
| `HolidayCalendarChanged` | company day added or removed | Absence (Step 19), Calendar (Step 18) |
| `TenantSetupCompleted` | wizard applied | Dashboard (Step 04) onboarding card |

All events go through the transactional outbox (Step 01).

### Audit catalogue (Step 03)

| Action | Metadata (allow-list) |
| --- | --- |
| `company.updated`, `location.changed`, `department.changed`, `team.changed` | `changed` (field names only) |
| `location.created` | `name`, `bundesland` |
| `department.created` | `name`, `parentId` |
| `department.moved` | `fromParentId`, `toParentId` |
| `location.deleted`, `department.deleted`, `team.created`, `team.deleted` | `name` |
| `profile.changed` | `changed` (field names only, never values) |
| `invitation.created` | `channel`, `roleCount` |
| `invitation.resent`, `invitation.revoked`, `invitation.accepted` | `channel` |
| `invitation.cards_printed` | `count` |
| `role.assigned`, `role.removed` | `roleId`, `roleName`, `scopeType`, `scopeId` |
| `membership.deactivated`, `membership.reactivated`, `start_password.issued` | — |
| `team.members_changed` | `added`, `removed` (counts) |
| `setup.applied` | `locations`, `departments`, `modules`, `invitations` (counts created now) |
| `privacy.erasure_executed` | `trigger` (`request`, `retention`), `rows`; subject = membership |
| `company_day.added`, `company_day.removed` | `day`, `name`, `locationId` |

Further actions (invitations, profiles, roles with scope, deactivation, privacy) are added with their endpoints.

## 9. Personal data & retention

| Field / entity | Category | Purpose | Legal basis (to review) | Retention | Visible to |
| --- | --- | --- | --- | --- | --- |
| OrgProfile: job title, department, location, manager, start date | Employment | Organise work, audiences, scopes | Art. 6(1)(b) GDPR, § 26 BDSG | Until anonymisation | Admins/HR in scope, managers (reports) |
| OrgProfile: personnel number | Identity | Sign-in without e-mail | Art. 6(1)(b) GDPR | Until anonymisation | Admins/HR in scope, the person |
| Invitation: e-mail, first name | Contact / Identity | Deliver the invitation | Art. 6(1)(b) GDPR | Deleted 30 days after acceptance, revocation or expiry | Admins/HR in scope |
| Team membership | Employment | Audiences | Art. 6(1)(b) GDPR | Until anonymisation | Members of the tenant |
| Subject export file | all categories of the person | Answer Art. 15/20 requests | Art. 6(1)(c) GDPR | 7 days, encrypted | Requester |
| Erasure report | Identity (membership ID only) | Prove erasure | Art. 6(1)(c) GDPR | 3 years | Owner, Auditor |
| CSV import file | Identity / Contact | Bulk invitations | Art. 6(1)(b) GDPR | Deleted after processing, ≤ 24 h | Uploader |

### 9.2 Export and erasure contracts (S03-B19, S03-T03)

- Every module implements `PersonalDataExporter` and `PersonalDataEraser` (`Shared\Application\Privacy`) for its entities with `#[PersonalData]` fields. `PrivacyContractTest` fails when an entity is not covered and has no `#[PrivacyExemption]` with a reason.
- Exemptions: `AuditEvent` (erasure: proof of administrative actions, 2 years), `BreakGlassGrant` (platform operator record), `ErasureReport` (proof of erasure, 3 years).
- Erasure runs every eraser in one transaction: Organisation (profile, team memberships, invitations to the address, links as manager, lead or head), Tenant (roles removed; the membership row stays with status `removed` and a random user ID, event `MembershipAnonymised`), Identity (sessions in the tenant; the account with MFA and tokens only when it was the last membership and is no platform operator).
- Not touched by erasure: relayed outbox rows and PHP session rows. Both expire on their own schedule (outbox purge after relay, session lifetime).
- The privacy permissions belong to the kernel module key `privacy`, which is code of this module.
- Export (S03-B18, S03-S07): a ZIP with `README.txt` and one JSON file per exporter section (`organisation`, `membership`, `account`, `audit`), no passwords, keys or hashes. Stored encrypted (XChaCha20-Poly1305, `PRIVACY_EXPORT_KEY`, export ID as associated data) in the default storage; the file goes on download, file and row go 7 days after the request. The requester gets an e-mail without a link. Erasure deletes open exports of the person.
- Anonymisation (S03-B16): `AnonymiseLeaversTask` runs hourly; it erases people deactivated longer than the company setting `anonymiseAfterMonths` (default 6, 1–36, `PATCH /organisation/company`) with trigger `retention`, at most 50 people or 30 seconds per run, and deletes erasure reports older than 3 years. `tenant_membership.suspended_at` starts the period; people deactivated before this release start on the migration date.

Works-council relevance: **yes**. The Organisation sheet states that the module stores organisational data and does not monitor behaviour or performance; the audit log records administrative actions only.

### 9.1 Works-council sheet content model (S03-P07)

Each module provides a `WorksCouncilSheetProvider` with: module name and purpose; data categories (from the `#[PersonalData]` registry); purposes; roles with access (from permission definitions); retention (from the registry); AI usage (from the AI skill registry, "keine" until Step 07); a monitoring statement (`none` / `technically possible, not used` / `used for …`); contact for questions. The output starts with „Vorlage – keine Rechtsberatung“; a labour-law reviewer checks the template before the pilot (Step 10).

### Facade for other modules (S03-B23)

`App\Organisation\Application\Api\OrganisationFacade` works in the current tenant and counts only active members:

- `resolveAudience(AudienceSpec)`: union of everyone, locations, departments (with sub-departments), teams and single members; sorted membership IDs.
- `isInScope(MembershipId, Scope)`, `managerOf(MembershipId)`, `unitsOf(MembershipId)` (location, department path, teams, manager) as `MemberUnits`.

Each call runs a fixed number of queries, independent of the member count.

## 10. AI skills

None in Step 03. The admin copilot (I-27) is deferred to Step 28.

## 11. Notifications, search, dashboard, inbox

| Integration | Detail |
| --- | --- |
| Notifications | Invitation e-mails (Step 03, throttled); in-app notifications from Step 04 |
| Search provider | Users and units in Step 04 (directory) |
| Dashboard | Setup progress card in Step 04 |
| Inbox | Export ready, invitation accepted (Step 04) |

## 12. Non-functional requirements

- Users list ≤ 300 ms p95 for 2,000 members (DDEV); audience resolution for 2,000 members in one query per unit type.
- Cron jobs (invitation expiry, export cleanup, anonymisation, audit export, mail throttling) chunked under 45 s.
- PDF generation without system binaries (pure PHP), 200 cards across cron ticks.
- Every admin page works at 360 px, keyboard-only, de + en, five states.

## 13. Risks & open questions

- **Scope mistakes leak data.** Mitigation: one `OrganisationScopeResolver`, scope tests per endpoint, 404 for out-of-scope reads.
- **Personnel-number enumeration.** Mitigation: generic errors, rate limits, timing parity tests.
- **Holiday rules are legal data.** Mitigation: reference table 2026–2030 reviewed and recorded (S03-D04).
- **Works-council sheet is not legal advice.** Disclaimer and reviewer before the pilot.
- **PDF library on shared hosting.** Verified in S03-O02 before the card batch is built.
- Open: none (kickoff decisions recorded in [Step 03](../04-steps/step-03-organisation-admin.md#open-questions)).
