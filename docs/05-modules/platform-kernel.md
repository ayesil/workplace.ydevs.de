# Module Spec — Platform kernel (Shared, Identity, Tenant, Audit)

- **Code folder:** `src/Shared`, `src/Identity`, `src/Tenant`, `src/Audit` · `frontend/src/features/identity`
- **Step:** S01 · **Status:** Reviewed (kickoff decisions of 2026-12-16 applied)
- **Owner:** Abdullatif Yeşil

## 1. Purpose

The kernel lets a person sign in, work inside exactly one company (tenant) at a time, and do only what a named permission allows. Every sensitive action is recorded in a tamper-evident audit log. All later modules depend on these guarantees, so the kernel must be small, well tested and stable.

Success measures:

- 0 cross-tenant leaks in the automated cross-tenant suite (hard gate, every step).
- Every endpoint is covered by a permission-denial test.
- `app:audit:verify` reports an intact chain on staging at every gate.

## 2. Personas & jobs-to-be-done

| Persona | Job | Frequency |
| --- | --- | --- |
| Employee | Sign in with e-mail or personnel number, stay signed in during a work session, sign out | Daily |
| Employee | Reset a forgotten password; set up and use TOTP MFA | Rarely |
| Employee with several companies | Switch the active tenant | Weekly |
| Tenant owner / admin | Create and assign roles; set the security policy (MFA for admins, session timeouts, breach check) | Monthly |
| Tenant owner | See who did what (audit log; viewer UI in Step 03) and when the platform operator accessed the tenant | On demand |
| Platform operator (product owner) | Create tenants; get time-limited, read-only access for support (break-glass) | Rarely |

## 3. User stories & acceptance criteria

### US-001 — Sign in

As an employee I sign in with my e-mail address or personnel number and my password, so that I can work in my company's workspace.

- Given a valid e-mail and password, when I submit the login form, then I get a session for my active membership and the session ID is regenerated.
- Given a personnel number, when I submit it on `/{tenantSlug}/login`, then it is resolved only inside that tenant; the same number in another tenant never matches. (The personnel-number field is owned by Organisation and completed in Step 03; Step 01 provides the resolver interface.)
- Given an unknown account, a wrong password, an inactive membership or a suspended tenant, then the response body and status are identical and the timing differs by less than the test tolerance (dummy hash for unknown accounts).
- Given MFA is enabled, then the login returns `mfa_required` and the session has no permissions until `POST /api/v1/auth/mfa/verify` succeeds.
- Given 30 minutes without activity (tenant default), then the next request returns 401 and the SPA keeps unsaved input in memory.

### US-002 — Reset a password

- `POST /api/v1/auth/password/forgot` always returns 202, whether the account exists or not.
- The token is single-use, at least 256 bits, stored hashed, and expires after 30 minutes.
- A successful reset revokes all other sessions and writes an audit event.

### US-003 — Tenant isolation

As a tenant owner I am sure that no other company can see or change our data.

- Every tenant-owned read and write is filtered by the active tenant on the server.
- An ID that belongs to another tenant returns **404**, never 403.
- The two-tenant fixture (`TenantA`, `TenantB`) is used by the `CrossTenantAccessTest` trait for every tenant-owned resource; a coverage report lists resources without the trait and fails the build.

### US-004 — Roles and permissions

- Permissions are named `<module>.<resource>.<action>` and registered in code by each module.
- Roles bundle permissions; business code checks permissions only, never role names.
- A tenant admin can grant only permissions they hold (delegation rule).
- The last member holding `tenant.role.manage` cannot lose it (409).

### US-005 — Audit

- Audit rows are append-only: the application never updates or deletes them, and database triggers reject `UPDATE` and `DELETE` (see §9).
- Each tenant has its own hash chain; platform events have a separate chain.
- `app:audit:verify [--tenant=]` recomputes the chain and reports the first broken sequence.

### US-006 — Break-glass

