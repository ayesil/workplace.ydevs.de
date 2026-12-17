# ADR-0010 — Server-side sessions in the database with a session record

- **Status:** Accepted
- **Date:** 2026-12-17
- **Deciders:** Abdullatif Yeşil
- **Step:** S01

## Context

The SPA and the API are served from the same origin. Members must be able to see and end their sessions, tenants set idle and absolute timeouts, and a revoked session or a password reset must stop access on the next request. Phase 1 runs on All-Inkl shared hosting: no Redis, PHP file sessions are not shared between releases, and there is no long-running process.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Stateless tokens (JWT) in the browser | No server storage | Revocation needs a deny list anyway; tokens in JavaScript are open to XSS theft; refresh logic in the SPA |
| PHP file sessions | Zero setup | Not listable or revocable per user; lost on deploy; no metadata |
| Redis sessions | Fast | Not available on All-Inkl (Step 13 on the VPS) |
| **Database sessions + `identity_user_session` record** | Revocable, listable, works on shared hosting, survives deploys | One extra write per minute per active session |

## Decision

We use Symfony's `PdoSessionHandler` on its own database connection (table `http_session`, no row lock), wrapped by `HashedSessionIdHandler`, so the table stores the SHA-256 hash of the cookie value only. Each sign-in also creates an `identity_user_session` row (tenant-owned) with created/last-seen time, user-agent family, IP prefix (/24 or /48) and the MFA flag. `SessionValidator` checks this row on every authenticated request: idle and absolute timeouts from the tenant policy (default 30 min / 12 h), account, membership and tenant status. Activity is written at most once per minute.

The cookie is `__Host-wp_session` (`Secure`, `HttpOnly`, `SameSite=Lax`, path `/`). The session ID changes on sign-in, MFA verification, forced enrolment and tenant switch. The SPA keeps the CSRF token in memory only; nothing about the session is stored in web storage.

## Consequences

- Positive: "sign out other devices", password reset and membership suspension take effect on the next request; the session list needs no extra infrastructure; deploys do not sign people out.
- Negative / trade-offs: database write load grows with active sessions (measured on staging before the pilot, Step 10). An overridden Doctrine schema listener keeps `http_session` out of migration diffs.
- Follow-up tasks: move the PHP session storage to Redis on the VPS (Step 13); keep `identity_user_session` as the source of truth.

## Verification

`AuthenticationTest` (cookie flags, new ID on sign-in, idle/absolute timeouts, logout), `MySessionsTest`, `PasswordResetTest::testResetChangesThePasswordAndEndsEverySession`, `HashedSessionIdHandlerTest`, `SecretsAtRestTest`, and the Playwright `@step-01` suite (other device signed out, no tokens in web storage).
