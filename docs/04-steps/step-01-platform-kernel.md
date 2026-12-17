# Step 01 — Platform kernel: tenancy, identity, permissions, audit

> **Goal:** A secure multi-tenant core where a user signs in (with optional TOTP MFA), acts only inside one active tenant membership, every action is checked against a named permission, and every sensitive action lands in a tamper-evident audit log.
> **Why now:** Tenant isolation, authorisation and auditability cannot be retrofitted. Every later module builds on `TenantContext`, voters, the outbox and the audit log, so they must exist, be tested and be boring before the first feature.
> **Prerequisites:** Step 00 ✅ · Master check passed
> **Modules touched:** Shared, Identity, Tenant, Audit
> **Ideas included:** I-72 (one login field for e-mail **or** personnel number + password; the personnel-number path is completed in Step 03) · prepares I-01 (accounts without an e-mail address)
> **Module spec:** [05-modules/platform-kernel.md](../05-modules/platform-kernel.md) (written at kickoff)

---

## Scope

**In scope**

- Shared kernel building blocks: `TenantContext`, `TenantOwned` / `#[PlatformScoped]`, Doctrine tenant SQL filter, repository tenant assertions, transactional outbox, `#[PersonalData]` attribute and registry, `CrossTenantAccessTest` trait
- Tenants, tenant settings, memberships and a controlled (console) tenant creation path
- Identity: user accounts, login, logout, password reset, TOTP MFA with recovery codes, session listing and revocation, idle and absolute session timeouts
- Permission catalogue (`<module>.<resource>.<action>`), Symfony Voters, role templates, tenant roles and membership role assignments
- Feature entitlements skeleton (module on/off per tenant, 404 when off)
- Append-only, hash-chained audit log with a verification command
- Rate limits on login, MFA, password reset and the CSRF/session bootstrap
- Break-glass platform access (time-limited, reason-logged, visible to the tenant)
- Minimal, functional, **unstyled** frontend screens to exercise the flows end to end

**Out of scope (deferred)**

- Styled auth screens, design tokens and app shell → Step 02
- Invitations, user administration UI, departments/teams/locations, accounts without email (personnel number + PIN), audit viewer UI, GDPR export/deletion tooling → Step 03
- Notifications (in-app), profile page, files → Step 04
- Self-service tenant signup and billing → Step 29
- Passkeys/WebAuthn, SSO (OIDC/SAML), SCIM → Step 28
- Redis-backed rate limiter and session store → Step 13

## Deliverables

1. `src/Shared`, `src/Identity`, `src/Tenant` and `src/Audit` modules with Deptrac rules and full test suites.
2. Secure session-cookie authentication with CSRF, TOTP MFA, session management and password reset via email (Mailpit locally, SMTP on staging).
3. Permission system: catalogue, voters, role templates, tenant roles, `PermissionChecker` and a `can()` helper in the SPA.
4. Hash-chained audit log + `app:audit:verify` command.
5. `CrossTenantAccessTest` trait used by every tenant-owned resource, plus a coverage report that lists uncovered resources.
6. Break-glass procedure (command + runbook section) and two-tenant fixtures (`TenantA`, `TenantB`) plus the demo tenant "Muster Maschinenbau GmbH".

---

## Checklist

### P — Product & spec

- [x] S01-P01 Module spec [platform-kernel.md](../05-modules/platform-kernel.md) written and reviewed (personas, user stories US-001 and US-003, acceptance criteria, permissions, data, retention, AI skills = none, risks). _Done: [platform-kernel.md](../05-modules/platform-kernel.md) with the kickoff decisions of 2026-12-16._
- [ ] S01-P02 Permission catalogue for Step 01 listed in the spec with description, owning module and default role templates, for example `tenant.settings.read`, `tenant.settings.update`, `tenant.security_policy.update`, `tenant.role.read`, `tenant.role.manage`, `tenant.role.assign`, `tenant.membership.read`, `tenant.entitlement.manage`, `audit.event.read`, `audit.event.export`, `identity.session.revoke_any`.
- [ ] S01-P03 Role templates defined as permission bundles for the spec §5.2 roles that are relevant now (`tenant_owner`, `tenant_admin`, `it_admin`, `hr_admin`, `manager`, `employee`, `auditor_read_only`); the remaining templates are listed with the step that fills them.
- [ ] S01-P04 Membership lifecycle documented as a state diagram: `invited → active → suspended → deactivated` (plus `anonymised` from Step 03), with who may trigger each transition.
- [ ] S01-P05 Session policy documented: proposed defaults (idle timeout 2 h, absolute timeout 12 h, "remember me" off) and the allowed range a tenant may configure — marked `TODO(decision)`.
- [ ] S01-P06 Audit event catalogue for Step 01 (event type, actor, subject, metadata fields, **no** secrets or content) reviewed.
- [ ] S01-P07 Break-glass policy written: who may request, maximum duration (proposed 60 min), read-only by default, mandatory reason + ticket reference, how the tenant is informed.

