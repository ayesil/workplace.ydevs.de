# Step 17 — Customer portal

> **Goal:** External customers of a tenant can raise and follow tickets through a branded portal or by email, read a customer knowledge base and rate the service — fully separated from internal users, internal notes and internal data.
> **Why now:** The Service desk (Step 16) exists, and Step 13 delivered ClamAV, which is the precondition for external uploads (ADR-0002). Customers are the first external user group; strict separation must be built before Time tracking (Step 18) and Finance (Step 25) reuse ticket data.
> **Prerequisites:** Steps 00–16 ✅ · Master check passed
> **Modules touched:** CustomerPortal (new), ServiceDesk (public facade + events), Identity (separate portal auth surface), Files (external uploads + scanner), Knowledge (customer-visible collections), Notification (customer emails), Tenant (branding/settings), Audit
> **Ideas included:** —
> **Module spec:** [05-modules/customer-portal.md](../05-modules/customer-portal.md) (written at kickoff)

---

## Scope

**In scope**

- Customer organisations and contacts (B2B; also private persons as single-contact organisations)
- Separate portal authentication surface (own session cookie, own host/path, magic link + password, optional MFA) and tenant branding (logo, colours within accessible token ranges, portal name)
- Portal: create ticket, list own/organisation tickets (by role), reply, upload attachments, close/reopen
- Email-to-ticket (inbound): per-tenant address, threading via reply token, loop protection, auto-reply suppression, SPF/DKIM/DMARC result awareness
- Outbound customer notifications (ticket received, reply, resolved, CSAT request) with templates per tenant and language
- Customer knowledge base (published Knowledge collections marked "customer-visible")
- CSAT survey after resolution (1–5 + optional comment)
- External upload scanning (ClamAV) and rate limiting / abuse protection

**Out of scope (deferred)**

- Customer invoices, offers and payments in the portal → Step 25
- Live chat / chatbot for customers → backlog (`TODO(decision)`)
- Portal time/effort reports for customers → Step 27
- Customer SSO (SAML/OIDC) → Step 28
- Public (unauthenticated) ticket forms → backlog (abuse risk; see open questions)
- Multi-language machine translation of tickets → backlog

## Deliverables

1. CustomerPortal module (`src/CustomerPortal`) with customer organisations, contacts, portal identities, branding, inbound mail processing and CSAT.
2. Portal SPA entry (`/portal/{tenantSlug}` or customer subdomain) with its own route tree, auth screens and branding layer.
3. Inbound email pipeline (mailbox polling via IMAP or provider webhook, `TODO(decision)`) on workers.
4. Customer KB views and CSAT flow; agent-side CSAT reporting (team level).
5. Abuse-protection configuration (rate limits, CAPTCHA-free challenge strategy, blocklists).

---

## Checklist

### P — Product & spec

- [ ] S17-P01 Module spec [customer-portal.md](../05-modules/customer-portal.md) written and reviewed (personas, user stories, acceptance criteria, permissions, data, retention, AI skills, risks).
- [ ] S17-P02 Separation model documented: customer contacts are **not** tenant users, have no access to any internal module, and can only see public ticket messages and customer-visible KB content.
- [ ] S17-P03 Customer roles defined: `contact` (own tickets) and `organisation_admin` (all tickets of the organisation, manage contacts).
- [ ] S17-P04 Data processing: tenant is controller for customer data, Workplace processor; privacy notice template for the portal and email footer drafted (to be reviewed).
- [ ] S17-P05 Retention for customer contacts, inbound raw emails and CSAT comments defined per tenant (`TODO(decision)` defaults).
- [ ] S17-P06 Glossary entries: Customer organisation (Kundenorganisation), Contact (Ansprechpartner/in), Portal, Email-to-ticket, CSAT (Kundenzufriedenheit), Customer KB.

### B — Backend

