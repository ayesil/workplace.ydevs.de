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

Step 01 screens are unstyled but accessible (design system arrives in Step 02). Public pages show the language switch; signed-in pages sit in the app shell (navigation, tenant switcher, language, sign-out).

| Screen | Route | Primary action | States | Mobile notes |
| --- | --- | --- | --- | --- |
| Login | `/login`, `/{tenantSlug}/login` | "Anmelden" | idle, submitting, generic error, rate-limited (shows wait time); tenant URL shows the tenant name, unknown slug shows the 404 page | One field "E-Mail-Adresse oder Personalnummer" + password; the tenant slug is remembered on the device for personnel numbers |
| MFA challenge | `/login/mfa` | "Bestätigen" | idle, wrong code, recovery-code mode, too many attempts (back to login) | Numeric keyboard for TOTP |
| Forgot / reset password | `/password/forgot`, `/password/reset#{token}` (token in the fragment: not sent to the server, not in logs) | "Link senden" / "Passwort speichern" | sent (always), invalid/expired token with "new link", policy errors | — |
| Forced MFA set-up | `/mfa/setup` | "Einrichtung abschließen" | QR + manual key, wrong code, recovery codes | Shown when the tenant requires MFA for admins |
| Security | `/me/security` | "Abmelden" per device, "Alle anderen Geräte abmelden", "Passwort ändern", MFA on/off, new recovery codes | list, current marked, empty, load error with retry; re-authentication dialog for sensitive changes; recovery codes shown once (copy, download .txt) | — |
| Tenant switch | app shell | "Unternehmen wechseln" | hidden with one membership; the app loads again after the switch | — |
| Session expired | dialog over any signed-in page | "Anmelden" | sign-in and MFA inside the dialog; the page and its input stay | — |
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

### Membership lifecycle

```mermaid
stateDiagram-v2
  [*] --> invited: invitation (Step 03)
  [*] --> active: tenant creation (first owner), app:tenant:create
  invited --> active: invitation accepted (Step 03)
  invited --> removed: invitation withdrawn (Step 03)
  active --> suspended: tenant admin (UI in Step 03)
  suspended --> active: tenant admin (UI in Step 03)
  active --> removed: tenant admin, offboarding (Step 03)
  suspended --> removed: tenant admin, offboarding (Step 03)
  removed --> [*]
```

`MembershipStatus::canBecome()` enforces exactly these transitions (`MembershipTest`). Only `active` memberships can sign in; suspending ends the member's sessions on their next request (`testSuspendingTheMembershipEndsTheSession`). In Step 01 only the console and tenant creation change memberships; the admin UI, invitations and the `anonymised` end state (personal data erased, row kept for references) come with Organisation in Step 03. Tenant states: `active ⇄ suspended`; a suspended tenant behaves like a wrong password at login.

## 6. Permissions

Catalogue as registered by the `PermissionProvider` classes and synchronised on every deploy (`app:permissions:sync`). Names follow `module.resource.action`. "Sensitive" permissions need a recent re-authentication where the action changes security settings, and are never granted by the Employee template.

| Permission | Module | Description | Role templates | Sensitive |
| --- | --- | --- | --- | --- |
| `tenant.settings.view` | Tenant | View tenant settings and security policy | Owner, Admin | yes |
| `tenant.settings.manage` | Tenant | Change settings and the security policy | Owner | yes |
| `tenant.role.view` | Tenant | View roles and their permissions | Owner, Admin | yes |
| `tenant.role.manage` | Tenant | Create, change and assign roles (delegation rule) | Owner, Admin | yes |
| `tenant.entitlement.manage` | Tenant | Enable or disable modules | Owner | yes |
| `audit.event.view` | Audit | Read the tenant audit log (viewer UI in Step 03) | Owner, Auditor | yes |
| `identity.session.manage_own` | Identity | List and revoke own sessions | all templates | no |
| `identity.mfa.manage_own` | Identity | Enrol and disable own MFA | all templates | no |
| `identity.password.change_own` | Identity | Change own password | all templates | no |

The Step 01 checklist proposed a longer list (`tenant.settings.read/update`, `tenant.security_policy.update`, `tenant.role.read/assign`, `tenant.membership.read`, `audit.event.export`, `identity.session.revoke_any`). Decision 2026-12-17 (confirmed by the product owner): ship only permissions that guard an existing endpoint. `view`/`manage` pairs replace `read`/`update`; the security policy is part of `tenant.settings.manage`; assignment is part of `tenant.role.manage` (delegation rule: a member may grant only permissions they hold through roles). Membership administration, audit export and revoking other people's sessions arrive with their endpoints in Step 03.