### B — Backend

- [x] S01-B01 `Shared/Domain`: `TenantId`, `UserId`, `MembershipId` value objects (UUIDv7, `BINARY(16)`), `TenantOwned` interface and `#[PlatformScoped]` attribute. _Done: `EntityId` base with `TenantId`, `UserId`, `MembershipId` (type-safe equality, 404 on malformed input); `TenantOwned`; `#[PlatformScoped(reason)]`. UUIDs are stored as `BINARY(16)` on MariaDB 10.11._
- [ ] S01-B02 `TenantContext` service: immutable per request, set only from the authenticated active membership, throws `TenantContextMissing` when read before resolution; `runAsPlatform(reason, callable)` is the only way to bypass the filter and writes an audit event. _Status: `TenantContext` (immutable per request/message, `runAsTenant`, `runAsPlatform` with a reason of ≥ 10 characters, reset between messages) is done and unit-tested. Platform access is written to the security log; the audit event follows with the Audit module (S01-B29)._
- [x] S01-B03 Doctrine SQL filter `TenantFilter` appends `tenant_id = :tenant` to every `TenantOwned` entity and is enabled for every request, console command and message handler by default. _Done: `TenantFilter` enabled for all requests, commands and handlers; fails closed without a tenant; tenant is part of the query-cache key. Integration-tested on MariaDB for find, findBy, DQL, QueryBuilder, joins and cache separation._
- [x] S01-B04 Base repository helper asserts `loaded->tenantId() === context` and throws a `NotFound` (mapped to 404 Problem Details) on mismatch. _Done: `TenantOwnership::require()` returns the entity or throws `ResourceNotFound` (404 Problem Details, same as a missing ID)._
- [x] S01-B05 Messenger `TenantStamp` + middleware: messages for tenant-owned work carry the tenant ID, the handler context is set from the stamp, and messages without a stamp for `TenantOwned` work are rejected to the failed transport with a logged reason. _Done: `TenantStamp` + `TenantMiddleware`: stamps on dispatch, runs handlers in the stamped tenant, rejects received messages with a missing or invalid stamp to the failed transport (unit-tested)._
- [x] S01-B06 Console commands that touch tenant data require an explicit `--tenant=<id>` option (or `runAsPlatform` with a reason); a shared base command enforces this. _Done: `TenantCommandScope::run('--tenant' value, …)` resolves the tenant by ID or slug and runs the command inside that tenant; a missing or unknown tenant stops the command. First user: `app:tenant:members --tenant=`._
- [x] S01-B07 Transactional outbox: `outbox_message` table written in the same transaction as the aggregate; `app:cron:tick` relays messages to Messenger; relay is idempotent (unique message ID) and survives a crash mid-batch. _Done: `OutboxRecorder` writes events of every flushed aggregate in the same flush; `OutboxRelay` (called by `app:cron:tick`) relays one row per transaction with `FOR UPDATE SKIP LOCKED` to `event.bus`, adding `TenantStamp` and `OutboxMessageIdStamp`. Exactly-once hand-over is proven: the Doctrine transport joins the open transaction (rollback test). Failed rows keep `last_error`, are not retried within the same run and stop after 10 attempts. Payloads are explicit JSON, never PHP `serialize()`._
- [x] S01-B08 `#[PersonalData(category: …, retention: …)]` attribute and a `PersonalDataRegistry` that builds a machine-readable map (`app:personal-data:map --format=json`) of every tagged field. _Done: `#[PersonalData(category, retention)]`, `PersonalDataRegistry` built from Doctrine metadata, `app:personal-data:map [--format=json]`._
- [x] S01-B09 `Tenant` aggregate (platform-scoped): name, slug (unique, lowercase, immutable after creation), country (default `DE`), default locale `de-DE`, timezone (default `Europe/Berlin`), status (`active`, `suspended`), created via `app:tenant:create` only. _Done: `Tenant` (platform-scoped) with immutable `TenantSlug` (3–40 chars, reserved words blocked), DE / de-DE / Europe/Berlin defaults, active/suspended; created only by `app:tenant:create` through `CreateTenantHandler` (one transaction, owner account reused if the e-mail exists)._
- [x] S01-B10 `TenantSetting` storage for opaque settings (security policy: MFA required for admins yes/no, session timeouts, optional breach-password check) with typed accessors and validation. _Done: `TenantSetting` (tenant-owned, unique `(tenant_id, name)`, JSON value) with the typed accessor `TenantSecurityPolicy` (session timeouts 15–1440 min, breached-password check on by default, MFA for admins off by default). An invalid stored value falls back to the defaults and is logged. Until the settings API exists (needs S01-B24), `app:tenant:security-policy --tenant=<slug>` shows and changes the policy._
- [ ] S01-B11 `User` account (platform-scoped): optional unique email (nullable to prepare I-01), display name, password hash (Symfony `auto`, argon2id where available), locale, status, `#[PersonalData]` tags on every personal field. Login identifiers: the e-mail address (globally unique) or the personnel number (unique per tenant, owned by Organisation from Step 03); both use the same password. _Status: `User` (platform-scoped, optional e-mail normalised to lowercase, display name, password hash, locale, status, `#[PersonalData]` on every personal field) is done. Login identifier resolution and password policy follow with the login flow (S01-B13, S01-B18); the personnel number arrives with Organisation (Step 03)._
- [x] S01-B12 `Membership` (tenant-owned): user, tenant, status, joined at; unique `(tenant_id, user_id)`; a user may hold memberships in several tenants but has exactly one **active** membership per session. _Done: `Membership` (tenant-owned) with the transition table invited → active ⇄ suspended → removed (unit-tested), unique `(tenant_id, user_id)`, index `(tenant_id, status)`. The single active membership per session is enforced by the session work (S01-B15)._
- [x] S01-B13 `POST /api/v1/auth/login` with `{identifier, password, tenant?}`: an identifier containing `@` is treated as an e-mail address; any other identifier is a personnel number and needs a tenant, resolved from the tenant login URL `/{tenantSlug}/login` or the tenant remembered on the device (never from a free-text field). Generic error for unknown account, wrong password, inactive membership and suspended tenant (same response body and comparable timing); session ID regenerated on success. _Done: `LoginAuthenticator` + `LoginHandler`. Identifiers with `@` go to the e-mail resolver; other identifiers go to `LoginIdentifierResolver` implementations that need the tenant slug (the personnel-number resolver comes with Organisation in Step 03, a test double proves the contract). Unknown account, wrong password, account without password, disabled account, inactive membership and suspended tenant all return the same 401 `invalid-credentials` body (API test). Symfony migrates the session ID and rotates CSRF tokens on success. Without a tenant slug the earliest joined active membership is used; this one lookup uses `runAsPlatform` (ADR-0005). The device-remembered tenant is a frontend task (S01-F03)._
- [x] S01-B14 `POST /api/v1/auth/logout` invalidates the server session and the `user_session` record; `GET /api/v1/auth/csrf` returns a CSRF token; every state-changing request without a valid token returns 403 Problem Details. _Done: `CsrfProtectionSubscriber` checks the `X-CSRF-Token` header on every unsafe `/api/` request (also login and logout) and returns 403 with the slug `csrf-token-invalid`. Logout ends the `identity_user_session` record and invalidates the PHP session; an old session cookie returns 401 afterwards (API test)._
- [x] S01-B15 DB-backed sessions (PDO session handler) + `user_session` metadata (created at, last seen, user agent family, coarse IP prefix, MFA passed yes/no); idle and absolute timeouts enforced server-side from the tenant policy. _Done: `PdoSessionHandler` on its own connection (table `http_session`, no row lock) and `identity_user_session` (tenant-owned; UA family, IP prefix /24 or /48, MFA flag). `SessionValidator` runs on every authenticated request: idle and absolute timeouts, account and membership status; activity is written at most once per minute. The timeouts come from `SessionPolicyProvider`, which returns the defaults (30 min / 12 h) until S01-B10 stores tenant settings. Verified on DDEV with a real login over HTTPS._
- [x] S01-B16 `GET /api/v1/me/sessions` lists own sessions (current one marked); `DELETE /api/v1/me/sessions/{id}` and "sign out all other sessions" revoke immediately (next request returns 401). _Done: `GET /api/v1/me/sessions` (valid sessions of the current tenant, current one first and marked), `DELETE /api/v1/me/sessions/{id}` and `DELETE /api/v1/me/sessions` (all others). Revoked sessions get 401 on the next request; sessions of other accounts or tenants return 404 (API tests). The permission check moves to the voter with S01-B26._
- [x] S01-B17 Password reset: `POST /api/v1/auth/password/forgot` always returns 202; token is random (≥ 256 bit), stored hashed, single-use, expires after 30 minutes; `POST /api/v1/auth/password/reset` revokes all other sessions and writes an audit event. _Done: forgot always answers 202 and queues the e-mail (de/en, Twig, async transport), so timing does not show whether the account exists. The token has 256 bits, only its SHA-256 hash is stored, it is single-use, valid 30 minutes, and a new link cancels older ones. Reset checks the password policy, ends every session of the account in every tenant and records `PasswordChanged` in the outbox; the audit log consumes it with S01-B32. Verified on DDEV with Mailpit._
- [x] S01-B18 Password policy: minimum 12 characters, maximum 128, no composition rules, optional HIBP k-anonymity check per tenant setting with a graceful fallback when the API is unreachable. _Done: `PasswordPolicy` (12–128 characters counted as Unicode characters, no composition rules) and `HibpBreachedPasswordChecker` (k-anonymity range API with padding, 3 s timeout; an outage accepts the password and logs a warning). The check runs unless every tenant of the account switched it off. Verified against the live HIBP API on DDEV._
- [x] S01-B19 TOTP MFA enrolment: `POST /api/v1/me/mfa/totp` returns a provisioning URI + QR (secret encrypted at rest with sodium, key from the environment secret source defined in ADR-0002); `POST /api/v1/me/mfa/totp/confirm` activates only after a valid code. _Done: `POST /api/v1/me/mfa/totp` returns a manual key, the `otpauth://` URI and a server-rendered SVG QR code (`bacon/bacon-qr-code`, so the secret never goes to a QR service); confirm activates after a first valid code and returns 10 recovery codes once. The 160-bit secret is encrypted with XChaCha20-Poly1305, key derived from `MFA_ENCRYPTION_KEY` (environment secret per ADR-0002), account ID as associated data. TOTP follows RFC 6238 (test vectors in `TotpTest`). Verified on DDEV._
- [x] S01-B20 MFA challenge on login: `POST /api/v1/auth/mfa/verify` accepts TOTP (±1 time step, replay of the same code rejected) or a recovery code; 10 single-use recovery codes, stored hashed, regenerable with re-authentication. _Done: a login of an account with confirmed TOTP returns `mfa_required` and a token with `ROLE_MFA_PENDING` only, which access control allows on `/api/v1/auth/mfa/verify` alone. Verify accepts the current step ±1 and rejects a reused step, or an unused recovery code (`abcde-fghij`, case and hyphen ignored). Success issues a `ROLE_MEMBER` token and a new session ID. Recovery codes are stored as keyed BLAKE2b hashes, so a database dump alone cannot test guesses; regenerating needs re-authentication._
- [x] S01-B21 Tenant policy "MFA required for admin roles": a member with an admin permission and no MFA gets a restricted session that can only enrol MFA or log out. _Done: with `mfaRequiredForAdmins` on, a member who holds any administrative permission (flag on the permission definition) and has no confirmed TOTP gets `mfa_enrolment_required` at login and a token with `ROLE_MFA_ENROLMENT` only: access control allows the own MFA endpoints, and the permission checker grants only `identity.mfa.manage_own`. Confirming TOTP turns the session into a full one with a new session ID. The policy applies at the next login; existing sessions keep running until their timeouts (API test)._
- [ ] S01-B22 Re-authentication (`POST /api/v1/auth/reauthenticate`, valid for 10 minutes) is required for disabling MFA, regenerating recovery codes, changing the password and changing security policy. _Status: `POST /api/v1/auth/reauthenticate` (password, 5 attempts per 5 minutes per session) marks the session for 10 minutes; disabling MFA and regenerating recovery codes require it (403 `reauthentication-required`, API tests). Password change and the security-policy API will use the same guard when they exist._
- [ ] S01-B23 `GET /api/v1/me` returns user, active membership, tenant summary, effective permission list and enabled modules; `GET /api/v1/me/memberships` and `POST /api/v1/me/active-membership` switch the active tenant (new session ID, context rebuilt). _Status: `GET /api/v1/me` returns user, membership, tenant, granted permissions and enabled modules. Membership list and tenant switch follow._
- [x] S01-B24 Permission registry in code (each module registers its permissions), synced to a `permission` table by `app:permissions:sync`; unknown permission names in voters fail a unit test. _Done: modules register permissions through `PermissionProvider` (Tenant, Identity, Audit); `PermissionRegistry` checks the `<module>.<resource>.<action>` pattern and duplicates. `app:permissions:sync` (also a deploy step) writes the `permission` table, removes unregistered permissions from every role and gives every tenant its template roles. `RegisteredPermissionsTest` fails when a route uses an unregistered permission._
- [x] S01-B25 `Role` (tenant-owned, created from a template or custom), `RolePermission`, `MembershipRole` (with an optional scope reference that Organisation resolves from Step 03); API `GET/POST /api/v1/roles`, `GET/PATCH /api/v1/roles/{id}`, `PUT /api/v1/memberships/{id}/roles`; roles never appear in business code, only permissions. _Done: `Role` (tenant-owned, template key or custom), `RolePermission`, `MembershipRole`; template roles Inhaber/in, Administrator/in, Mitarbeiter/in, Prüfer/in from the registry defaults (new defaults are added on sync, nothing is removed). API `GET /api/v1/permissions`, `GET/POST /api/v1/roles`, `GET/PATCH /api/v1/roles/{id}`, `PUT /api/v1/memberships/{id}/roles`. Business code checks permissions only. The optional scope column arrives with Organisation (Step 03). Operator tool: `app:tenant:assign-role`._
- [x] S01-B26 `PermissionChecker` + base Voter: deny by default, permission result cached per request only, never across requests; a tenant admin can assign only permissions they hold themselves (delegation rule). _Done: `CurrentPermissions` (per-request cache, reset between requests) and `PermissionVoter`; unregistered names abstain, so access is denied by default. Delegation: a member can grant, take away, assign or unassign only permissions they hold (403 `permission-delegation-denied`). The owner role cannot be changed (409 `owner-role-locked`)._
- [x] S01-B27 Guard against lock-out: the last member holding `tenant.role.manage` cannot lose it or be deactivated (409 Problem Details with a translation key). _Done: every role change flushes and checks that at least one active member still holds `tenant.role.manage`, otherwise 409 `last-role-manager` and a rollback (API tests). Membership deactivation gets the same guard when its use case arrives (Step 03)._
- [x] S01-B28 Feature entitlements skeleton: `ModuleEntitlement` (tenant, module key, enabled), `FeatureEntitlements` facade, `#[RequiresModule('<key>')]` on controllers → 404 when disabled; kernel modules cannot be disabled. _Done: modules register through `ModuleProvider` (kernel: identity, tenant, audit, always on). `ModuleEntitlement` per tenant (missing row = off), `Entitlements` facade with a per-request cache, `#[RequiresModule]` answers 404 before the permission check, permissions of a switched-off module grant nothing, and `EntitlementChanged` goes to the outbox. API `GET/PUT /api/v1/tenant/entitlements`; switching off a kernel module is 422 `kernel-module`. Proven with a test-only `probe` module until the first real module (Step 04). Delegation counts permissions held through roles even for switched-off modules, so nobody can prepare access before a module is switched on._
- [x] S01-B29 `AuditEvent` (append-only): tenant ID (nullable for platform events), sequence per chain, occurred at (UTC), actor (user/membership/system/platform operator), action, subject type + ID, metadata (allowlisted keys), `prev_hash`, `hash = SHA-256(prev_hash ‖ canonical JSON)`. `BEFORE UPDATE`/`BEFORE DELETE` triggers reject changes (verified possible on All-Inkl, 2026-12-16). _Done: module `src/Audit`; table `audit_event` (chain = tenant ID or `platform`, sequence per chain, UTC time, actor type/user/membership, action, subject, allowlisted metadata, `prev_hash`, `hash` = SHA-256 over the previous hash and the canonical JSON of all fields including ID and tenant). Triggers `audit_event_no_update` and `audit_event_no_delete` reject changes; delete is possible only inside the retention purge, which sets `@workplace_audit_purge`._
- [x] S01-B30 `AuditLogger` writes inside the use-case transaction; concurrent writers in the same chain are serialised (row lock on the chain head) and a test proves no forks under parallel writes. _Done: `DbalAuditLog` writes inside the caller's transaction (own transaction otherwise) and locks the chain head with `INSERT … ON DUPLICATE KEY UPDATE` + `FOR UPDATE`. `AuditLogTest` runs four writer processes in parallel (60 entries): no gaps, no fork, verify passes. The test first found a deadlock with `INSERT IGNORE`, now fixed._
- [x] S01-B31 `app:audit:verify [--tenant=]` recomputes the chain and reports the first broken sequence; no repository method can update or delete audit rows (checked by a PHPStan/Deptrac rule). _Done: `app:audit:verify [--tenant=<slug|id|platform>]` recomputes every chain from its anchor and reports the first broken sequence (changed content, missing entry, head mismatch). `AuditChainRepository` has no update or delete of single entries; `AuditAppendOnlyTest` fails when code outside the retention purge updates or deletes audit rows._
- [ ] S01-B32 Audit events written for: login succeeded/failed (failed without the submitted identifier in clear), logout, MFA enabled/disabled, recovery codes regenerated, password changed/reset, session revoked, role created/changed, role assigned/removed, entitlement changed, security policy changed, active tenant switched, break-glass started/ended. _Status: written for login succeeded/failed (failed: platform chain, keyed identifier hash, reason, IP prefix), logout, sessions revoked, MFA enabled/disabled, recovery codes regenerated, password reset, role created/changed/assigned/removed, entitlement changed, security policy changed, tenant created. Tenant switch and break-glass follow with their features._
- [ ] S01-B33 Rate limits (Symfony RateLimiter, PDO/filesystem storage): login per IP and per hashed identifier with progressive delay, MFA verify max 5 attempts per challenge, password reset 3/hour per identifier and 20/hour per IP; 429 responses carry `Retry-After`. _Status: Login limits (20/min per IP, 5/min per hashed identifier), password-reset limits (3/h per hashed address, 20/h per IP) and the MFA limit (5 wrong codes end the pending session) done, with API tests. The progressive delay is open._
- [ ] S01-B34 Break-glass: `app:platform:break-glass --tenant= --reason= --ticket= --minutes=` requires the platform operator account (product owner only) with MFA, creates a `BreakGlassGrant`, audits it in the platform **and** tenant chain, emails the tenant owners, is **read-only** (no write option, decision 2026-12-16) and auto-expires after at most 60 minutes.
- [ ] S01-B35 Domain events via the outbox: `TenantCreated`, `MembershipActivated`, `MembershipSuspended`, `RoleAssigned`, `RoleRevoked`, `PasswordChanged`, `MfaEnabled`, `MfaDisabled`, `EntitlementChanged`. _Status: `TenantCreated`, `MembershipActivated`, `MembershipSuspended` go through the outbox. `RoleAssigned`, `RoleRevoked`, `PasswordChanged`, `MfaEnabled`, `MfaDisabled`, `EntitlementChanged` follow with their features._
- [x] S01-B36 Scheduled cleanup jobs (each < 45 s, chunked): expired sessions, expired reset tokens, consumed outbox messages older than 7 days. _Done: daily tasks purge relayed outbox rows after 7 days (`PurgeRelayedOutboxTask`), session records 30 days after the end (`PurgeUserSessionsTask`) and expired reset tokens (`PurgePasswordResetTokensTask`)._
- [ ] S01-B37 All endpoints documented with OpenAPI attributes; every error is RFC 9457 with a stable `type` and translation key; `openapi.json` committed.

