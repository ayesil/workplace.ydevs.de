# Step 29 — SaaS & enterprise readiness

> **Goal:** A new company can sign up, try and buy Workplace on its own in under 15 minutes, while enterprise buyers find the security, privacy, reliability and support evidence they need to sign.
> **Why now:** All product modules and integrations (Steps 00–28) exist, so plans and entitlements can be defined over the complete feature set. Self-service growth and enterprise sales both need the same foundation: billing, metering, branding, trust evidence and an independent security test. This is the last step and ends phase I, so rollback is tested at the gate.
> **Prerequisites:** Steps 00–28 ✅ · Master check passed
> **Modules touched:** Billing (new), Tenant, Identity, Organisation (onboarding wizard), CustomerPortal (branding), AI (metering), Notification, Files, Audit, all modules (entitlement checks), Ops
> **Ideas included:** I-60 (onboarding wizard, full), I-61 (template gallery), I-62 (white-label branding and custom domains), I-66 (status page and trust centre), I-67 (usage-based AI packages)
> **Module spec:** [05-modules/saas-billing.md](../05-modules/saas-billing.md) (written at kickoff)

---

## Scope

**In scope**

- **Self-service signup and trial**: email verification, tenant creation, trial period, conversion to paid
- **Onboarding wizard** (I-60, full): 6 questions → preconfigured departments, roles, holiday calendars per Bundesland, starter content marked "Vorlage", demo content removable in one click
- **Plans and entitlements**: features, module access and limits per plan, enforced server-side
- **Subscription billing** through an external provider (provider `TODO(decision)`): checkout, invoices to tenants, payment methods, dunning, upgrade/downgrade, cancellation
- **Usage metering** incl. AI credits (I-67): seats, storage, AI credits per plan, usage dashboard, soft and hard limits
- **Branding and custom domains** (I-62): logo, colours within accessible token ranges, custom domain for app and customer portal with automatic TLS
- **Template gallery** (I-61): curated templates for announcements, courses, policies, ticket forms, automations and forms
- **Trust centre and status page** (I-66), data residency statement, sub-processor list
- **Configurable retention and legal hold** per data category; **audit exports**
- **Independent penetration test**, performance/scaling review, DR drill, SLA definition, support tooling, ISO 27001 readiness gap analysis (not a certification claim)

**Out of scope (deferred)**

- ISO 27001 or SOC 2 certification → backlog after the gap analysis (`TODO(decision)`)
- Reseller/partner management and multi-tenant parent accounts → backlog
- Tenant-contributed templates shared publicly → backlog (only platform-curated in this step)
- Data residency outside the EU or customer-managed encryption keys → backlog
- Marketplace for third-party apps → backlog

## Deliverables

1. The `Billing` module with plans, entitlements, subscriptions, metering and the billing-provider adapter.
2. Public signup at `/signup`, trial lifecycle and the complete onboarding wizard.
3. Branding settings and custom domains with automatic certificate issuance.
4. Template gallery with platform curation workflow.
5. Public trust centre, status page and data residency statement.
6. Retention and legal-hold settings, audit export.
7. Penetration test report with all critical/high findings fixed, performance review, DR drill report, SLA document, ISO 27001 gap analysis.
8. ADRs "Billing provider and entitlement model", "Custom domains and TLS automation".

---

## Checklist

### P — Product & spec

- [ ] S29-P01 Module spec [saas-billing.md](../05-modules/saas-billing.md) written and reviewed (personas prospect, tenant owner, billing contact, platform operator, support agent; user stories; plan matrix; trial/subscription state machines; permissions; data; retention; risks).
- [ ] S29-P02 Plan and pricing matrix agreed by the product owner (features, module access, seats, storage, AI credits, support level); stored as configuration, not code.
- [ ] S29-P03 Legal review completed (external): terms of service, DPA, price display and B2B-only signup, cancellation, dunning, trial terms, trust-centre and data residency statements, SLA wording (to be reviewed).
- [ ] S29-P04 SLA definition drafted: availability target, measurement method, maintenance windows, support response times, service credits (to be reviewed).
- [ ] S29-P05 Billing provider selected via ADR (EU invoicing, VAT handling incl. reverse charge, SEPA direct debit, DPA) — `TODO(decision)` until then.
- [ ] S29-P06 Template gallery curation rules: review checklist, legal templates marked "Vorlage (to be reviewed)", ownership and update process.

### B — Backend