- [ ] S17-B01 Entities `CustomerOrganisation`, `CustomerContact` (email, name, locale, role, status), `PortalIdentity` (password hash, MFA, verified_at), `PortalBranding`, `InboundMailbox`, `InboundEmail` (message-id, headers digest, auth results, status), `CsatResponse` — all `TenantOwned`, UUIDv7, indexes starting with `tenant_id`; unique `(tenant_id, email)` for contacts.
- [ ] S17-B02 Separate Symfony firewall `portal` with its own cookie name, session store and CSRF token; internal session cookies are never valid on portal routes and vice versa (two-way test).
- [ ] S17-B03 Portal login: magic link (single use, 15 min, hashed token) and optional password + TOTP; account enumeration-safe responses; lockout with backoff.
- [ ] S17-B04 Permissions (internal) registered: `customerportal.organisation.manage`, `customerportal.contact.manage`, `customerportal.branding.manage`, `customerportal.mailbox.manage`, `customerportal.csat.view`; portal-side permissions checked by dedicated `PortalVoter`.
- [ ] S17-B05 Internal endpoints: `GET/POST /api/v1/customerportal/organisations`, `GET/PATCH/DELETE …/organisations/{id}`, `GET/POST …/organisations/{id}/contacts`, `POST …/contacts/{id}/invite`, `PUT /api/v1/customerportal/branding`, `GET/PUT /api/v1/customerportal/mailboxes`.
- [ ] S17-B06 Portal endpoints (separate prefix): `GET/POST /api/v1/portal/tickets`, `GET /api/v1/portal/tickets/{id}`, `POST …/tickets/{id}/replies`, `POST …/tickets/{id}/attachments`, `POST …/tickets/{id}/close|reopen`, `GET /api/v1/portal/kb/articles`, `POST /api/v1/portal/tickets/{id}/csat`.
- [ ] S17-B07 Portal serializers use dedicated `Portal*` DTOs built from the ServiceDesk public facade that exposes **public messages only**; there is no code path that loads internal notes for a portal request (Deptrac rule).
- [ ] S17-B08 Email-to-ticket: inbound messages parsed (MIME, charset, HTML → sanitised structured text), matched to tickets via reply token in `Reply-To`/subject + `In-Reply-To`; unknown senders create a contact only if the tenant allows it.
- [ ] S17-B09 Loop protection: ignore `Auto-Submitted`, `Precedence: bulk|auto_reply`, `X-Autoreply`, own outbound Message-IDs; max N mails per sender per hour per ticket; bounce (DSN) handling marks contact email as undeliverable.
- [ ] S17-B10 SPF/DKIM/DMARC results (from `Authentication-Results` of the receiving MTA) stored; failing mails are flagged "Absender nicht verifiziert" for agents and never auto-matched to an existing contact's ticket without agent confirmation.
- [ ] S17-B11 External attachments (portal and email) go through `ClamAvScanner`; `pending` until clean; size/MIME allowlist per tenant; infected files quarantined, sender notified generically.
- [ ] S17-B12 Outbound customer notifications via EU transactional mail provider with tenant branding, language per contact, DKIM-signed sending domain (`TODO(decision)` tenant custom domain), unsubscribe for non-transactional mails.
- [ ] S17-B13 Customer KB: Knowledge collections flagged `audience = customers` exposed read-only through a portal facade; drafts and internal articles never returned.
- [ ] S17-B14 CSAT: one response per resolved ticket per contact, token-protected email link and in-portal form; aggregated per queue/team; events `CsatSubmitted`.
- [ ] S17-B15 Domain events via outbox: `CustomerContactInvited`, `PortalTicketCreated`, `InboundEmailReceived`, `InboundEmailRejected`, `CustomerReplied`, `CsatSubmitted`.
- [ ] S17-B16 Rate limiting (Redis): portal login, magic-link requests, ticket creation, replies, uploads and inbound mail per sender/IP/tenant, with Problem Details 429 and `Retry-After`.
- [ ] S17-B17 Request participants: a contact can add colleagues of the **same** customer organisation to a ticket (like "Request participants" in Jira Service Management); participants see and answer the public thread and get notifications; agents can add participants too; contacts of other organisations can never be added.
- [ ] S17-B18 Portal and customer emails show only the requester-facing status from S16-B19 and never show internal statuses, queue names, assignee names (configurable: first name or team name), restricted or internal notes.

### F — Frontend & design

