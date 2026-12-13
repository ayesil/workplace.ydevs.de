# 04 — Security & Privacy Rules

> Engineering guidance, not legal advice. Before onboarding real customers, a qualified privacy/legal review is required (tracked in Step 10).

## 1. Threat model baseline

Consider these threats for every feature:

| Threat | Mandatory control |
| --- | --- |
| Cross-tenant access | Tenant filter + repository assertion + cross-tenant tests |
| Privilege escalation | Voters for every action; permission tests for denied paths |
| IDOR (guessing IDs) | UUIDv7 + authorisation on every load, not only on list |
| XSS | React escaping, DOMPurify for rich text, strict CSP |
| CSRF | SameSite cookies + CSRF token on state-changing requests |
| SQL injection | Doctrine parameters only |
| Brute force | Rate limits + progressive delays + optional MFA |
| Malicious uploads | Allowlist, magic bytes, size limits, no execution, storage outside the web root, scanner port |
| Prompt injection | Content isolation, tool allowlists, human confirmation, injection test suite |
| Data leaks via logs | Log scrubbing, no content logging |
| Supply chain | `composer audit`, `npm audit`, Dependabot or Renovate, lockfiles committed |

## 2. Authentication

- Passwords are hashed with Symfony's `auto` hasher (argon2id where available). Require a minimum of 12 characters and check against breach lists (HIBP k-anonymity API, optional per tenant).
- MFA uses TOTP from Step 01, plus WebAuthn/passkeys in Step 28. Tenants can enforce MFA for admins.
- Sessions use an idle timeout and an absolute timeout (configurable per tenant) and are regenerated on login. Users can see and revoke their sessions.
- Login responses never reveal whether an account exists.
- Invitation and reset tokens are single-use, hashed at rest and expire (invitations after 7 days, resets after 30 minutes).

## 3. HTTP security headers (required from Step 00)

`Strict-Transport-Security`, `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (deny camera, mic and geolocation unless a module needs them) and `frame-ancestors 'none'`.

## 4. GDPR by design

- **Record of processing:** each module spec lists its personal-data categories, purpose, legal basis (placeholder for legal review), retention and recipients.
- **Data subject rights:** export (JSON + PDF) and deletion/anonymisation tooling cover every `#[PersonalData]` field from Step 03 onward.
- **Retention:** each entity with personal data has a retention rule that is executed by scheduled jobs and logged.
- **Sub-processors:** list them in `docs/02-architecture/sub-processors.md` (created in Step 10). Require EU hosting or an adequate transfer mechanism.
- **Special categories** (health, union membership and similar) are stored only where a module explicitly requires them (for example the sick-note flag in Step 19) and with minimal detail: no diagnosis, ever.

## 5. Employee data and works council (Betriebsrat)

- Any feature that *could* monitor performance or behaviour is designed so that it **cannot** be used that way by default. Use aggregation thresholds (k ≥ 5) and no individual rankings.
- Each module that affects employees provides a "Works council information sheet" (data, purpose, access, retention) to support co-determination under §87 BetrVG. It is generated from the module spec.
- Managers see only what their role needs. HR data is separated from the general profile.

## 6. Secrets and configuration

- `.env` holds only non-secret defaults. Secrets live in `.env.local` (git-ignored) or in the hosting secret store or Symfony secrets vault.
- Per-environment credentials apply to the DB, mail, AI and storage. Production keys are never used locally.
- Rotate keys on staff changes and at least yearly.

## 7. Identity provider and password vault

- **Login identifiers:** e-mail (global) or personnel number (per tenant, resolved only from the tenant login URL or the remembered tenant). Both paths use the same hashing, rate limits, lockout and generic errors.
- **Workplace as IdP (Step 14):** Authorization Code + PKCE only, exact redirect URI match, single-use codes, rotating refresh tokens with reuse detection, per-tenant signing keys encrypted at rest, back-channel logout on deactivation, OIDC conformance tests in CI ([ADR-0006](../02-architecture/adr/0006-workplace-identity-provider.md)).
- **Password vault (Step 15):** zero-knowledge, libsodium only, separate vault passphrase, sealed collection keys per member, recovery kit held offline by the tenant owner, two-person recovery, strict CSP + SRI on vault routes, plaintext canary test in CI, external crypto review before release ([ADR-0007](../02-architecture/adr/0007-zero-knowledge-password-vault.md)).

## 8. Incident handling

- `docs/02-architecture/runbook.md` (Step 10) defines detection, containment, notification (72-hour GDPR timeline) and post-mortem steps.
- Every security fix ships with a regression test and an entry in `SECURITY-LOG.md` (private repo section or a restricted location).