- [ ] S29-B01 Signup `POST /api/v1/signup` (company name, admin email, country, accepted terms version) with email verification, bot protection without third-party tracking, disposable-domain checks and tenant provisioning as an idempotent job.
- [ ] S29-B02 `Trial` lifecycle (`active → expiring → expired → converted | deleted`) with reminder emails; expired trials are read-only, then deleted after a configurable period (to be reviewed).
- [ ] S29-B03 Onboarding wizard backend: answers (industry, size, Bundesländer/locations, modules, languages, demo content) → preset application via a versioned preset catalogue; demo content tagged and removable with `POST /api/v1/onboarding/demo-content/remove`.
- [ ] S29-B04 `Plan`, `Entitlement` and `TenantSubscription` with a single `EntitlementChecker` used by every module (feature flags, limits); denied features return 402-style problem details (`plan_upgrade_required`) and are hidden in the UI.
- [ ] S29-B05 Billing provider adapter (port + adapter) for checkout, customer portal, subscription changes and webhooks (signature-verified, idempotent); Workplace never stores card data.
- [ ] S29-B06 `UsageMeter` for seats, storage and AI credits (from AI gateway metering) with daily aggregation, soft-limit notifications at 80 % and hard limits that degrade gracefully (AI disabled, core features unaffected).
- [ ] S29-B07 Dunning and downgrade: failed payment → notifications → grace period → read-only mode; data is never deleted because of non-payment without the documented retention process.
- [ ] S29-B08 Branding: logo, favicon, primary/accent colour validated for WCAG AA contrast against tokens; applied to app, emails and customer portal.
- [ ] S29-B09 Custom domains: `CustomDomain` (hostname, verification TXT/CNAME, status, certificate status), automatic TLS via ACME, renewal monitoring, tenant resolution by host header with strict allowlisting.
- [ ] S29-B10 Template gallery: `Template` (type, locale, version, content, curated by platform, status `draft|published|retired`); `POST /api/v1/templates/{id}/install` copies into the tenant with provenance; no tenant data flows back.
- [ ] S29-B11 Retention settings per data category (within legal minimum/maximum bounds, to be reviewed) and `LegalHold` (scope, reason, created by) that blocks deletion jobs; both audited.
- [ ] S29-B12 Audit export `POST /api/v1/audit/exports` (period, categories) as signed JSONL/CSV with an integrity hash chain verification file.
- [ ] S29-B13 Support tooling: platform-operator console with tenant lookup, impersonation only with tenant consent (time-boxed, visible banner, fully audited), no access to content without break-glass.
- [ ] S29-B14 Endpoints with permissions `billing.subscription.manage`, `billing.usage.read`, `tenant.branding.manage`, `tenant.domain.manage`, `templates.template.install`, `tenant.retention.manage`, `audit.export.create`; platform permissions `platform.template.curate`, `platform.support.impersonate`.

### F — Frontend & design

- [ ] S29-F01 Public signup and trial pages: fast (LCP ≤ 2.0 s), no third-party trackers without consent, clear B2B notice and terms acceptance.
- [ ] S29-F02 Onboarding wizard: 6 steps with progress, back/skip, summary before applying, completion in ≤ 15 minutes in moderated tests with 5 synthetic-persona testers.
- [ ] S29-F03 Billing screens: current plan, usage dashboard with AI credits (chart + table), upgrade/downgrade, invoices, billing contact; locked features show an upgrade hint, not an error.
- [ ] S29-F04 Branding and domain settings with live preview, contrast warnings and DNS instructions per common provider.
- [ ] S29-F05 Template gallery: filters by type, industry and language, preview, install with a "Vorlage" label kept on installed content.
- [ ] S29-F06 Retention, legal hold and audit export screens with clear consequences ("Data older than … will be deleted").
- [ ] S29-F07 All screens have five states and complete de/en translations (`billing.*`, `onboarding.*`, `templates.*`); a11y verified for wizard and billing flows.

### A — AI

- [ ] S29-A01 AI credits are metered per tenant, skill and user; the usage dashboard shows consumption by skill; exhausting credits shows the documented degraded experience.
- [ ] S29-A02 Onboarding wizard may use the AI to suggest department and role structures from the answers; suggestions are shown as a draft and applied only on confirmation.
- [ ] S29-A03 Trust centre lists AI providers, processing regions and the "no training on customer data" statement as verified facts only (G50).

### S — Security & privacy

- [ ] S29-S01 Cross-tenant tests (404) for subscriptions, usage, branding, domains, installed templates, retention settings, legal holds and audit exports; a custom domain never resolves to another tenant.
- [ ] S29-S02 Permission tests (403): only the tenant owner/billing role changes plans; platform operators cannot read tenant content without audited break-glass.
- [ ] S29-S03 Independent penetration test (external, grey box, app + API + infrastructure) completed; all critical and high findings fixed and retested; medium findings tracked with dates.
- [ ] S29-S04 Signup abuse protection: rate limits, verification required before tenant activation, monitoring for mass signups.
- [ ] S29-S05 Retention jobs respect legal hold; deletion runs are logged and audited; `#[PersonalData]` inventory complete for Billing data with retention.
- [ ] S29-S06 Audit events for plan changes, payment status changes, domain changes, branding changes, retention/legal-hold changes, audit exports and support impersonation.