- [ ] S17-F01 Separate portal entry and route tree (`/portal/:tenantSlug/*`) with its own lazy-loaded bundle; no internal app code or translations shipped to customers (bundle analysis check).
- [ ] S17-F02 Branding layer maps tenant colours onto tokens and rejects combinations that fail WCAG AA contrast (live preview in admin).
- [ ] S17-F03 Portal screens: login (magic link / password), ticket list, ticket detail with public timeline, new ticket form with KB deflection, KB browse/search, profile and language switch.
- [ ] S17-F04 Agent side: ticket timeline shows channel (portal/email/internal), sender verification flag and customer organisation panel; composer warns clearly when replying publicly to a customer.
- [ ] S17-F05 Admin screens: customer organisations and contacts, invitations, branding with preview, mailbox setup with test-mail check, CSAT settings.
- [ ] S17-F06 CSAT form: accessible 1–5 rating (radio group with text labels, not just emojis/colours), optional comment, thank-you state.
- [ ] S17-F07 Five states on every portal and admin view: skeleton, helpful empty, recoverable error, success, permission-limited (e.g. contact seeing only own tickets).
- [ ] S17-F08 Accessibility WCAG 2.2 AA for portal (axe + screen-reader pass), mobile at 360 px, reduced motion respected.
- [ ] S17-F09 de and en translations complete (namespaces `portal`, `customerportal`), plus tenant-editable email templates in both languages.
- [ ] S17-F10 Portal ticket detail shows a clear progress line (Eingegangen → In Bearbeitung → Wartet auf Sie → Gelöst), the participants list with "Kollegen hinzufügen", and a highlighted call to action when the status is "Wartet auf Sie".

### A — AI

- [ ] S17-A01 Co-pilot (I-23) works on customer tickets, but drafts use only customer-visible KB content as sources (permission prefilter tested).
- [ ] S17-A02 Inbound emails and portal messages are treated as untrusted data; injection eval set extended with email-specific attacks (hidden HTML text, quoted instructions, fake signatures).
- [ ] S17-A03 No AI answers customers directly in this step; KB deflection is keyword/semantic search only, no generated answers (`TODO(decision)` for later).

### S — Security & privacy

- [ ] S17-S01 Cross-tenant tests for every new resource (organisation, contact, branding, mailbox, inbound email, CSAT, portal ticket views): other tenant's ID → 404; portal of tenant A cannot authenticate contacts of tenant B.
- [ ] S17-S02 Permission tests: every internal endpoint returns 403 without its permission; a contact gets 404 for tickets of other contacts (unless organisation admin of the same organisation) and for other organisations.
- [ ] S17-S03 Internal-note separation tests across every surface: portal API, outbound emails, CSAT emails, KB, attachments list, search, exports and AI drafts never expose internal notes or internal attachments.
- [ ] S17-S04 Session separation tests: internal cookie rejected on `/api/v1/portal/*`, portal cookie rejected on all internal APIs; contact cannot reach any internal route (route-wide automated scan).
- [ ] S17-S05 `#[PersonalData]` on contacts, portal identities, inbound emails (raw stored ≤ `TODO(decision)` days), CSAT comments; deletion request for a contact anonymises tickets and removes identity.
- [ ] S17-S06 Audit events (no content): contact invited/deactivated, organisation admin granted, branding changed, mailbox configured, inbound email rejected (reason), quarantine of external file.
- [ ] S17-S07 Abuse protection: rate limits verified, upload size limits, HTML sanitisation of inbound email, SSRF-safe handling of remote images (not loaded), security headers/CSP for the portal.
- [ ] S17-S08 Spoofing test: a mail with failing SPF/DKIM pretending to be an existing contact does not append to their ticket without agent confirmation.

### T — Tests

- [ ] S17-T01 Domain unit tests: reply-token matching, loop detection rules, contact role access, CSAT once-only, branding contrast validator (Infection MSI ≥ 80 %).
- [ ] S17-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 429.
- [ ] S17-T03 Inbound mail fixture suite (≥ 40 synthetic `.eml` files): replies, forwards, auto-replies, bounces, mailing-list loops, charset edge cases, large/infected attachments.
- [ ] S17-T04 EICAR upload via portal and via email is quarantined; agent and customer never get a download link.
- [ ] S17-T05 Component tests for portal screens and CSAT form in all five states with keyboard interaction.
- [ ] S17-T06 E2E tagged `@step-17`: admin invites contact → contact logs in via magic link → creates ticket with attachment → agent adds internal note and public reply → contact sees only public reply → reply by email threads correctly → resolved → CSAT submitted; Chromium, WebKit, mobile viewport, axe.