**Role templates** (spec §5.2 roles, `RoleTemplate` enum; every tenant gets them at creation):

| Template | Contents | Notes |
| --- | --- | --- |
| `owner` (Inhaber) | every permission | cannot be changed; the last role manager cannot lose `tenant.role.manage` |
| `admin` (Administration) | settings view, role view/manage, own-account permissions | |
| `employee` (Mitarbeitende) | own-account permissions | default for new members |
| `auditor` (Prüfung, read-only) | `audit.event.view`, own-account permissions | |

Further templates from spec §5.2 are added by the step that brings their permissions: `it_admin` and `hr_admin` (Step 03, Organisation and People), `manager` (Step 03, approvals in Step 05). Custom roles can be created from held permissions. Platform operator rights are not tenant permissions; they exist only on the platform side and only through break-glass.

## 7. API

| Method | Path | Permission | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/auth/csrf` | public | CSRF token for the SPA |
| GET | `/api/v1/auth/session` | public | session state: `anonymous`, `mfa_pending`, `mfa_enrolment_required`, `active`, `break_glass` (route guards) |
| GET | `/api/v1/auth/tenants/{slug}` | public | name of an active tenant for the tenant login URL; 404 otherwise |
| POST | `/api/v1/auth/break-glass` | one-time entry token | starts the read-only break-glass session |
| POST | `/api/v1/auth/login` | public, rate-limited | `{identifier, password, tenant?}`; regenerates the session ID and rotates CSRF tokens, so the SPA fetches a new token after sign-in |
| POST | `/api/v1/auth/mfa/verify` | pending-MFA session | TOTP or recovery code, 5 attempts per challenge |
| POST | `/api/v1/auth/logout` | authenticated | |
| POST | `/api/v1/auth/password/forgot` | public, rate-limited | always 202 |
| POST | `/api/v1/auth/password/reset` | token | revokes other sessions |
| POST | `/api/v1/auth/reauthenticate` | authenticated | valid for 10 minutes |
| GET | `/api/v1/me` | authenticated | user, active membership, tenant, permissions, modules |
| GET | `/api/v1/me/memberships` · POST `/api/v1/me/active-membership` | authenticated | tenant switch regenerates the session |
| POST | `/api/v1/me/password` | `identity.password.change_own` + re-auth | ends the other sessions |
| GET | `/api/v1/me/mfa` | `identity.mfa.manage_own` | MFA on/off and recovery codes left |
| GET · DELETE | `/api/v1/me/sessions`, `/api/v1/me/sessions/{id}` | `identity.session.manage_own` | |
| POST | `/api/v1/me/mfa/totp`, `/api/v1/me/mfa/totp/confirm` · DELETE `/api/v1/me/mfa/totp` | `identity.mfa.manage_own` (+ re-auth to disable) | |
| POST | `/api/v1/me/mfa/recovery-codes` | `identity.mfa.manage_own` + re-auth | regenerates 10 codes |
| GET · POST | `/api/v1/roles` · GET · PATCH `/api/v1/roles/{id}` | `tenant.role.view` / `tenant.role.manage` | |
| PUT | `/api/v1/memberships/{id}/roles` | `tenant.role.manage` | delegation + last-owner guard |
| GET · PATCH | `/api/v1/tenant/settings` | `tenant.settings.view` / `.manage` | |
| GET · PUT | `/api/v1/tenant/entitlements` | `tenant.settings.view` / `tenant.entitlement.manage` | |

Console: `app:tenant:create`, `app:tenant:assign-role`, `app:tenant:security-policy`, `app:permissions:sync`, `app:audit:verify`, `app:personal-data:map`, `app:mfa:reencrypt`, `app:platform:operator`, `app:platform:break-glass`, `app:platform:break-glass:end`; dev/test only: `app:demo:seed`, `app:e2e:account`.

## 8. Events

| Event | Emitted when | Consumers |
| --- | --- | --- |
| `TenantCreated` | `app:tenant:create` | Audit; later Organisation (setup wizard, Step 03) |
| `MembershipActivated` / `MembershipSuspended` | membership state change | Audit; sessions end on suspend |
| `RoleAssigned` / `RoleRevoked` | role assignment changes | Audit; permissions are read fresh on the next request |
| `PasswordChanged` | change or reset | Audit; other sessions end |
| `MfaEnabled` / `MfaDisabled` / `RecoveryCodesRegenerated` | MFA state change | Audit |
| `EntitlementChanged` | module on/off | Audit; navigation (Step 02) |

All events go through the transactional outbox and are relayed by `app:cron:tick`.

### Audit catalogue (Step 01)

Every entry stores: chain (tenant ID or `platform`), sequence, time, actor (user ID, or operator for break-glass), action, subject type and ID, and only the metadata keys allowed for the action (`AuditAction::allowedMetadata()`; other keys are rejected). No passwords, tokens, codes, e-mail addresses, full IP addresses or content.

| Action | Chain | Subject | Allowed metadata |
| --- | --- | --- | --- |
| `tenant.created` | tenant | tenant | `slug` |
| `login.succeeded` | tenant | user | `ipPrefix`, `userAgentFamily`, `mfaPending` |
| `login.failed` | platform (the tenant is often unknown) | — | `identifierHash`, `reason`, `ipPrefix` |
| `logout` | tenant | session | — |
| `session.revoked` | tenant | session | `count`, `scope` |
| `tenant.switched` | tenant (target) | membership | `fromTenantId` |
| `mfa.enabled`, `mfa.disabled`, `mfa.recovery_codes_regenerated` | tenant | user | — |
| `password.reset`, `password.changed` | tenant | user | — |
| `role.created` | tenant | role | `name`, `permissions` |
| `role.changed` | tenant | role | `name`, `permissionsAdded`, `permissionsRemoved` |
| `role.assigned`, `role.removed` | tenant | membership | `roleId`, `roleName` |
| `entitlement.changed` | tenant | tenant | `module`, `enabled` |
| `security_policy.changed` | tenant | tenant | `sessionIdleMinutes`, `sessionAbsoluteMinutes`, `breachedPasswordCheck`, `mfaRequiredForAdmins` |
| `break_glass.started`, `break_glass.ended` | platform **and** tenant | grant | `grantId`, `reason`, `ticket`, `minutes` / `grantId`, `endReason` |
| `platform.access` | platform | tenant | `reason`, `tenantId` |

Reviewed 2026-12-17 against the code and `AuditTrailTest` (every action is written by its use case).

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

- Session timeouts: **30 minutes idle, 12 hours absolute**. Tenant admins may change them within **15 minutes–24 hours** (idle ≤ absolute). This replaces the first proposal (2 h idle). There is no "remember me": a new sign-in is needed after the absolute timeout.
- Breach-password check (HIBP k-anonymity): **on by default**, tenants may switch it off. Only the first 5 hex characters of the SHA-1 hash leave the server. If the service is unreachable, the password is accepted and the check is logged as skipped.
- MFA required for admin roles: off by default, tenants may switch it on.

**Audit append-only protection (decision 2026-12-16, verified on All-Inkl staging):**

- The All-Inkl database user holds `ALL PRIVILEGES` on its database; privileges cannot be split or revoked per table.
- Triggers are allowed (`log_bin_trust_function_creators = 1`): a test trigger rejected `UPDATE` on a probe table, then the probe was removed.
- Therefore: `BEFORE UPDATE` and `BEFORE DELETE` triggers on `audit_event` reject changes, **and** the hash chain detects any change, **and** a PHPStan/Deptrac rule forbids update/delete code paths.
- **Residual risk:** anyone with the database credentials can drop the triggers and rewrite rows. The hash chain then detects the change at the next `app:audit:verify`, but cannot prevent it. Mitigation in Step 10: a scheduled export of the chain head hash to a location outside the database (for example the error-tracking or uptime service). Revisit on the VPS (Step 13) with a separate, insert-only database user.

Works-council relevance: **yes** (sign-in records, session metadata, audit). The information sheet states: no tracking of working time or behaviour through sessions; the IP is stored only as a prefix; audit is for security and accountability, not performance evaluation (G17).

### Threat model (reviewed 2026-12-17)

| Threat | Mitigation | Proving tests |
| --- | --- | --- |
| Cross-tenant read or write | Doctrine tenant filter, repository assertions, `TenantOwned` PHPStan rule, tenant stamp on messages; other tenants' IDs answer 404 | `CrossTenantIsolationTest`, `TenantCoverageTest`, `TenantFilterTest`, `EntityTenancyRuleTest`, `TenantWorkerTest`, `testOtherTenantsRolesAndMembershipsAreNotFound`, `testClientSuppliedTenantIdIsIgnored` |
| Privilege escalation | Permission voter on every route; delegation rule (grant only held permissions); owner role fixed; last role manager kept; break-glass read-only | `RouteAccessTest`, `testAssignmentFollowsTheDelegationRule`, `testOwnerRoleCannotBeChanged`, `testTheLastRoleManagerCannotLoseThePermission`, `BreakGlassTest` |
| IDOR on own resources | Sessions and memberships are looked up by ID **and** owner/tenant | `testSessionsOfOtherAccountsAndTenantsAreNotFound`, `CrossTenantIsolationTest` |
| CSRF | `X-CSRF-Token` required on every unsafe `/api/` request, including login and logout; `SameSite=Lax` cookie | `testStateChangingRequestsNeedACsrfToken`, `client.test.ts` |
| Brute force and credential stuffing | Rate limits per identifier (minute and hour), per IP, per reset address; 5 MFA attempts per challenge; breached-password check | `testLoginIsRateLimitedPerIdentifier`, `testLoginIsRateLimitedPerIp`, `testForgotIsRateLimitedPerAddress`, `testFiveWrongCodesEndTheSignIn`, `PasswordPolicyTest` |
| Account enumeration | Same 401 body and one hash operation for every login failure; forgot always answers 202 | `testEveryFailureLooksTheSame`, `LoginHandlerTest`, `testForgotAlwaysAnswers` |
| Session fixation and theft | New session ID on sign-in, MFA, enrolment and tenant switch; `__Host-` cookie, `Secure`, `HttpOnly`; server-side timeouts; session IDs stored hashed | `AuthenticationTest` (sign-in), `MfaTest`, `AccountChangesTest`, `testSessionCookieHasTheSecureFlags`, `testIdleTimeoutEndsTheSession`, `HashedSessionIdHandlerTest` |
| Token and secret leakage | Reset tokens, recovery codes and session IDs only as hashes; TOTP secrets encrypted; reset token in the URL fragment; PII scrubbing in logs and Sentry | `SecretsAtRestTest`, `testRecoveryCodesAreStoredOnlyAsKeyedHashes`, `PiiScrubbingProcessorTest`, `SentryEventScrubberTest` |
| Audit tampering | Triggers block UPDATE/DELETE; per-chain hash; `app:audit:verify` | `AuditAppendOnlyTest`, `AuditHashTest`, `AuditLogTest` |
| Operator misuse | Break-glass needs operator flag + TOTP, is read-only, time-limited, informs owners and is audited in both chains | `BreakGlassTest` |

Residual risks are listed in §13 and in the audit protection note above.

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
- Rate limits: login 5 per 15 minutes per hashed identifier (decided 2026-12-18) and 20 per minute per IP with progressive delay; MFA 5 attempts per challenge; password reset 3 per hour per identifier and 20 per hour per IP.
- Rate-limiter and session storage use the database (PDO) on shared hosting; Redis from Step 13.
- All screens meet WCAG 2.2 AA with keyboard-only use.

## 13. Risks & open questions

- Shared-hosting session storage in the database adds write load: measure on staging with the k6 smoke in Step 01 (S01-O0x) and keep the session write only on change (`lazy`).
- Personnel-number login depends on Organisation (Step 03): Step 01 ships a `LoginIdentifierResolver` interface with the e-mail resolver and a test double for personnel numbers.
- Break-glass with write access is **not** offered (decision 2026-12-16). If support ever needs to change tenant data, the tenant owner does it or grants a temporary role.
- Roles live in the Tenant module for now (decision 2026-12-16); moving them to Organisation is reviewed at the Step 03 kickoff.
- No database foreign keys between `tenant_membership` and `tenant` / `identity_user` yet: membership references users by ID only, so the Tenant module does not depend on Identity entities. Integrity is enforced in the use cases; tenants and accounts are not hard-deleted before the deletion tooling of Step 03, which revisits adding foreign keys.
- E-mail addresses with internationalised domains must be entered in Punycode (`xn--…`); PHP's validator rejects Unicode domains. Revisit if a pilot customer needs Unicode domains.