### T — Tests

- [ ] S29-T01 Unit tests: entitlement checks, usage aggregation, trial and subscription state machines, proration rules (as provided by the billing adapter contract), retention calculation with legal hold.
- [ ] S29-T02 API/functional tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, plan-limit responses.
- [ ] S29-T03 E2E `@step-29`: sign up → verify email → onboarding wizard → demo content created → remove demo content → start paid plan in provider sandbox.
- [ ] S29-T04 E2E `@step-29`: tenant exceeds AI credits → AI disabled with message → upgrade → AI enabled.
- [ ] S29-T05 E2E `@step-29`: configure a custom domain on staging → TLS issued → customer portal served with tenant branding.
- [ ] S29-T06 Load test against the documented target (for example 200 tenants, 10,000 users, `TODO(decision)`) with p95 budgets met; results in the performance review.

### O — Ops & DevOps

- [ ] S29-O01 Status page (separate infrastructure) with automated uptime checks and incident templates; trust centre published with security overview, sub-processors and data residency statement (EU hosting location as verified).
- [ ] S29-O02 Disaster-recovery drill: restore production backup to a fresh environment; measured RPO/RTO recorded against targets.
- [ ] S29-O03 Performance and scaling review: bottlenecks, capacity plan, horizontal scaling plan for web, workers and database.
- [ ] S29-O04 ISO 27001 readiness gap analysis (Annex A controls vs. current state) with an action plan; explicitly not a certification claim.
- [ ] S29-O05 Support tooling: helpdesk, on-call rota, incident and escalation runbooks aligned with the SLA.
- [ ] S29-O06 Migrations reviewed and upgrade-tested from `step-28-done`; phase I end: rollback to the previous release tested on staging.

### D — Docs

- [ ] S29-D01 Module spec, [module map](../02-architecture/module-map.md), glossary (plan, entitlement, AI credit, trial, legal hold, custom domain, RPO/RTO), OpenAPI and CHANGELOG updated.
- [ ] S29-D02 ADRs "Billing provider and entitlement model" and "Custom domains and TLS automation" accepted.
- [ ] S29-D03 Public docs (de + en): pricing/plans, SLA, trust centre, data residency, retention options; legal content marked "(to be reviewed)".
- [ ] S29-D04 Pen test summary, DR drill report, performance review and ISO gap analysis stored in the gate report folder.
- [ ] S29-D05 [PROGRESS.md](./PROGRESS.md) updated, including the release 2.0 decision.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-29`.

- [ ] S29-R01 Self-service signup creates an isolated tenant only after email verification.
- [ ] S29-R02 Entitlements are enforced server-side for every gated feature; a lower plan cannot call gated endpoints.
- [ ] S29-R03 AI credit hard limits disable AI only; core features keep working.
- [ ] S29-R04 Billing provider webhooks are signature-verified and idempotent.
- [ ] S29-R05 A custom domain serves only its own tenant, with a valid TLS certificate.
- [ ] S29-R06 Branding colours that fail contrast checks are rejected.
- [ ] S29-R07 Legal hold blocks retention deletion.
- [ ] S29-R08 Audit exports verify against the integrity hash chain.
- [ ] S29-R09 Support impersonation requires consent, is time-boxed, shows a banner and is audited.
- [ ] S29-R10 Demo content from onboarding is removable completely in one action.

## Demo script

1. Sign up "Muster Logistik GmbH" (synthetic), verify the email and finish the onboarding wizard (Bayern, 80 employees, modules Knowledge, Learning, Time); show presets and "Vorlage" labels.
2. Remove demo content in one click.
3. Install the "Unterweisung Brandschutz" course and a "Neuer Mitarbeiter" automation from the template gallery.
4. Start a paid plan in the billing provider sandbox; show the invoice and usage dashboard with AI credits.
5. Exhaust AI credits on the test plan; show the degraded experience and upgrade.
6. Configure `portal.muster-logistik.example` with branding; open the customer portal with TLS.
7. Set a legal hold and show the retention job skipping held data; export audit events and verify the hash chain.
8. Open the public status page and trust centre.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including the phase-end rollback test.
- External legal review (P03) completed; the pen test has no open critical/high findings.
- DR drill met the RPO/RTO targets and the SLA is published.
- The ISO 27001 gap analysis exists with an action plan, and no public text claims a certification.

## Open questions

- `TODO(decision)` Which billing provider (EU invoicing, VAT, SEPA, DPA)?
- `TODO(decision)` Plan matrix, trial length and AI credit amounts per plan.
- `TODO(decision)` SLA availability target and service credits (to be reviewed).
- `TODO(decision)` Load-test target sizes for the scaling review.
- `TODO(decision)` Pursue ISO 27001 certification (and timeline) after the gap analysis?
- `TODO(decision)` Which pen-test vendor and scope (incl. mobile PWA)?
