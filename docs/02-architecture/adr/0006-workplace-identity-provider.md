# ADR-0006 — Workplace as identity provider (SSO for company apps)

- **Status:** Accepted (library choice at the Step 14 kickoff)
- **Date:** 2026-12-13
- **Deciders:** Abdullatif Yeşil
- **Step:** S14

## Context

Companies run other web applications: WordPress sites and intranets, wikis, ticket tools, internal tools. Employees should sign in to these apps with their Workplace account ("Mit Workplace anmelden"). When an employee leaves, one deactivation in Workplace must end access everywhere.

This is the opposite direction of Step 28. There, Workplace is the **relying party** of Entra ID or Google. Here, Workplace is the **identity provider (IdP)** for other apps.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| **Built-in OIDC provider in Symfony** (maintained OAuth2/OIDC server library) | One identity, MFA, roles, groups, deactivation and audit; works per tenant; no extra service | Security-critical protocol code; needs careful testing and conformance checks |
| Separate IdP (Keycloak, Authentik, Zitadel) next to Workplace | Mature, certified protocol support | Second user store to sync; extra service to run and secure; cannot run on shared hosting; duplicated MFA and lifecycle |
| SAML 2.0 only | Many enterprise apps | Complex, XML signature risks; WordPress and modern apps prefer OIDC |

## Decision

1. **Workplace includes an OpenID Connect provider** (Authorization Code flow with PKCE, ID token, UserInfo, discovery `/.well-known/openid-configuration`, JWKS, RP-initiated logout, back-channel logout). It uses a maintained library (candidates: `league/oauth2-server` with an OIDC extension, or a dedicated Symfony OIDC server bundle). The choice is made at the Step 14 kickoff after a security and maintenance review.
2. **Per-tenant issuer:** `https://<host>/t/{tenantSlug}` (later the tenant's custom domain, Step 29). Signing keys are per tenant (RS256/ES256), rotated, and the private keys are stored encrypted outside the database dump.
3. **Clients ("connected apps")** are registered by a tenant admin. Each client has a redirect URI allowlist (exact match, HTTPS only), a client secret (hashed) or PKCE-only for public clients, allowed scopes, and **access rules** (which groups, departments or roles may sign in).
4. **Claims** are minimal by default (`sub` pairwise per client, `name`, `email` when present, `preferred_username`); `groups` and `roles` only when the admin enables them for the client (data minimisation, G15).
5. **SAML 2.0 IdP** follows in the same step only for apps without OIDC support; it uses signed assertions and a maintained library.
6. **Consent and launcher:** first-party apps that a tenant admin approved skip the consent screen. Users see their apps in an **App Launcher** on the dashboard.
7. **Lifecycle:** deactivating a membership revokes all tokens and sends back-channel logout to connected apps. Refresh tokens rotate, and reuse revokes the family.
8. **Hosting:** delivered after the VPS migration (Step 13), because key storage, real-time logout and rate limiting need the phase-2 infrastructure.

## Consequences

- Positive: "one login for the whole company", strong offboarding story, a clear sales argument for DACH SMBs.
- Negative: Workplace becomes security-critical infrastructure for other apps. Mitigations: OIDC conformance test suite in CI, external penetration test before release, strict rate limits, audit of every token issuance.
- Follow-up: WordPress integration guide (OIDC plugin configuration), and generic guides for other apps.

## Verification

OpenID Foundation conformance suite (Basic OP profile) passes in CI against staging; the security tests in Step 14 (redirect URI tampering, code replay, PKCE downgrade, token substitution, cross-tenant issuer mix-up) pass.