### F — Frontend & design

- [ ] S01-F01 Fetch wrapper: sends the CSRF header, refreshes the CSRF token once on a 403 CSRF error, maps 401 to the login route with a `returnTo` (path only, no personal data) and parses Problem Details into typed errors.
- [ ] S01-F02 `useSession()` (TanStack Query on `/api/v1/me`) and `can('module.resource.action')` helper for **display only**; route guards for authenticated and permission-limited routes.
- [ ] S01-F03 Unstyled but accessible screens: login with one field "E-Mail-Adresse oder Personalnummer" + password (tenant name shown when the tenant login URL is used), MFA challenge (TOTP + "use recovery code"), forgot password, reset password, MFA enrolment with QR + manual key, recovery code display with "copy" and "download as .txt".
- [ ] S01-F04 "Security" page: own sessions list (current session marked), revoke one, sign out all others, change password, enable/disable MFA (with re-authentication dialog).
- [ ] S01-F05 Tenant switcher (only rendered when the user has more than one active membership); switching clears the TanStack Query cache completely.
- [ ] S01-F06 Session-expired handling: a 401 during use shows a non-destructive "Sitzung abgelaufen" message, keeps unsaved form input in memory and returns to the same route after re-login.
- [ ] S01-F07 All strings use translation keys (`identity.login.*`, `identity.mfa.*`, `identity.sessions.*`); de and en complete; generic login error text never hints at account existence.

