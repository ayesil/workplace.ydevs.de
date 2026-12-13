# Step 28 — Integrations, API & SSO

> **Goal:** Tenants connect Workplace to their identity provider, calendars, collaboration and accounting tools, and to their own systems through a versioned public API and signed webhooks, without custom development.
> **Why now:** All business modules and the automation engine (Step 27) exist, so the API surface and events are stable enough to publish and version. Larger customers require SSO, SCIM and Microsoft 365/Google integration before they can buy, and accounting exports (I-64) complete Finance (Step 25) and Expenses (Step 26).
> **Prerequisites:** Steps 00–27 ✅ · Master check passed
> **Modules touched:** Integration (new), PublicApi (new), Identity, Tenant, Organisation, People, Calendar, Notification, Finance, Expenses, TimeTracking, Automation, AI, Audit
> **Ideas included:** I-63 (public API, webhooks, Zapier/Make/n8n), I-64 (DATEV, lexoffice/sevDesk exports), I-65 (Microsoft 365/Google Workspace), I-27 (admin copilot)
> **Module spec:** [05-modules/integrations.md](../05-modules/integrations.md) (written at kickoff)

---

## Scope

**In scope**

- **Public REST API** `/api/public/v1/*` with API keys and OAuth2 client credentials, scoped per tenant and per permission scope, rate limits, versioning and a deprecation policy
- **Developer docs portal** generated from OpenAPI with guides, examples and a changelog
- **Webhooks** signed with HMAC-SHA256, retries with exponential backoff, delivery log and replay
- **SSO as relying party**: users sign in to Workplace with Microsoft Entra ID or Google (OIDC), SAML 2.0, enforced SSO per tenant, just-in-time provisioning. The opposite direction (Workplace as identity provider for other apps such as WordPress) is delivered in [Step 14](./step-14-identity-provider-sso.md); both share the Identity module and must not conflict (an app can use Workplace as IdP while Workplace itself uses Entra ID).
- **SCIM 2.0** user and group provisioning
- **Passkeys / WebAuthn** as a login and MFA method
- **Microsoft 365 / Google Workspace** (I-65): calendar sync for absences, bookings and events; Teams notifications
- **Accounting exports** (I-64): DATEV format, lexoffice and sevDesk exports for invoices and expenses
- **Connectors** (I-63) for Zapier, Make and n8n built on the public API and webhooks
- **Admin copilot** (I-27): natural-language admin requests → batch proposal → review → confirm

**Out of scope (deferred)**

- Payroll processing (only payroll preparation exports) → not planned
- Outlook/Gmail add-ins and file pickers beyond a link → backlog
- Marketplace for third-party apps → backlog (`TODO(decision)`)
- Customer-specific custom domains and branding of the docs portal → [Step 29](./step-29-saas-enterprise.md)
- Bidirectional sync of HR master data with external HR systems → backlog

## Deliverables

1. `Integration` and `PublicApi` modules with API clients, scopes, rate limiting, webhooks and connectors.
2. Public API v1 with OpenAPI 3.1 spec, developer portal and versioning/deprecation policy.
3. SSO (OIDC + SAML), SCIM endpoint and passkey support in Identity.
4. Microsoft 365 / Google calendar sync and Teams notification channel.
5. DATEV, lexoffice and sevDesk exports with documented mappings.
6. Zapier, Make and n8n connector packages.
7. Admin copilot skill with a batch-proposal review screen.
8. ADRs "Public API versioning and deprecation", "Webhook signing and delivery", "SSO and SCIM architecture".

---

## Checklist

### P — Product & spec

- [ ] S28-P01 Module spec [integrations.md](../05-modules/integrations.md) written and reviewed (personas tenant admin, IT admin, developer, finance clerk; user stories; scopes; webhook event catalogue; permissions; data; retention; AI skills; risks).
- [ ] S28-P02 Versioning and deprecation policy agreed: URL-major versions, additive changes only within a version, ≥ 12 months notice before removal, `Deprecation` and `Sunset` headers (RFC 8594).
- [ ] S28-P03 Legal review completed (external): DPA and sub-processor implications of Microsoft/Google integrations, data transfer to third-party tools via webhooks and connectors, DATEV format usage, works council information for calendar sync (to be reviewed).
- [ ] S28-P04 Public webhook event catalogue agreed: allowed events, payload fields and personal-data classification; excluded events (whistleblowing, health data) documented.
- [ ] S28-P05 Accounting export mappings validated with a tax adviser for DATEV, lexoffice and sevDesk (to be reviewed).

### B — Backend

