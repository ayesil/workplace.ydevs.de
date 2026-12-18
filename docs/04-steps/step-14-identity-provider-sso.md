# Step 14 — Workplace SSO: identity provider & app launcher

> **Goal:** Employees sign in to the company's other web apps (for example WordPress) with their Workplace account through OpenID Connect (and SAML 2.0 where needed), see their apps in an App Launcher, and lose access everywhere when they leave.
> **Why now:** The VPS (Step 13) provides key storage, workers for back-channel logout and proper rate limiting. Identity, roles, groups, MFA and deactivation (Steps 01–03) are stable, so other apps can rely on them.
> **Prerequisites:** Steps 00–13 ✅ · Master check passed
> **Modules touched:** IdentityProvider (new, `src/IdentityProvider`), Identity (sessions, MFA, step-up), Organisation (groups, departments, roles, deactivation events), Dashboard (App Launcher widget), Notification, Audit, Tenant (entitlement `sso_provider`)
> **Ideas included:** I-70 (Workplace SSO for company apps) · I-71 (App Launcher)
> **Module spec:** [05-modules/identity-provider.md](../05-modules/identity-provider.md) (written at kickoff) · Decision: [ADR-0006](../02-architecture/adr/0006-workplace-identity-provider.md)

---

## Scope

**In scope**

- OpenID Connect provider per tenant: discovery, JWKS, Authorization Code + PKCE, ID token, UserInfo, refresh tokens with rotation, RP-initiated and back-channel logout
- Connected apps (OIDC clients) managed by tenant admins: redirect URI allowlist, secrets, scopes, claims, access rules by group/department/role
- SAML 2.0 IdP for apps without OIDC support (signed assertions, metadata)
- Consent screen for apps that are not pre-approved; "Mit Workplace anmelden" login flow including MFA and step-up
- App Launcher widget and page with the apps a user may open
- Integration guide for WordPress (OIDC plugin) and a generic guide for other apps
- Lifecycle: deactivation revokes all tokens and logs the user out of connected apps

**Out of scope (deferred)**

- Workplace as a relying party of Entra ID/Google, SCIM provisioning to Workplace → Step 28
- SCIM provisioning *from* Workplace to other apps → backlog (decide after pilots)
- Custom domains for the issuer → Step 29
- Browser extension or password-based "SSO" for apps without OIDC/SAML → handled by the password vault (Step 15)

## Deliverables

1. `src/IdentityProvider` with the OIDC and SAML endpoints, client registry, signing key management and token store.
2. Admin UI "Verbundene Apps" (connected apps) with a setup wizard and test login.
3. App Launcher widget and page (`/apps`).
4. WordPress integration guide (de + en) tested against a WordPress instance in DDEV.
5. OIDC conformance results (Basic OP) and the security test report in the gate report.

---

## Checklist

### P — Product & spec

- [ ] S14-P01 Module spec [identity-provider.md](../05-modules/identity-provider.md) written and reviewed (personas tenant admin, employee, external app owner; user stories, acceptance criteria, permissions, data, retention, risks).
- [ ] S14-P02 Library decision recorded in ADR-0006 after a review of maintenance status, security history and OIDC feature coverage; no hand-written protocol crypto.
- [ ] S14-P03 Claims catalogue defined: default claims (`sub` pairwise per client, `name`, `preferred_username`, `email` if present, `locale`), optional claims (`groups`, `roles`, `department`, `personnel_number`) that the admin enables per client.
- [ ] S14-P04 Works council information sheet extended: which data leaves Workplace to which connected app, who configures it, how it is logged (I-15).
- [ ] S14-P05 Privacy notice text for "data shared with connected apps" (to be reviewed); the tenant remains controller for its apps.
- [ ] S14-P06 Glossary entries: identity provider (IdP), connected app (OIDC client), App Launcher, issuer, consent, back-channel logout.

### B — Backend

