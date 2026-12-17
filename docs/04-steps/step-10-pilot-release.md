# Step 10 — Pilot hardening & release 1.0

> **Goal:** Release Workplace 1.0 on All-Inkl production so that the first pilot customers can onboard safely: hardened, monitored, backed up with a proven restore, GDPR self-service for employees, legal templates prepared for external review, a convincing demo tenant and a measurable pilot feedback loop.
> **Why now:** Steps 00–09 deliver the core MVP (announcements, knowledge, AI assistant, learning, exams). Before adding collaboration features (Step 11+), the MVP must be validated with real pilot users ([spec §16](../00-product/WORKPLACE_PRODUCT_SPEC.md#16-product-validation-before-expanding-scope)) — this requires a production environment, operations and legal groundwork.
> **Prerequisites:** Steps 00–09 ✅ · Master check passed
> **Modules touched:** Platform kernel (Tenant, Identity, Audit), Organisation (GDPR registry), Workspace essentials (Notification, Dashboard, Files), all MVP modules (hardening), new Feedback and Privacy self-service features, Ops
> **Ideas included:** I-16 (GDPR self-service "Meine Daten") · I-15 (works-council sheets bundled into the pilot pack)
> **Module spec:** N/A (cross-cutting release step) — operations are specified in the [runbook](../02-architecture/runbook.md); GDPR self-service is specified with the platform-kernel module at its Step 01 kickoff and extended during this step.

---

## Scope

**In scope**

- Production environment on All-Inkl: separate account/DB/storage/secrets, production domain, TLS, mail sending domain (SPF, DKIM, DMARC)
- Backups (DB + files) with off-site encrypted copy and a documented, executed restore test
- Monitoring and alerts: uptime, health checks, error tracking, cron/queue lag, disk and DB size, AI budget
- Runbook and incident process including the 72-hour personal-data-breach notification path (Art. 33 GDPR, to be reviewed)
- GDPR self-service "Meine Daten" (I-16): what is stored, why, for how long; self-export; admin queue for access/erasure requests with deadlines
- Legal document templates for external legal review: privacy notice, terms, AVV/DPA, TOMs, accessibility statement (BFSG awareness) — all "(to be reviewed)"
- Sub-processors list `docs/02-architecture/sub-processors.md`
- Demo tenant "Muster Maschinenbau GmbH" with complete synthetic content and a reset job
- Pilot onboarding guide, support process and in-app feedback widget
- Cookieless, self-hosted, aggregate-only product analytics for pilot success metrics
- k6 load test, OWASP ASVS Level 2 self-assessment, accessibility audit of all MVP flows
- Release tag `1.0.0`, release notes, versioned API

**Out of scope (deferred)**

- VPS, Redis, workers, real-time, S3, ClamAV, zero-downtime deploys → Step 13
- External penetration test, trust centre, ISO 27001/BSI C5 preparation → Step 29
- Self-service signup and billing → Step 29 (pilot tenants are created by us)
- Public API, SSO, SCIM → Step 28
- Final legal texts — produced by external counsel, not by this project (G50)

## Deliverables

1. Production environment live at the production domain, deployed from tag `1.0.0` via the CI pipeline.
2. `docs/02-architecture/runbook.md` (deploy, rollback, backup/restore, incidents, on-call, maintenance) and `docs/02-architecture/sub-processors.md`.
3. "Meine Daten" page, data-export job and admin "Datenschutzanfragen" queue.
4. Legal template pack in `docs/legal/` marked "(to be reviewed)": privacy notice, terms, AVV, TOMs, accessibility statement.
5. Demo tenant seed + nightly reset; pilot onboarding guide (de) and support process doc.
6. Feedback widget, self-hosted analytics and pilot-metrics dashboard.
7. Gate evidence: restore-test protocol, k6 report, ASVS L2 self-assessment, a11y audit report.

---

## Checklist

### P — Product & spec

- [ ] S10-P01 Pilot success metrics defined from [spec §16](../00-product/WORKPLACE_PRODUCT_SPEC.md#16-product-validation-before-expanding-scope) with targets marked `TODO(decision)`: weekly active users / invited users (central dashboard use), announcements published per manager per month, search-to-open success rate and median time to find a policy, AI answer helpfulness (👍 rate) and citation click rate, trainer time to publish and assign a course, willingness-to-pay interview outcome.
- [ ] S10-P02 Pilot programme documented: pilot size (target 2–3 tenants), duration, onboarding steps, weekly check-in, exit interview guide, success/failure criteria.
- [ ] S10-P03 "Meine Daten" content model: per data category the purpose, legal-basis placeholder, retention and recipients, generated from `#[PersonalData]` metadata and the GDPR registry (no hand-maintained copy).
- [ ] S10-P04 Support process defined: channels (support mail + in-app feedback), pilot response targets marked `TODO(decision)`, severity levels S0–S4 from [testing rules §5](../01-rules/06-testing-rules.md#5-defect-and-incident-policy), escalation path, ticket handling in a simple tracker until Step 16.
- [ ] S10-P05 Release scope frozen: feature list of 1.0, known limitations list, entitlements per pilot tenant.

### B — Backend

- [ ] S10-B01 `GET /api/v1/me/data` returns the data categories stored about the current membership with purpose, retention and record counts (no other person's data).
- [ ] S10-B02 Self-export `POST /api/v1/me/data-exports` creates a chunked job assembling a ZIP (JSON per module + README) from all `PersonalDataExporter` implementations; download via a signed URL (≤ 15 min, bound to membership), expires after 7 days; max 1 export per 24 h.
- [ ] S10-B03 Data-subject requests: `POST /api/v1/privacy/requests` (types access, erasure, rectification, restriction) by the employee; admin queue `GET /api/v1/admin/privacy/requests` with permission `privacy.request.manage`, deadline = received + 1 month (Art. 12(3) GDPR, to be reviewed) and reminders at 14 and 3 days.
- [ ] S10-B04 Erasure execution runs each module's `PersonalDataEraser` (delete or anonymise per retention rules, legal-hold exceptions documented) and produces a completion record without personal content.
- [ ] S10-B05 Feedback widget API `POST /api/v1/feedback` (category, text ≤ 2 000 chars, route, app version, optional rating); no screenshot by default; stored per tenant, forwarded to the support inbox; rate-limited.
- [ ] S10-B06 Analytics events only aggregate and pseudonymous: page views by route template (no IDs, no query strings), feature-usage counters; no user ID, no cookies, no fingerprinting; IP truncated before storage.
- [ ] S10-B07 Pilot metrics job `AggregatePilotMetrics` computes the S10-P01 metrics daily per tenant into `pilot_metric_daily`; groups smaller than 5 people are suppressed.
- [ ] S10-B08 Demo tenant: `app:demo:seed` creates "Muster Maschinenbau GmbH" (≈ 60 synthetic people, departments, Werk 1/Werk 2, announcements, knowledge, courses, exam, Unterweisungen, qualifications); `app:demo:reset` runs nightly; the demo tenant cannot send external email.
- [ ] S10-B09 Hardening pass over all MVP endpoints: rate limits reviewed, Problem Details everywhere, no stack traces in prod, security headers (CSP, HSTS preload-ready, Referrer-Policy, Permissions-Policy) verified on production.
- [ ] S10-B10 Version endpoint `GET /api/v1/version` (version, build SHA, build date) and `/health/live` + `/health/ready` (DB, storage, cron freshness, queue lag) used by monitoring.
- [ ] S10-B11 Maintenance mode with a friendly German page and allowlisted admin IPs, toggled by the deploy script.

### F — Frontend & design

- [ ] S10-F01 "Meine Daten" page under profile: categories as cards with purpose, retention, counts, "Daten exportieren" primary action and export status; five states implemented.
- [ ] S10-F02 "Datenschutzanfrage stellen" flow for employees and admin queue screen with deadlines, status and overdue badges (icon + text).
- [ ] S10-F03 Feedback widget: reachable from the shell (help menu + keyboard shortcut), focus-trapped dialog, category, text, rating, privacy hint "Bitte keine personenbezogenen Daten Dritter"; success and error states.
- [ ] S10-F04 Legal pages (Impressum, Datenschutz, Nutzungsbedingungen, Barrierefreiheit) linked from login and app footer, rendered from versioned Markdown with "(Entwurf – rechtliche Prüfung ausstehend)" banner until approved.
- [ ] S10-F05 First-run onboarding for pilot users: short tour (skippable, keyboard accessible, reduced-motion aware) and a "Was ist neu in 1.0" panel.
- [ ] S10-F06 Global error pages (404, 403, 500, maintenance, offline) in de + en with recovery actions; error IDs shown for support.
- [ ] S10-F07 Performance budgets met on production build for all MVP routes (LCP < 2.5 s on 4G throttling, JS initial < budget from frontend rules); Lighthouse CI report attached to the gate report.
- [ ] S10-F08 Translations (de + en) complete for all MVP namespaces; pseudo-localisation run shows no hard-coded or truncated strings.

### A — AI

- [ ] S10-A01 Production AI provider configured with EU processing and signed DPA (contract claims to be reviewed); separate production API keys in the secrets store; per-tenant budgets set for pilot tenants.
- [ ] S10-A02 Full AI eval suite (all skills from Steps 05–09) green against the production model version; hard gates 0 permission leaks, 0 injections; result attached to the gate report.
- [ ] S10-A03 AI kill switch per tenant and global tested on production (AI off → features degrade gracefully, search still works).
- [ ] S10-A04 AI feedback (👍/👎 with optional reason) feeds the pilot metrics aggregate without storing prompt or answer content in analytics.

### S — Security & privacy

- [ ] S10-S01 Cross-tenant tests for all new resources (privacy requests, data exports, feedback, pilot metrics) return 404 for another tenant's IDs; the full cross-tenant suite of Steps 01–09 passes on a production-like dataset.
- [ ] S10-S02 Permission tests: `/me/data` and exports return only the caller's data; admin privacy queue returns 403 without `privacy.request.manage`; pilot metrics require `tenant.analytics.read`.
- [ ] S10-S03 GDPR export completeness test: every entity with `#[PersonalData]` has an exporter and an eraser (architecture test fails otherwise); retention rule exists for every such entity.
- [ ] S10-S04 OWASP ASVS 4.0 Level 2 self-assessment completed for all chapters with evidence links; every failed control has an issue and a decision (fix before 1.0 or accepted risk signed by the product owner).
- [ ] S10-S05 Dependency and container scans clean (no high/critical without documented exception); secrets scan of the full Git history clean.
- [ ] S10-S06 Audit events for: privacy request created/handled, export generated/downloaded, erasure executed, maintenance mode toggled, production config change, demo reset.
- [ ] S10-S07 Incident process documented and rehearsed (tabletop with a synthetic data-breach scenario): detection, triage, containment, assessment, controller notification to pilot customers without undue delay so they can meet the 72-hour Art. 33 deadline (to be reviewed), post-mortem template.
- [ ] S10-S08 Sub-processors list `docs/02-architecture/sub-processors.md` complete (hosting, mail, AI provider, error tracking, uptime monitoring, backup storage) with purpose, location, data categories, DPA status — all statements "(to be reviewed)".

### T — Tests

- [ ] S10-T01 k6 load test on a production-like staging copy: 200 virtual users mixed MVP workload for 30 min; p95 API < 500 ms, error rate < 0.5 %, no PHP-FPM process exhaustion; report attached.
- [ ] S10-T02 Restore test executed: production backup restored into an isolated environment, app boots, checksums and row counts match, RTO/RPO measured and recorded in the runbook.
- [ ] S10-T03 Accessibility audit of all MVP flows (axe + manual keyboard + NVDA/VoiceOver) with findings fixed or ticketed with due date; results feed the accessibility statement.
- [ ] S10-T04 API tests for `/me/data`, exports, privacy requests and feedback: 2xx, 422, 401, 403, 404, cross-tenant 404, rate limits.
- [ ] S10-T05 Playwright E2E tagged `@step-10`: employee opens "Meine Daten", requests an export, downloads it; admin handles an erasure request; feedback submitted from the widget.
- [ ] S10-T06 Full E2E regression suite (`@step-00` … `@step-10`) green against staging deployed from the release candidate; smoke suite green against production after deploy.
- [ ] S10-T07 Analytics privacy test: no cookies set, no localStorage IDs, no user identifiers in stored analytics rows.

### O — Ops & DevOps

- [ ] S10-O01 Production environment provisioned on All-Inkl: separate account/DB user with least privilege, PHP 8.5 settings verified, document root on `public/`, cron jobs for scheduler/messenger tick; recorded in the runbook.
- [ ] S10-O02 Production domain, DNS and TLS (Let's Encrypt auto-renew) configured; HSTS enabled; mail domain with SPF, DKIM and DMARC passing (verified with a mail tester).
- [ ] S10-O03 Backups: nightly DB dump + file sync, encrypted (age/GPG) and copied off-site to EU storage; 30 daily / 12 monthly retention marked `TODO(decision)`; backup job failure alerts.
- [ ] S10-O04 Monitoring and alerts: external EU uptime monitor on `/health/ready`, error tracking (EU-hosted), alerts for 5xx rate, cron staleness > 5 min, queue lag > 10 min, disk/DB > 80 %, TLS expiry < 14 days, AI budget 80 %.
- [ ] S10-O05 Cookieless self-hosted analytics deployed (EU, on our hosting) with IP anonymisation and no cross-site tracking; config in the runbook.
- [ ] S10-O06 Deploy pipeline: tag → build → migrations with pre-deploy backup → atomic symlink switch → smoke tests → automatic rollback on failure; rollback rehearsed once on staging.
- [ ] S10-O07 Release `1.0.0` tagged (SemVer), release notes in German and English, `CHANGELOG.md` section, API version `v1` frozen for breaking changes.
- [ ] S10-O08 On-call and support rota for the pilot documented (contact, hours, response targets `TODO(decision)`).
- [ ] S10-O09 (from the Step 01 gate) Login p95 < 500 ms on production hosting without KAS Basic Auth. Staging on 2026-12-17: p95 994 ms, of which ~215 ms Basic Auth, ~230 ms Symfony baseline on an empty request (check OPcache and FPM settings on All-Inkl), ~450 ms login work (argon2id ~205 ms, DB, audit, rate limiters on the filesystem cache). Measure with a profile, fix, and record the numbers.

### D — Docs

- [ ] S10-D01 Runbook `docs/02-architecture/runbook.md` complete (deploy, rollback, backup/restore, incident, maintenance, secrets rotation, demo reset); platform-kernel module spec updated with GDPR self-service; [module map](../02-architecture/module-map.md) updated (Privacy self-service, Feedback); [glossary](../00-product/glossary.md) extended (Data-subject request/Betroffenenanfrage, AVV, Sub-processor/Unterauftragsverarbeiter, RTO/RPO).
- [ ] S10-D02 Legal template pack in `docs/legal/` — privacy notice, terms, AVV/DPA, TOMs, accessibility statement with BFSG awareness note — each marked "(to be reviewed)" with a review owner and status; no compliance claims made (G50).
- [ ] S10-D03 Pilot onboarding guide (de): tenant setup, inviting users (incl. without email), first announcement, first course, AI settings, feedback and support contacts.
- [ ] S10-D04 `openapi.json` regenerated for `v1` 1.0.0; `CHANGELOG.md` and [PROGRESS.md](./PROGRESS.md) updated; gate report includes restore protocol, k6, ASVS and a11y evidence.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-10`.

- [ ] S10-R01 `/health/ready` reports DB, storage, cron freshness and queue lag correctly (failure injection test).
- [ ] S10-R02 "Meine Daten" and the self-export contain only the caller's data; another tenant's or person's export IDs return 404.
- [ ] S10-R03 Every `#[PersonalData]` entity has an exporter, an eraser and a retention rule (architecture test).
- [ ] S10-R04 Privacy requests get a deadline and reminders; overdue requests appear in the admin queue.
- [ ] S10-R05 The backup job produces an encrypted, restorable archive (automated restore smoke in CI against a sample dump).
- [ ] S10-R06 The demo tenant seed and reset are idempotent and never send external email.
- [ ] S10-R07 Analytics sets no cookies and stores no user identifiers; pilot metrics suppress groups under 5.
- [ ] S10-R08 Security headers (CSP, HSTS, Referrer-Policy, Permissions-Policy, nosniff) are present on all app and API responses.
- [ ] S10-R09 The k6 smoke profile stays within the p95 budget on staging.
- [ ] S10-R10 Production post-deploy smoke tests pass and failed smoke triggers rollback.

## Demo script

1. Show the production URL with valid TLS, `/api/v1/version` showing `1.0.0` and the uptime dashboard.
2. Log in to "Muster Maschinenbau GmbH" and walk through the MVP: dashboard, announcement, knowledge search, AI answer with citation, course, exam.
3. As employee Ayşe Demir (synthetic), open "Meine Daten", request an export and download the ZIP.
4. As admin, handle an erasure request from the queue and show the deadline and audit entries.
5. Submit feedback via the widget and show it arriving in the support inbox; show the pilot metrics dashboard (aggregate only).
6. Present the restore-test protocol, k6 report, ASVS self-assessment and accessibility audit; open the legal pack showing "(to be reviewed)" status.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed on staging and the smoke suite passed on production.
- A restore from a production backup was executed successfully and RTO/RPO are documented.
- Legal templates have been handed to external counsel; no pilot customer onboards real personal data before the AVV is signed.
- Tag `1.0.0` exists and the first pilot tenant is ready to onboard.

## Open questions

- `TODO(decision)` Production domain and product name.
- `TODO(decision)` Pilot success metric targets and pilot duration.
- `TODO(decision)` Backup retention and off-site EU storage provider; target RTO/RPO.
- `TODO(decision)` Self-hosted analytics tool (e.g. Matomo cookieless mode vs. a minimal in-house counter) given All-Inkl constraints.
- `TODO(decision)` Error-tracking provider (EU-hosted SaaS vs. self-hosted) and its listing as sub-processor (to be reviewed).
- `TODO(decision)` Whether BFSG obligations apply to Workplace as a B2B service and what the accessibility statement must contain (to be reviewed).
- `TODO(decision)` Pilot support response targets and support hours.