### A — AI

- [ ] S01-A01 N/A — no AI features in this step. Confirm that no AI SDK is installed and that the `#[PersonalData]` registry and audit metadata allowlist are ready to exclude personal data from future AI indexing (Step 07).

### S — Security & privacy

- [ ] S01-S01 Cross-tenant tests for every new resource (`Membership`, `Role`, `MembershipRole`, `ModuleEntitlement`, `TenantSetting`, `AuditEvent`, `user_session`) using the `CrossTenantAccessTest` trait: other tenant's ID → 404, lists never contain other tenants' rows.
- [ ] S01-S02 Permission tests: every Step 01 endpoint returns 403 without its permission and 401 without a session (generated from the route list so a new route without a test fails CI). _Status: `RegisteredPermissionsTest` walks the route list and fails when an API route (outside auth and the own profile) has no registered `#[IsGranted]` permission. 403/401 API tests exist for roles, sessions and MFA; the generated per-route 403/401 test is open._
- [x] S01-S03 A custom PHPStan rule fails when a Doctrine entity is neither `TenantOwned` nor `#[PlatformScoped]`. _Done: `Workplace\\PHPStan\\Rules\\EntityTenancyRule` (identifier `workplace.entityTenancy`), rule-tested and proven on a probe entity in `src`._
- [x] S01-S04 A client-supplied `tenantId` (body, query or header) is ignored for scoping; a test sends TenantB's ID while logged into TenantA and gets TenantA data only (or 404). _Done: `RolesTest::testClientSuppliedTenantIdIsIgnored` sends the other tenant's ID as query parameter and `X-Tenant-Id` header and still gets only the own tenant's data. The tenant comes from the session only (`EnterTenantContextListener`)._
- [ ] S01-S05 Session cookie flags verified: `HttpOnly`, `Secure`, `SameSite=Lax`, `__Host-` prefix, no tokens in `localStorage` or URLs. _Status: `__Host-wp_session`, `Secure`, `HttpOnly`, `SameSite=Lax`, path `/`, no domain: verified by API test and on DDEV. The check for tokens in `localStorage` or URLs follows with the frontend (S01-F01)._
- [x] S01-S06 Login timing test: unknown account vs. wrong password differ by less than a defined tolerance (dummy hash verification for unknown accounts). _Done: every failed attempt does exactly one password-hash operation (a hash for unknown, password-less and disabled accounts, a verify otherwise). `LoginHandlerTest` checks the operations deterministically instead of measuring time, so the test is not flaky._
- [ ] S01-S07 Reset, recovery and session tokens are stored only as hashes; a DB dump of the test run contains no usable token (test greps fixtures and tables). _Status: reset tokens are stored as SHA-256 hashes, PHP sessions under the SHA-256 hash of their ID (`HashedSessionIdHandler`) and recovery codes as keyed hashes; API tests check the reset-token and recovery-code tables. The single dump test over all tables is open._
- [ ] S01-S08 `#[PersonalData]` tags exist on every personal field of `User`, `Membership`, `user_session` and `AuditEvent` actor fields, each with category and retention rule; snapshot test of the registry output. _Status: `User`, `UserSession` metadata, reset tokens, MFA secrets, recovery codes and the `AuditEvent` actor fields and metadata are tagged. `Membership` and the registry snapshot test follow._
- [x] S01-S09 Retention rules implemented: sessions deleted 30 days after end, reset tokens after expiry, audit retention configurable with a default marked `TODO(decision)` (to be reviewed). _Done: session records deleted 30 days after the end, reset tokens after expiry, audit entries after 2 years (`PurgeAuditEventsTask`; the chain keeps an anchor so the rest stays verifiable, integration test)._
- [ ] S01-S10 Audit events for all actions in S01-B32 asserted in API tests; audit metadata never contains passwords, TOTP secrets, codes, tokens or full IP addresses. _Status: `AuditTrailTest` asserts the entries of every implemented action and that no entry holds the password, e-mail address or full IP; the action catalogue allows only listed metadata keys (unit test rejects secret-looking keys). Tenant switch and break-glass entries follow._
- [x] S01-S11 Tamper test: modifying one audit row directly in the DB makes `app:audit:verify` fail and name the broken sequence. _Done: `AuditLogTest::testVerifyNamesTheChangedEntry` changes row 3 directly (with the update trigger dropped for the test) and the command reports `BROKEN at sequence 3`; a removed row is reported as missing entry._
- [ ] S01-S12 Break-glass tests: access without a grant → 404; expired grant → 404; write attempt with a read-only grant → 403; the tenant chain shows start and end events.
- [ ] S01-S13 Logs from the whole test suite contain no passwords, tokens, TOTP codes or email addresses (log-scrubber assertion on the captured Monolog handler).
- [ ] S01-S14 Threat-model review for the kernel (cross-tenant, privilege escalation, IDOR, CSRF, brute force, session fixation) recorded in the module spec with the mitigating test for each threat.