- [ ] S28-B01 `ApiClient` (tenant, name, type `api_key|oauth_client`, scopes, owner, created/last-used, expires at, status) with API keys stored only as hashes (prefix shown for identification) and secrets displayed once.
- [ ] S28-B02 OAuth2 client credentials flow (`POST /oauth/token`) issuing short-lived access tokens (≤ 1 h) bound to tenant and scopes; scopes map to existing permissions (for example `people.read`, `tickets.write`).
- [ ] S28-B03 Public API `/api/public/v1/*` for people (read), departments, tickets, tasks, absences (read), time entries, invoices (read) and expenses (read) with cursor pagination, filtering, `ETag`/`If-Match` and idempotency keys for writes.
- [ ] S28-B04 Rate limiting per client and per tenant (token bucket, Redis) with `RateLimit-*` headers and 429 responses; limits configurable per plan.
- [ ] S28-B05 `WebhookSubscription` (URL, events, secret, status) and `WebhookDelivery` (attempt, status code, duration); HMAC-SHA256 signature over timestamp + body in `X-Workplace-Signature`, retries with exponential backoff up to 24 h, auto-disable after repeated failure with admin notification, manual replay.
- [ ] S28-B06 Webhook URLs validated against SSRF: HTTPS only, no private/loopback/link-local ranges after DNS resolution, no redirects to private ranges.
- [ ] S28-B07 OIDC SSO per tenant (Entra ID, Google, generic OIDC) with PKCE, `nonce`/`state` validation, domain verification via DNS TXT record, JIT provisioning and enforced-SSO mode with a break-glass local owner account.
- [ ] S28-B08 SAML 2.0 SP (signed assertions required, audience and recipient checks, replay protection, clock-skew tolerance ≤ 3 min, metadata import).
- [ ] S28-B09 SCIM 2.0 endpoint `/scim/v2/Users` and `/scim/v2/Groups` with bearer token per tenant; create, update, deactivate (never hard-delete) and group-to-team mapping; tested against the Entra ID SCIM validator.
- [ ] S28-B10 Passkeys/WebAuthn: register, list, rename, remove; usable as login and as MFA; attestation `none`, user verification required; recovery path documented.
- [ ] S28-B11 Calendar sync (Microsoft Graph, Google Calendar API): one-way publish of the user's absences, bookings and company events to their calendar, optional free/busy read for room booking; OAuth tokens encrypted at rest; user can disconnect at any time.
- [ ] S28-B12 Teams notifications via incoming webhook or bot (channel per team), using the existing notification preferences; message content minimised (title + deep link).
- [ ] S28-B13 Accounting exports: DATEV format (Buchungsstapel CSV) for invoices and expenses, lexoffice and sevDesk via their APIs or import files, with export history and lock of exported records.
- [ ] S28-B14 Connector backends: polling triggers and REST hooks subscriptions compatible with Zapier, Make and n8n, built only on the public API.
- [ ] S28-B15 Admin endpoints `/api/v1/integrations/*` with permissions `integration.api_client.manage`, `integration.webhook.manage`, `integration.sso.manage`, `integration.scim.manage`, `integration.calendar.connect`, `integration.accounting_export.create`.

### F — Frontend & design

- [ ] S28-F01 `/admin/integrations` overview with cards per integration (status, last sync, errors) and a clear "connect / disconnect" primary action.
- [ ] S28-F02 API clients screen: create with scope picker (grouped, plain-language descriptions), secret shown once with copy button and warning, revoke with confirmation.
- [ ] S28-F03 Webhooks screen: subscription editor, test delivery, delivery log with request/response preview (secrets masked) and replay.
- [ ] S28-F04 SSO setup wizard: provider choice, domain verification, metadata/credentials, test login before enforcement, break-glass account hint.
- [ ] S28-F05 Personal settings: passkey management and calendar connection with an explanation of what is synced.
- [ ] S28-F06 Admin copilot review screen: list of proposed actions as a diff (create/update/invite), per-item checkboxes, "Confirm selected" and a result summary.
- [ ] S28-F07 All screens have five states and complete de/en translations (`integration.*`); a11y verified for wizards and the review list.
- [ ] S28-F08 Developer docs portal (static, generated from OpenAPI) with getting-started, authentication, pagination, webhooks verification samples (PHP, Node, Python) and changelog.

### A — AI

- [ ] S28-A01 Skill `admin.copilot.propose` turns a request into a typed batch of proposed actions using an allowlist of admin commands; the AI executes nothing (G20).
- [ ] S28-A02 Confirmation executes each selected action through the normal application services with the admin's permissions; failures are reported per item; the whole batch is audited with the original prompt reference.
- [ ] S28-A03 Prompt-injection and over-reach tests: requests to grant permissions beyond the admin's own, delete data or disable audit are refused or shown as not allowed.

### S — Security & privacy

- [ ] S28-S01 Cross-tenant tests (404) for API clients, tokens, webhooks, deliveries, SSO configs, SCIM resources, calendar connections and exports; a token of tenant A never accesses tenant B.
- [ ] S28-S02 Permission/scope tests (403): each public API endpoint rejects tokens without the required scope; scopes never exceed the creating admin's permissions.
- [ ] S28-S03 Secrets (API keys, client secrets, webhook secrets, OAuth refresh tokens, SCIM tokens) are hashed or encrypted at rest, never logged, and rotatable.
- [ ] S28-S04 Audit events for client create/revoke, scope changes, webhook changes, SSO enable/enforce, SCIM provisioning actions, passkey changes, exports and admin copilot confirmations.
- [ ] S28-S05 Webhook payloads and connector data contain only fields documented in the event catalogue; `#[PersonalData]` fields are listed per event; delivery logs have a 30-day retention.
- [ ] S28-S06 SAML/OIDC security tests: signature wrapping, unsigned assertion, wrong audience, replayed assertion, `state` mismatch, unverified domain takeover.