- Only the platform operator (product owner) can start it, with MFA, a reason and a ticket reference.
- Access is **read-only**, lasts at most **60 minutes**, and ends automatically.
- The grant is written to the platform chain **and** the tenant chain, and all tenant owners get an e-mail.

## 4. Screens & UX

Step 01 screens are unstyled but accessible (design system arrives in Step 02).

| Screen | Route | Primary action | States | Mobile notes |
| --- | --- | --- | --- | --- |
| Login | `/login`, `/{tenantSlug}/login` | "Anmelden" | idle, submitting, generic error, rate-limited (shows wait time), locked | One field "E-Mail-Adresse oder Personalnummer" + password |
| MFA challenge | `/login/mfa` | "Bestätigen" | idle, wrong code, recovery-code mode, too many attempts | Numeric keyboard for TOTP |
| Forgot / reset password | `/password/forgot`, `/password/reset#{token}` (token in the fragment: not sent to the server, not in logs) | "Link senden" / "Passwort speichern" | sent (always), invalid/expired token, policy errors | — |
| MFA enrolment | `/me/security` | "Aktivieren" | QR + manual key, confirm, recovery codes shown once (copy, download .txt) | — |
| Sessions | `/me/security` | "Abmelden" per session, "Alle anderen abmelden" | list, current marked, empty, error | — |
| Tenant switch | header menu | select tenant | single tenant (hidden), several tenants | — |
| Wrong tenant / not found | any | "Zur Startseite" | 404 | — |

## 5. Domain model

```mermaid
classDiagram
  class Tenant { id; slug; name; country; locale; timezone; status }
  class TenantSetting { tenantId; key; value }
  class User { id; email?; displayName; passwordHash; locale; status }
  class Membership { id; tenantId; userId; status; joinedAt }
  class Role { id; tenantId; name; template? }
  class RolePermission { roleId; permission }
  class MembershipRole { membershipId; roleId; scope? }
  class UserSession { id; userId; membershipId; createdAt; lastSeenAt; mfaPassed; uaFamily; ipPrefix }
  class MfaTotp { userId; encryptedSecret; confirmedAt; lastUsedStep }
  class RecoveryCode { userId; hash; usedAt? }
  class PasswordResetToken { userId; hash; expiresAt; usedAt? }
  class AuditEvent { id; chain; sequence; occurredAt; actor; action; subject; metadata; prevHash; hash }
  class OutboxMessage { id; type; payload; tenantId?; createdAt; relayedAt? }
  class BreakGlassGrant { id; tenantId; operatorId; reason; ticket; expiresAt; endedAt? }
  class ModuleEntitlement { tenantId; module; enabled }
  Tenant "1" --> "*" Membership
  User "1" --> "*" Membership
  Membership "1" --> "*" MembershipRole
  Role "1" --> "*" RolePermission
  Role "1" --> "*" MembershipRole
```

Platform-scoped (no `tenant_id`, marked `#[PlatformScoped]`): `Tenant`, `User`, `MfaTotp`, `RecoveryCode`, `PasswordResetToken`, platform `AuditEvent` chain. All others are `TenantOwned`.

Membership states: `invited → active ⇄ suspended → removed`. Only `active` memberships can sign in. Tenant states: `active ⇄ suspended`; a suspended tenant behaves like a wrong password at login.

## 6. Permissions

| Permission | Description | Default roles |
| --- | --- | --- |
| `tenant.settings.view` | View tenant settings and security policy | Owner, Admin |
| `tenant.settings.manage` | Change settings and the security policy (re-authentication required) | Owner |
| `tenant.role.view` | View roles and their permissions | Owner, Admin |
| `tenant.role.manage` | Create, change and assign roles (delegation rule applies) | Owner, Admin |
| `tenant.entitlement.manage` | Enable or disable modules | Owner |
| `audit.event.view` | Read the tenant audit log (viewer UI in Step 03) | Owner, Auditor |
| `identity.session.manage_own` | List and revoke own sessions | All members |
| `identity.mfa.manage_own` | Enrol and disable own MFA | All members |