### T — Tests

- [ ] S01-T01 `CrossTenantAccessTest` trait + two-tenant fixture (`TenantA`, `TenantB`, each with owner, admin, employee, auditor) loaded in every integration and API test.
- [ ] S01-T02 Cross-tenant coverage report (`bin/console app:tests:tenant-coverage`) lists every `TenantOwned` entity and fails CI when one has no cross-tenant test.
- [ ] S01-T03 Unit tests for value objects, membership state machine, delegation rule, last-admin guard, TOTP verification window and replay rejection, audit hash computation.
- [x] S01-T04 Integration tests on real MySQL: tenant filter on find/findBy/DQL/QueryBuilder/associations, outbox relay crash recovery, audit chain under concurrent writes. _Done: tenant filter, outbox (write, rollback, exactly-once relay, broken rows, purge, cron) and the audit chain under four parallel writer processes, all on MariaDB._
- [ ] S01-T05 Message handler tests: missing `TenantStamp` → rejected; stamp sets context; context is reset between messages in the same worker run. _Status: Missing stamp → rejected, stamp sets the context, context reset after the message: unit-tested in `TenantMiddlewareTest`. A worker-level test with two messages follows with the outbox._
- [ ] S01-T06 Rate-limit tests for login, MFA verify and password reset (429 + `Retry-After`).
- [ ] S01-T07 Infection on `src/Shared/Domain`, `src/Identity/Domain`, `src/Tenant/Domain`, `src/Audit/Domain` with covered-code MSI ≥ 80 % (now enforced). _Status: Infection on `src/*/Domain` and `src/Shared/Application/Tenancy`: covered-code MSI 93 % (2026-12-16). The threshold is enforced in `infection.json5` at the gate._
- [ ] S01-T08 Playwright E2E `@step-01`: login → logout; login with MFA; forgot password via Mailpit → reset → old sessions revoked; revoke another session; switch tenant; wrong-tenant deep link → 404 screen.
- [ ] S01-T09 OpenAPI contract validation runs in all API tests for Step 01 endpoints.