### T — Tests

- [ ] S28-T01 Contract tests: the OpenAPI spec matches the implementation; breaking changes within v1 fail CI (oasdiff or equivalent).
- [ ] S28-T02 API/functional tests for every public and admin endpoint: 2xx, 400/422, 401, 403 (scope), cross-tenant 404, 429.
- [ ] S28-T03 E2E `@step-28`: admin configures OIDC with a test IdP → verifies domain → test login → enforces SSO → user logs in via SSO.
- [ ] S28-T04 E2E `@step-28`: SCIM creates and deactivates a user; the user can no longer log in and sessions are revoked.
- [ ] S28-T05 E2E `@step-28`: register a passkey (virtual authenticator) and log in with it.
- [ ] S28-T06 E2E `@step-28`: create a webhook, trigger an event, verify signature in a test receiver, simulate failures and see retries and replay.
- [ ] S28-T07 E2E `@step-28`: admin copilot proposes "create department Logistik in Werk 2 and invite 5 people"; admin deselects one invite and confirms; 1 department and 4 invites created.
- [ ] S28-T08 Performance: public API p95 ≤ 300 ms for list endpoints; webhook dispatch lag ≤ 60 s p95.

### O — Ops & DevOps

- [ ] S28-O01 Dedicated webhook and sync worker queues with egress via a fixed IP/proxy (documented for customer allowlisting) and monitoring of failure rates.
- [ ] S28-O02 Developer portal deployed with the release pipeline; API changelog published per release.
- [ ] S28-O03 Sandbox/test tenant available for integration partners with synthetic data only.
- [ ] S28-O04 Migrations reviewed and upgrade-tested from `step-27-done`.

### D — Docs

- [ ] S28-D01 Module spec, [module map](../02-architecture/module-map.md), glossary (API client, scope, webhook, SCIM, OIDC, SAML, passkey, DATEV), OpenAPI (public and internal) and CHANGELOG updated.
- [ ] S28-D02 ADRs "Public API versioning and deprecation", "Webhook signing and delivery", "SSO and SCIM architecture" accepted.
- [ ] S28-D03 Admin guides (de + en) for SSO, SCIM with Entra ID and Google, calendar sync, Teams and accounting exports; legal parts marked "(to be reviewed)".
- [ ] S28-D04 Sub-processor and data-flow documentation updated for Microsoft, Google and connector platforms.
- [ ] S28-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-28`.

- [ ] S28-R01 Public API tokens are tenant-bound; cross-tenant requests return 404.
- [ ] S28-R02 Endpoints reject tokens without the required scope (403).
- [ ] S28-R03 Rate limits return 429 with `RateLimit-*` headers.
- [ ] S28-R04 No breaking change in public API v1 (OpenAPI diff in CI).
- [ ] S28-R05 Webhook deliveries are HMAC-signed and retried with backoff; private-network URLs are rejected.
- [ ] S28-R06 OIDC and SAML logins reject unsigned, replayed or wrong-audience responses.
- [ ] S28-R07 Enforced SSO blocks password login except for the break-glass account.
- [ ] S28-R08 SCIM deactivation revokes access and sessions.
- [ ] S28-R09 Passkey login works with a virtual authenticator.
- [ ] S28-R10 Admin copilot executes only confirmed actions, within the admin's permissions.
- [ ] S28-R11 Secrets never appear in logs or API responses after creation.

## Demo script

1. Create an API client with scope `people.read`, call `GET /api/public/v1/people` with curl; call a ticket endpoint → 403.
2. Subscribe a webhook to `TicketCreated`, create a ticket, verify the signature in a test receiver; stop the receiver and show retries and replay.
3. Configure Entra ID OIDC on a test tenant, verify the domain, enforce SSO, log in via SSO; show SCIM deactivating a user.
4. Register a passkey and log in with it.
5. Connect a Google test calendar; book a desk and approve leave; both appear in the calendar.
6. Export approved invoices and expenses in DATEV format; show the export lock and audit entry.
7. Show a Zapier/n8n flow reacting to a new ticket.
8. Ask the admin copilot to create a department and invite 5 people; deselect one, confirm, and show the audit batch.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- External legal review (P03) and tax-adviser validation of export mappings (P05) completed.
- SSO/SAML security tests (S06) pass and the SCIM validator run is recorded in the gate report.
- Public API v1 and the deprecation policy are published in the developer portal.

## Open questions

- `TODO(decision)` Which public API resources are writeable in v1, and which stay read-only?
- `TODO(decision)` Are Zapier/Make listings published publicly or as private/invite-only apps first?
- `TODO(decision)` Is SSO/SCIM limited to higher plans?
- `TODO(decision)` Do we use the DATEV import file format only, or apply for DATEV marketplace partnership (to be reviewed)?
- `TODO(decision)` Should calendar sync be two-way for room bookings?