Role templates: **Owner**, **Admin**, **Employee**, **Auditor** (read-only). Platform operator rights are not tenant permissions; they exist only on the platform side and only through break-glass.

## 7. API

| Method | Path | Permission | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/auth/csrf` | public | CSRF token for the SPA |
| POST | `/api/v1/auth/login` | public, rate-limited | `{identifier, password, tenant?}`; regenerates the session ID and rotates CSRF tokens, so the SPA fetches a new token after sign-in |
| POST | `/api/v1/auth/mfa/verify` | pending-MFA session | TOTP or recovery code, 5 attempts per challenge |
| POST | `/api/v1/auth/logout` | authenticated | |
| POST | `/api/v1/auth/password/forgot` | public, rate-limited | always 202 |
| POST | `/api/v1/auth/password/reset` | token | revokes other sessions |
| POST | `/api/v1/auth/reauthenticate` | authenticated | valid for 10 minutes |
| GET | `/api/v1/me` | authenticated | user, active membership, tenant, permissions, modules |
| GET | `/api/v1/me/memberships` · POST `/api/v1/me/active-membership` | authenticated | tenant switch regenerates the session |
| GET · DELETE | `/api/v1/me/sessions`, `/api/v1/me/sessions/{id}` | `identity.session.manage_own` | |
| POST | `/api/v1/me/mfa/totp`, `/api/v1/me/mfa/totp/confirm` · DELETE `/api/v1/me/mfa/totp` | `identity.mfa.manage_own` (+ re-auth to disable) | |
| POST | `/api/v1/me/mfa/recovery-codes` | `identity.mfa.manage_own` + re-auth | regenerates 10 codes |
| GET · POST | `/api/v1/roles` · GET · PATCH `/api/v1/roles/{id}` | `tenant.role.view` / `tenant.role.manage` | |
| PUT | `/api/v1/memberships/{id}/roles` | `tenant.role.manage` | delegation + last-owner guard |
| GET · PATCH | `/api/v1/tenant/settings` | `tenant.settings.view` / `.manage` | |
| GET · PUT | `/api/v1/tenant/entitlements` | `tenant.settings.view` / `tenant.entitlement.manage` | |

Console: `app:tenant:create`, `app:permissions:sync`, `app:audit:verify`, `app:personal-data:map`, `app:platform:break-glass`.

## 8. Events

| Event | Emitted when | Consumers |
| --- | --- | --- |
| `TenantCreated` | `app:tenant:create` | Audit; later Organisation (setup wizard, Step 03) |
| `MembershipActivated` / `MembershipSuspended` | membership state change | Audit; sessions revoked on suspend |
| `RoleAssigned` / `RoleRevoked` | role assignment changes | Audit; permission cache of the next request |
| `PasswordChanged` | change or reset | Audit; sessions revoked |
| `MfaEnabled` / `MfaDisabled` | MFA state change | Audit |
| `EntitlementChanged` | module on/off | Audit; navigation (Step 02) |

All events go through the transactional outbox and are relayed by `app:cron:tick`.

## 9. Personal data, security & retention

| Field / entity | Category | Purpose | Legal basis (to review) | Retention | Visible to |
| --- | --- | --- | --- | --- | --- |
| `User.email`, `displayName` | Identity | Sign-in, display | Contract (Art. 6(1)(b)) | Until the account is deleted | User; tenant admins of shared tenants |
| `User.passwordHash`, `MfaTotp.encryptedSecret`, `RecoveryCode.hash` | Credentials | Authentication | Contract | Until changed or the account is deleted | Nobody (never returned) |
| `UserSession` (UA family, IP prefix /24 or /48) | Usage | Security, own session list | Legitimate interest (Art. 6(1)(f)) | Until expiry + 30 days | User only |
| `PasswordResetToken.hash` | Credentials | Reset | Contract | 30 minutes, cleaned daily | Nobody |
| `AuditEvent` | Security log | Accountability, incident analysis | Legitimate interest / legal obligation (to be reviewed) | **2 years** (decision 2026-12-16; legal review in Step 10) | `audit.event.view` |
| `BreakGlassGrant` | Security log | Operator accountability | Legitimate interest | 2 years | Platform operator; tenant owners |

**Security policy defaults (decisions of 2026-12-16):**

- Session timeouts: **30 minutes idle, 12 hours absolute**. Tenant admins may change them within **15 minutes–24 hours** (idle ≤ absolute).
- Breach-password check (HIBP k-anonymity): **on by default**, tenants may switch it off. Only the first 5 hex characters of the SHA-1 hash leave the server. If the service is unreachable, the password is accepted and the check is logged as skipped.
- MFA required for admin roles: off by default, tenants may switch it on.

**Audit append-only protection (decision 2026-12-16, verified on All-Inkl staging):**

- The All-Inkl database user holds `ALL PRIVILEGES` on its database; privileges cannot be split or revoked per table.
- Triggers are allowed (`log_bin_trust_function_creators = 1`): a test trigger rejected `UPDATE` on a probe table, then the probe was removed.
- Therefore: `BEFORE UPDATE` and `BEFORE DELETE` triggers on `audit_event` reject changes, **and** the hash chain detects any change, **and** a PHPStan/Deptrac rule forbids update/delete code paths.
- **Residual risk:** anyone with the database credentials can drop the triggers and rewrite rows. The hash chain then detects the change at the next `app:audit:verify`, but cannot prevent it. Mitigation in Step 10: a scheduled export of the chain head hash to a location outside the database (for example the error-tracking or uptime service). Revisit on the VPS (Step 13) with a separate, insert-only database user.

Works-council relevance: **yes** (sign-in records, session metadata, audit). The information sheet states: no tracking of working time or behaviour through sessions; the IP is stored only as a prefix; audit is for security and accountability, not performance evaluation (G17).

## 10. AI skills

None. AI never takes part in authentication or authorisation decisions (G20).

## 11. Notifications, search, dashboard, inbox

| Integration | Detail |
| --- | --- |
| Notifications | E-mail only in Step 01: password reset, new sign-in from a new device family (optional), break-glass started. In-app notifications arrive in Step 04. |
| Search provider | None |
| Dashboard widgets | None |
| Inbox items | None |
| Command palette actions | None (Step 04) |

## 12. Non-functional requirements

- Login p95 < 500 ms on staging, excluding the deliberate progressive delay after failures.
- Password hashing: Symfony `auto` (argon2id) tuned to ≈ 250 ms on the All-Inkl CPU; the dummy hash for unknown accounts uses the same cost.
- Rate limits: login 5 per minute per hashed identifier and 20 per minute per IP with progressive delay; MFA 5 attempts per challenge; password reset 3 per hour per identifier and 20 per hour per IP.
- Rate-limiter and session storage use the database (PDO) on shared hosting; Redis from Step 13.
- All screens meet WCAG 2.2 AA with keyboard-only use.

## 13. Risks & open questions

- Shared-hosting session storage in the database adds write load: measure on staging with the k6 smoke in Step 01 (S01-O0x) and keep the session write only on change (`lazy`).
- Personnel-number login depends on Organisation (Step 03): Step 01 ships a `LoginIdentifierResolver` interface with the e-mail resolver and a test double for personnel numbers.
- Break-glass with write access is **not** offered (decision 2026-12-16). If support ever needs to change tenant data, the tenant owner does it or grants a temporary role.
- Roles live in the Tenant module for now (decision 2026-12-16); moving them to Organisation is reviewed at the Step 03 kickoff.
- No database foreign keys between `tenant_membership` and `tenant` / `identity_user` yet: membership references users by ID only, so the Tenant module does not depend on Identity entities. Integrity is enforced in the use cases; tenants and accounts are not hard-deleted before the deletion tooling of Step 03, which revisits adding foreign keys.
- E-mail addresses with internationalised domains must be entered in Punycode (`xn--…`); PHP's validator rejects Unicode domains. Revisit if a pilot customer needs Unicode domains.