### O — Ops & DevOps

- [ ] S01-O01 TOTP encryption key, app secret and mailer DSN are supplied through the environment secret source defined in ADR-0002; document and test TOTP key rotation with the re-encryption command.
- [ ] S01-O02 `app:cron:tick` runs the outbox relay and the cleanup jobs; queue lag and outbox backlog visible in `/health/ready`.
- [ ] S01-O03 Seed command creates the demo tenant "Muster Maschinenbau GmbH" with synthetic users per role template; idempotent; never runs in production.
- [ ] S01-O04 Password reset and break-glass emails delivered on staging via SMTP (Mailpit locally); SMTP hourly limit from ADR-0002 respected.
- [ ] S01-O05 (moved from S00-O05) All-Inkl SMTP hourly sending limit measured or confirmed by KAS support and recorded in ADR-0002; mail rate limiting and digests are configured below it.
- [ ] S01-O06 (from the Step 00 gate incident) Deploy output never shows database connection details: `database:migrate` errors are reported as a generic "database connection failed" message plus the request-free exit code; a regression test feeds a Doctrine connection error through the deploy task wrapper and asserts that user, host and database names are absent.
- [ ] S01-O05 Migrations for all kernel tables reviewed, run from empty and from the `step-00-done` schema; composite indexes start with `tenant_id`, unique constraints include `tenant_id`.