### O — Ops & DevOps

- [ ] S17-O01 Inbound mail infrastructure set up (dedicated receiving domain/MX or provider routing, `TODO(decision)`), with SPF/DKIM/DMARC configured for outbound sending domain.
- [ ] S17-O02 Inbound processing worker monitored: mailbox lag, rejected mails, bounce rate, quarantine count; alerts on spikes (abuse signal).
- [ ] S17-O03 Feature entitlement `customer_portal` registered: disabled → portal routes 404, inbound mailbox paused, nav hidden.
- [ ] S17-O04 Demo tenant seeded with synthetic customer organisations, contacts and portal branding.

### D — Docs

- [ ] S17-D01 Module spec, module map, glossary, OpenAPI (separate `portal` tag) and CHANGELOG updated.
- [ ] S17-D02 Admin guide: setting up branding, mailbox, DNS records; customer help pages (de/en).
- [ ] S17-D03 Privacy notice template for the portal and sub-processor list update (mail provider) (to be reviewed).
- [ ] S17-D04 [PROGRESS.md](./PROGRESS.md) updated and gate report written.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-17`.

- [ ] S17-R01 Internal notes never appear on any customer-facing surface (portal API, emails, KB, exports, AI drafts).
- [ ] S17-R02 Portal and internal sessions are mutually exclusive; a portal contact cannot call any internal API.
- [ ] S17-R03 Cross-tenant access to any portal resource returns 404; portals cannot authenticate other tenants' contacts.
- [ ] S17-R04 A contact sees only their own tickets; an organisation admin sees only their organisation's tickets.
- [ ] S17-R05 Auto-replies and bounces never create tickets or reply loops.
- [ ] S17-R06 A spoofed email failing SPF/DKIM is never auto-appended to another contact's ticket.
- [ ] S17-R07 Infected external uploads (EICAR) are quarantined and never downloadable.
- [ ] S17-R08 Rate limits on login, magic links, ticket creation and uploads return 429.
- [ ] S17-R09 Only customer-visible, published KB articles are served to the portal.
- [ ] S17-R10 Disabling `customer_portal` returns 404 on all portal routes and pauses inbound processing.
- [ ] S17-R11 Participants can be added only from the same customer organisation, and the portal shows only requester-facing statuses.

## Demo script

1. As tenant admin (demo tenant "Muster Maschinenbau GmbH") create customer organisation "Beispiel Logistik AG", invite contact "Petra Beispiel", set portal branding and check the contrast warning.
2. Petra logs in via magic link on a 360 px viewport, reads a KB article, then creates a ticket with a photo.
3. Agent Anna sees the ticket (channel "Portal"), adds an internal note and a public reply with co-pilot draft.
4. Petra sees only the public reply and answers by email; the reply threads into the same ticket.
5. Send a synthetic auto-reply and a spoofed mail: show they are suppressed/flagged.
6. Upload EICAR via the portal → blocked.
7. Anna resolves; Petra submits CSAT 5/5; show the team CSAT report and audit entries.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Internal-note and session separation are proven by automated tests on every customer-facing surface.
- External uploads are enabled only with ClamAV active and verified.

## Open questions

- `TODO(decision)` Portal URL scheme: path per tenant vs. customer subdomain vs. tenant custom domain.
- `TODO(decision)` Inbound mail technology: IMAP polling of tenant mailboxes vs. provider inbound webhook on our own domain.
- `TODO(decision)` Should unknown senders be able to create tickets (auto-create contact) by default?
- `TODO(decision)` Retention for raw inbound emails and CSAT comments (to be reviewed).
- `TODO(decision)` Public unauthenticated ticket form — offer at all, and with which abuse protection?
- `TODO(decision)` AI-generated answers for customers in the portal (later step, needs separate review).