- [ ] S14-B01 Entities `OidcClient` (tenant, name, logo, type `confidential|public`, hashed secret, redirect URIs, post-logout URIs, allowed scopes, enabled claims, access rule, pre-approved flag, status), `SigningKey` (tenant, kid, algorithm, public JWK, encrypted private key, state `active|next|retired`), `AuthorizationCode`, `RefreshTokenFamily`, `ConsentGrant`, `SamlServiceProvider` — all `TenantOwned` where applicable, UUIDv7.
- [ ] S14-B02 Permissions: `idp.client.view`, `idp.client.manage`, `idp.client.secret.rotate`, `idp.key.rotate`, `idp.consent.revoke_any`, `idp.launcher.manage`; employees need no permission to use an app they are allowed to access.
- [ ] S14-B03 Discovery `GET /t/{tenantSlug}/.well-known/openid-configuration` and `GET /t/{tenantSlug}/jwks.json` with correct issuer, supported algorithms, scopes, claims and endpoints; cached with `ETag`.
- [ ] S14-B04 Authorization endpoint `GET /t/{tenantSlug}/oidc/authorize`: Authorization Code flow only (no implicit, no hybrid), PKCE `S256` required for all clients, exact redirect URI match, `state` and `nonce` passed through, `prompt=none|login|consent` and `max_age` supported.
- [ ] S14-B05 The user must hold an active membership in **that** tenant and pass the client's access rule (groups/departments/roles); otherwise an "access not granted" page, never a token.
- [ ] S14-B06 Token endpoint `POST /t/{tenantSlug}/oidc/token`: code single-use (reuse revokes all tokens from that code), 60 s code lifetime, client authentication (`client_secret_basic`, `private_key_jwt`; none for public clients with PKCE), ID token signed with the active tenant key.
- [ ] S14-B07 Refresh tokens: opaque, hashed at rest, rotation on every use, reuse detection revokes the whole family, idle and absolute lifetime configurable per client.
- [ ] S14-B08 UserInfo endpoint returns only the claims enabled for the client and the granted scopes.
- [ ] S14-B09 MFA and step-up: the client can request `acr_values`; if the tenant enforces MFA for an app, the user completes TOTP (and a passkey once Step 28 adds them) before the code is issued; `amr` and `auth_time` are set correctly.
- [ ] S14-B10 Logout: RP-initiated logout with registered post-logout URIs; back-channel logout tokens sent through Messenger to all apps with an active session when the user logs out, is deactivated or revokes the app.
- [ ] S14-B11 `MembershipDeactivated` and role/group changes: tokens of affected users are revoked or their next refresh fails if they no longer pass the access rule.
- [ ] S14-B12 Signing key lifecycle: `app:idp:keys:rotate` (scheduled every 90 days) publishes the next key in JWKS before use, retires old keys after the longest token lifetime; private keys encrypted with a key-encryption key kept outside the database (environment secret).
- [ ] S14-B13 Client admin API: `GET/POST /api/v1/idp/clients`, `GET/PATCH/DELETE /api/v1/idp/clients/{id}`, `POST …/{id}/secret` (shown once), `POST …/{id}/test-login`; validation: HTTPS redirect URIs only (`http://localhost` allowed for dev clients flagged as such), no wildcards.
- [ ] S14-B14 SAML 2.0 IdP: metadata endpoint per tenant, SP-initiated SSO with signed responses and assertions, audience/recipient/destination checks, `NotOnOrAfter` ≤ 5 min, attribute mapping like OIDC claims; IdP-initiated SSO disabled by default.
- [ ] S14-B15 Consent: `ConsentGrant` per user/client/scope set; pre-approved clients skip consent; users can revoke consent in their profile (`DELETE /api/v1/me/connected-apps/{clientId}`), which revokes tokens.
- [ ] S14-B16 App Launcher API `GET /api/v1/apps`: clients the user may access plus admin-defined bookmark tiles (name, URL, icon, audience); ordered and pinnable per user.
- [ ] S14-B17 Events `IdpClientCreated`, `IdpClientChanged`, `IdpTokenIssued`, `IdpConsentGranted`, `IdpConsentRevoked`, `IdpLogoutPropagated`; consumed by Audit and Notification.
- [ ] S14-B18 Rate limits on authorize, token and UserInfo per client and per IP; failed client authentication is throttled and audited.

### F — Frontend & design

- [ ] S14-F01 "Mit Workplace anmelden" login page for app sign-in: shows the app name and logo, the tenant, and supports e-mail/personnel number + password and TOTP MFA from Steps 01/03 (passkeys are added to this page in Step 28); follows the design system (Step 02).
- [ ] S14-F02 Consent screen listing the requested data in plain German ("Diese App erhält: Ihren Namen, Ihre E-Mail-Adresse, Ihre Abteilung"), with "Zulassen" and "Abbrechen".
- [ ] S14-F03 "Access not granted" page with the reason category (not in an allowed group) and who to contact; no technical details.
- [ ] S14-F04 Admin "Verbundene Apps": list with status, last sign-in, users with access; five states; create wizard (type, redirect URIs, scopes, claims, access rule with AudiencePicker, test login), secret shown once with copy button.
- [ ] S14-F05 Per-client detail: integration values (issuer, discovery URL, client ID) with copy buttons, signing key status, recent sign-ins (aggregated), "Disable app" with confirmation naming the app.
- [ ] S14-F06 App Launcher widget on "Mein Tag" and full page `/apps` with search, pinning and keyboard navigation; also reachable from `⌘K` ("App öffnen: WordPress").
- [ ] S14-F07 Profile → "Verbundene Apps": apps with consent, granted data, last use, "Zugriff entziehen".
- [ ] S14-F08 All strings `idp.*` and `apps.*` in de + en; WCAG 2.2 AA; mobile 360 px.

### A — AI

- [ ] S14-A01 N/A for features: no AI in authentication or authorisation decisions (G20). The admin copilot may later *propose* a client configuration (Step 28) but never creates one.

### S — Security & privacy