### D — Docs

- [ ] S01-D01 Module spec [platform-kernel.md](../05-modules/platform-kernel.md), [module map](../02-architecture/module-map.md) (where roles/permissions live until Step 03), [glossary](../00-product/glossary.md) (break-glass, outbox, role template, active membership), `openapi.json` and `CHANGELOG.md` updated.
- [ ] S01-D02 ADR for the session strategy (DB sessions + `user_session` metadata) and ADR for the audit hash chain written and accepted; [ADR-0005](../02-architecture/adr/0005-tenant-isolation.md) updated with implementation notes.
- [ ] S01-D03 Runbook sections: create a tenant, break-glass procedure, verify the audit chain, rotate the TOTP key, unlock a locked-out tenant owner.
- [ ] S01-D04 "How to add a tenant-owned resource" developer guide (entity, filter, repository assertion, cross-tenant test, `#[PersonalData]`, permission, audit) linked from the backend rules.
- [ ] S01-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-01`.

- [ ] S01-R01 Login, MFA challenge, logout and password reset work end to end; login errors never reveal whether an account exists. Login works with an e-mail address and (from Step 03) with a personnel number.
- [ ] S01-R02 For every `TenantOwned` resource, another tenant's ID returns 404 and lists never contain other tenants' rows (cross-tenant suite + coverage report green).
- [ ] S01-R03 Every endpoint returns 401 without a session and 403 without its permission (generated route test).
- [ ] S01-R04 State-changing requests without a valid CSRF token are rejected.
- [ ] S01-R05 Revoking a session or resetting a password invalidates the affected sessions on their next request.
- [ ] S01-R06 `app:audit:verify` passes on the seeded database and fails after a deliberate tamper in a scratch database.
- [ ] S01-R07 Rate limits on login, MFA verify and password reset return 429.
- [ ] S01-R08 A disabled module's API returns 404 for that tenant.
- [ ] S01-R09 Messages without a tenant stamp for tenant-owned work never execute.
- [ ] S01-R10 Break-glass access is impossible without an active grant and always appears in the tenant's audit chain.

## Demo script

1. `bin/console app:tenant:create "Muster Maschinenbau GmbH" --owner=owner@example.test` → owner receives the set-password email in Mailpit.
2. Sign in as the owner → enrol TOTP → sign out → sign in again with MFA → show the recovery codes screen.
3. Turn on "MFA required for admins" → sign in as an admin without MFA → only MFA enrolment is possible.
4. Sign in as a TenantA employee → request a TenantB role ID via `GET /api/v1/roles/{id}` → 404; call an admin endpoint → 403.
5. Open "Security" → revoke the other browser's session → the other browser is logged out on its next click.
6. Show the audit chain for the demo → run `app:audit:verify` (green) → tamper a row in a scratch DB → verify fails with the sequence number.
7. Run a break-glass grant for 15 minutes → show the tenant-owner email and both audit entries → grant expires → access is 404 again.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Cross-tenant coverage report lists zero uncovered tenant-owned resources.
- Mutation score on the kernel `Domain/` folders is ≥ 80 %.
- No open S1/S2 bugs; the threat-model review is recorded in the module spec.

## Open questions

Resolved at the kickoff on 2026-12-16 (see the [module spec](../05-modules/platform-kernel.md#9-personal-data-security--retention)):

- Session timeouts: 30 minutes idle, 12 hours absolute; tenants may set 15 minutes–24 hours.
- Audit retention: 2 years (legal review in Step 10).
- Breach-password check (HIBP k-anonymity): on by default, tenants may switch it off.
- Roles, permissions and memberships stay in the Tenant module; a move to Organisation is reviewed at the Step 03 kickoff.
- Audit protection: `BEFORE UPDATE`/`DELETE` triggers (verified on All-Inkl) + hash chain + code rule; the residual risk (DB user can drop triggers) is documented, with a chain-head export planned for Step 10.
- Break-glass: product owner only, read-only, at most 60 minutes, tenant owners notified.