- [ ] S14-S01 Cross-tenant tests (404): clients, keys, consents and launcher tiles of tenant A are invisible to tenant B; a code or token issued by tenant A's issuer is rejected at tenant B's endpoints (issuer mix-up test).
- [ ] S14-S02 Permission tests (403) for every admin endpoint; employees cannot read client secrets or other users' consents.
- [ ] S14-S03 Protocol attack tests: redirect URI tampering (prefix, path, case, encoded), open redirect via `post_logout_redirect_uri`, code replay, PKCE downgrade or missing verifier, `state`/`nonce` replay, token substitution between clients, `alg=none` and algorithm confusion, expired and future `iat`.
- [ ] S14-S04 SAML attack tests: XML signature wrapping, unsigned assertion, wrong audience, replayed `ID`, XXE in requests.
- [ ] S14-S05 `#[PersonalData]` for consents, token metadata and sign-in records; retention: sign-in records 90 days (to be reviewed), tokens deleted on expiry.
- [ ] S14-S06 Audit events: client created/changed/disabled/deleted, secret rotated, key rotated, consent granted/revoked, token issued (client, user, scopes; no token values), back-channel logout sent, access denied by rule.
- [ ] S14-S07 Secrets: client secrets and refresh tokens stored hashed; private signing keys never in logs, dumps or API responses; key-encryption key only in environment secrets.
- [ ] S14-S08 Clickjacking protection on login and consent (`frame-ancestors 'none'`); CSRF protection on consent POST.

### T — Tests

- [ ] S14-T01 Unit tests for claim mapping, access rule evaluation, PKCE verification, token lifetime and key rotation states.
- [ ] S14-T02 API tests for every endpoint: success, validation 422, 401, 403, cross-tenant 404.
- [ ] S14-T03 OpenID Foundation conformance suite (Basic OP, Config OP) against staging; results attached to the gate report.
- [ ] S14-T04 WordPress in DDEV (extra service) with an OIDC plugin: automated E2E sign-in, sign-out and back-channel logout.
- [ ] S14-T05 Playwright E2E `@step-14`: admin creates a connected app → test login → employee opens it from the App Launcher → consent → signed in; employee outside the allowed group sees "access not granted"; admin deactivates the employee → app session ends.
- [ ] S14-T06 Load test: 50 token requests per second for 5 minutes stay within the p95 budget.

### O — Ops & DevOps

- [ ] S14-O01 Key-encryption key and signing key backup procedure in the runbook; restore test on staging.
- [ ] S14-O02 Scheduled key rotation and expired-token clean-up jobs monitored (failed job alert).
- [ ] S14-O03 Metrics: sign-ins per client, failed client authentications, back-channel logout failures (aggregated, no personal data).
- [ ] S14-O04 Entitlement `sso_provider`: disabled tenants return 404 on all IdP endpoints.

### D — Docs

- [ ] S14-D01 Module spec, [module map](../02-architecture/module-map.md), glossary, OpenAPI and CHANGELOG updated; ADR-0006 completed with the library choice.
- [ ] S14-D02 Admin guides (de + en): "WordPress mit Workplace-Login verbinden" (step by step with screenshots), generic OIDC guide, SAML guide.
- [ ] S14-D03 [PROGRESS.md](./PROGRESS.md) updated and the gate report written.

---

## R — Regression checks

- [ ] S14-R01 Discovery and JWKS of each tenant are valid and list only that tenant's keys.
- [ ] S14-R02 Authorization Code + PKCE sign-in works for a registered app; any redirect URI that is not an exact match is rejected.
- [ ] S14-R03 A user outside the client's access rule never receives a code or token.
- [ ] S14-R04 Codes are single-use; reuse revokes the tokens issued from them.
- [ ] S14-R05 Refresh token reuse revokes the whole family.
- [ ] S14-R06 Deactivating a membership revokes tokens and triggers back-channel logout within 2 minutes.
- [ ] S14-R07 Tokens of tenant A are rejected by tenant B's endpoints.
- [ ] S14-R08 SAML responses are signed and rejected on audience or replay errors.
- [ ] S14-R09 The App Launcher shows only apps the user may access.

## Demo script

1. As tenant admin, open "Verbundene Apps" → "App hinzufügen" → WordPress (OIDC) → enter the redirect URI → allow group "Marketing" → copy issuer and client ID into the WordPress plugin.
2. As a Marketing employee, open the App Launcher → WordPress → "Mit Workplace anmelden" → MFA → consent → signed in to WordPress.
3. As a Logistics employee, try the same → "Kein Zugriff auf diese App".
4. Deactivate the Marketing employee in Workplace → refresh WordPress → signed out.
5. Show the audit log entries and the conformance report.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- OIDC conformance (Basic OP) passes; protocol and SAML attack tests pass.
- WordPress sign-in and logout work end to end.
- The [master check](./master-check.md) passed.

## Open questions

- `TODO(decision)` OIDC server library (see S14-P02).
- `TODO(decision)` Pairwise or public `sub` per client by default (pairwise is privacy-friendlier but some apps need a stable public ID).
- `TODO(decision)` Is SAML needed in the first release, or only OIDC (depends on the pilot customers' apps)?
- `TODO(decision)` Should SCIM provisioning *to* connected apps be offered later?
