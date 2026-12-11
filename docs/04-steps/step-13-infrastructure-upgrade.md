# Step 13 — Infrastructure upgrade (VPS)

> **Goal:** Workplace runs on a German VPS (or EU PaaS) with Redis, long-running Messenger workers, Mercure real-time, S3-compatible EU storage, ClamAV and streamed AI — migrated from All-Inkl with zero data loss, a short announced maintenance window at most, and **no domain-code changes** (only adapters and configuration).
> **Why now:** Messaging (Step 11) and calendar/tasks (Step 12) pushed polling to its limits, and the Service desk (Step 14) and Customer portal (Step 15) need workers, real-time and **external uploads with malware scanning**. ADR-0002 planned this switch here; the triggers (queue lag, real-time, external uploads) are now due.
> **Prerequisites:** Steps 00–12 ✅ · Master check passed
> **Modules touched:** Platform/Infrastructure (adapters only), Files (storage + scanner adapters), Messaging/Notification (realtime adapter), AI (streaming adapter), Ops tooling — no domain layer of any module
> **Ideas included:** —
> **Module spec:** N/A (infrastructure step) → [ADR-0002 hosting](../02-architecture/adr/0002-hosting-allinkl-first.md) + [architecture overview §2](../02-architecture/architecture-overview.md#2-hosting-phases) + new ADRs written at kickoff

---

## Scope

**In scope**

- German VPS (provider `TODO(decision)`, e.g. Hetzner/IONOS/netcup) **or** an EU managed PaaS; staging and production as separate hosts/projects
- Docker Compose deployment (PHP-FPM, Caddy/nginx, Redis, Mercure, ClamAV, workers) or the PaaS equivalent; provisioning as code (Ansible or Terraform + cloud-init, `TODO(decision)`)
- Host hardening: SSH keys only, no root login, firewall, unattended security upgrades, fail2ban/CrowdSec, time sync
- Redis for cache, locks, rate limiter and (optionally) the Messenger transport
- Messenger workers and Scheduler as long-running processes under supervisor (or Compose restart policies)
- Mercure hub behind the existing `RealtimePublisher` port; `useLiveChannel` switches from polling to SSE with polling fallback
- S3-compatible EU object storage via Flysystem; migration of all existing files with checksum verification
- ClamAV daemon behind `FileScanner`; quarantine flow; **external uploads become possible** (used from Step 15)
- Streaming AI answers via SSE through `LanguageModel::stream()`
- MySQL migration (managed EU MySQL or self-hosted container, same major version) with verified dump/restore
- Backups (DB + object storage), restore drill, monitoring, alerting, log shipping
- Zero-downtime cutover plan (lowered DNS TTL, read-only window, data sync), tested rollback plan
- Load test, cost review, ADR and architecture updates

**Out of scope (deferred)**

- Any feature or domain change → feature steps (14+)
- External search engine (Meilisearch/OpenSearch) or vector database → ADR when a measured need exists (Step 25 reporting or later)
- Multi-region / high-availability database cluster → backlog (`TODO(decision)` after first paying tenants)
- Kubernetes → not planned
- Public status page for customers → Step 27 (SaaS & billing)
- Email-to-ticket inbound mail processing → Step 15 (only the worker capacity is prepared here)

## Deliverables

1. `infra/` directory: provisioning code, Docker Compose files (or PaaS manifests), Caddy/nginx config, supervisor programs, secrets template without values.
2. Phase 2 adapters wired by configuration: `MercureRealtimePublisher`, `S3Storage` (Flysystem), `ClamAvScanner`, Redis cache/lock/rate limiter, worker-based Messenger transport, SSE streaming for AI.
3. `bin/console app:storage:migrate` with checksum report, and `app:storage:verify`.
4. Cutover runbook, rollback runbook and restore-drill report in `docs/06-operations/`.
5. Updated ADR-0002 (status: phase 2 executed) plus new ADRs for provider, storage and Messenger transport.
6. Load test report and monthly cost review.

---

## Checklist

### P — Product & spec

- [ ] S13-P01 Kickoff note written: ADR-0002 triggers met (with measured queue lag, polling load from S11-O01), target architecture diagram and component list reviewed with the product owner.
- [ ] S13-P02 ADR "VPS/PaaS provider" accepted: German data centre, DPA available, ISO 27001 (or equivalent) noted, price per month, exit strategy — provider name `TODO(decision)`.
- [ ] S13-P03 ADR "Object storage" accepted: S3-compatible EU provider, region, server-side encryption, versioning, DPA (to be reviewed).
- [ ] S13-P04 ADR "Messenger transport & Redis" accepted (Redis vs. Doctrine transport for durability; Redis persistence settings).
- [ ] S13-P05 Maintenance window and customer communication plan agreed (announcement text in de/en, timing outside working hours, `TODO(decision)` max allowed read-only minutes).
- [ ] S13-P06 Sub-processor list and privacy notice updates drafted for new providers (to be reviewed); tenants notified per DPA notice period.
- [ ] S13-P07 Confirmed rule: zero changes in `src/*/Domain` and `src/*/Application`; enforced by a CI diff check against the `step-12-done` tag.

### B — Backend (adapters only)

- [ ] S13-B01 `MercureRealtimePublisher` implements `RealtimePublisher`; topics are tenant- and resource-scoped (`/t/{tenantId}/conversations/{id}`), published updates contain IDs/change types only, never content.
- [ ] S13-B02 Mercure subscriber JWT issued by `GET /api/v1/realtime/token` with only the topics the user is authorised for (membership checked server-side), TTL ≤ 15 min, refreshed by the client.
- [ ] S13-B03 Polling endpoints (`/api/v1/messaging/updates` etc.) stay functional as fallback and for clients behind proxies that block SSE.
- [ ] S13-B04 Flysystem S3 adapter configured per environment; object keys prefixed by `tenant_id`; signed download URLs (TTL ≤ 5 min) or streamed through the API after authorisation — never public buckets.
- [ ] S13-B05 `app:storage:migrate` copies every file from local to S3 in resumable, idempotent chunks; SHA-256 checksum of every object compared with the DB-stored checksum; mismatches reported and block cutover.
- [ ] S13-B06 `ClamAvScanner` implements `FileScanner` (clamd socket, stream scan, size limit); results `clean|infected|error`; `error` and `infected` move the file to quarantine and mark it unavailable.
- [ ] S13-B07 Upload pipeline: file is stored in a `pending` state and only becomes downloadable after a `clean` scan; scan job runs on the worker; `FileScanned` / `FileQuarantined` events emitted.
- [ ] S13-B08 Feature flag `files.external_uploads.enabled` can only be turned on when the active scanner is not `NullScanner` (boot-time guard + health check).
- [ ] S13-B09 Existing files re-scanned by a backfill job after cutover; infected legacy files quarantined and reported to tenant admins.
- [ ] S13-B10 Redis adapters for cache pools, Lock and RateLimiter; keys namespaced per environment and tenant where tenant data is involved; no personal data stored in Redis without TTL.
- [ ] S13-B11 Messenger: async transport on workers (`messenger:consume async scheduler_default --time-limit=3600 --memory-limit=256M`), retry strategy with exponential backoff, `failed` transport with `app:messenger:failed:report`.
- [ ] S13-B12 Outbox dispatch moves from cron tick to a worker loop; ordering and exactly-once-effect (idempotent handlers) preserved; cron tick command kept but disabled by configuration.
- [ ] S13-B13 `LanguageModel::stream()` implementation streams tokens via SSE (`text/event-stream`, heartbeat every 15 s, cancel on client disconnect); citations are sent as a final structured event.
- [ ] S13-B14 Health endpoints extended: `/health/ready` checks DB, Redis, Mercure, S3, ClamAV (signature age < 48 h) and worker heartbeats.

### F — Frontend & design

- [ ] S13-F01 `useLiveChannel` gains a Mercure (EventSource) transport selected by server capability (`GET /api/v1/realtime/capabilities`); same hook API, no component changes.
- [ ] S13-F02 Automatic fallback to smart polling when SSE fails 3 times or the token cannot be refreshed; reconnect with backoff and `Last-Event-ID`.
- [ ] S13-F03 Assistant panel renders streamed tokens progressively with a "Stopp" button; screen readers get a polite announcement only when the answer is complete (no token-by-token spam).
- [ ] S13-F04 Upload UI shows the scan states "Wird geprüft…", "Bereit", "Blockiert (Schadsoftware erkannt)" with icon + text; five states covered; de/en strings in namespace `files`.
- [ ] S13-F05 Maintenance banner component driven by a server flag (`maintenance.notice`) with scheduled start time, shown in the app shell 7 days and 1 hour before cutover.
- [ ] S13-F06 Performance budgets unchanged or better: bundle size diff for the Mercure client ≤ 5 kB gzip; no new console warnings.

### A — AI

- [ ] S13-A01 Streaming is provider-agnostic through the AI gateway; providers without streaming fall back to the non-streamed path with progress UI.
- [ ] S13-A02 Permission prefilter, prompt-injection guards and output labelling (G21–G25) run unchanged; the AI eval suite passes on the VPS with identical scores (± tolerance documented).
- [ ] S13-A03 Streamed partial output is never persisted or logged; only the final answer metadata (tokens, latency, sources count) is recorded.

### S — Security & privacy

- [ ] S13-S01 Cross-tenant tests: Mercure topic subscription for another tenant's resource is denied (no JWT claim) and S3 object keys of another tenant return 404 through the API.
- [ ] S13-S02 Permission tests: `GET /api/v1/realtime/token` never includes topics for conversations the user is not a member of; downloads of `pending`/`quarantined` files return 403/409.
- [ ] S13-S03 SSH: key-only auth, `PermitRootLogin no`, dedicated deploy user, SSH limited by firewall/allowlist where possible; verified by an automated config check (e.g. `ssh-audit`).
- [ ] S13-S04 Firewall: only 80/443 public (and SSH restricted); Redis, MySQL, ClamAV and Mercure internal ports not reachable from the internet (external port scan in CI/staging).
- [ ] S13-S05 Unattended security upgrades enabled, reboot policy documented; container images pinned by digest and rebuilt weekly with vulnerability scan (Trivy) — high/critical block deploy.
- [ ] S13-S06 Secrets in a secret store or encrypted env (sops/age or PaaS secrets), never in Git or images; rotation of all secrets used on All-Inkl performed at cutover.
- [ ] S13-S07 Encryption: TLS 1.2+ everywhere, HSTS kept; S3 server-side encryption; backups encrypted at rest with keys stored separately.
- [ ] S13-S08 PersonalData/retention: retention and deletion jobs (all modules) run on workers and are verified to delete from S3 (incl. object versions) and backups follow the documented backup retention (to be reviewed).
- [ ] S13-S09 Audit: infrastructure events (cutover started/finished, storage migration summary, scanner quarantine, secret rotation) recorded in the audit log or ops log without payloads; audit hash chain verified intact after DB migration.
- [ ] S13-S10 Old All-Inkl data securely deleted after the rollback period ends (`TODO(decision)` length, default 30 days) with a written deletion record.

### T — Tests

- [ ] S13-T01 Adapter contract tests run against both phase 1 and phase 2 adapters (`RealtimePublisher`, `FileScanner`, Flysystem, cache/lock, `LanguageModel::stream`) with the same test suite.
- [ ] S13-T02 ClamAV test with the EICAR test file: upload is quarantined, not downloadable, admin notified; clean file becomes available.
- [ ] S13-T03 DB migration rehearsal on staging: dump → restore → row counts per table, checksums (`CHECKSUM TABLE` or per-table hash) and audit chain verification all match.
- [ ] S13-T04 Storage migration rehearsal: 100 % of objects verified by checksum; resumed run after forced interruption produces no duplicates.
- [ ] S13-T05 Full E2E suite (all `@step-00` … `@step-12` tags) green against the VPS staging; new E2E `@step-13` covers live message delivery via SSE and the streamed assistant answer.
- [ ] S13-T06 Load test (k6): 200 concurrent users, mixed messaging/SSE/API for 30 min; API p95 within budgets, SSE delivery p95 < 1 s, worker queue lag p95 < 10 s; report stored.
- [ ] S13-T07 Chaos checks: kill a worker, restart Redis, stop Mercure — the app degrades gracefully (polling fallback, retries) and recovers without data loss.

### O — Ops & DevOps

- [ ] S13-O01 Provisioning as code creates a fresh staging host from zero to running app in one command; run twice to prove idempotency.
- [ ] S13-O02 CI/CD deploys images to staging automatically and to production on tag with approval; release is atomic with health-check-gated switch and automatic rollback on failed health.
- [ ] S13-O03 Supervisor (or Compose) runs N workers + scheduler with auto-restart, graceful stop on deploy (`messenger:stop-workers`), and a heartbeat metric.
- [ ] S13-O04 Backups: MySQL daily full + binlog/point-in-time (RPO ≤ 15 min `TODO(decision)`), object storage versioning + daily replication to a second EU location; retention documented.
- [ ] S13-O05 Restore drill executed on an isolated host: DB + files restored, app boots, RTO measured (target ≤ 4 h `TODO(decision)`), report written.
- [ ] S13-O06 Monitoring and alerting: uptime, CPU/RAM/disk, MySQL, Redis memory, queue lag, failed messages, Mercure connections, ClamAV signature age, certificate expiry, backup success — alerts routed to on-call channel.
- [ ] S13-O07 Central logs with retention ≤ 30 days and PII scrubbing; error tracking (EU-hosted) unchanged.
- [ ] S13-O08 Cutover plan executed: DNS TTL lowered to 300 s ≥ 48 h ahead; final storage delta sync; read-only mode on All-Inkl; final DB dump/restore verified; DNS switch; smoke tests; read-only lifted — total read-only time recorded.
- [ ] S13-O09 Rollback plan rehearsed on staging: switch DNS back to All-Inkl and replay writes made on the VPS (or declare a data-freeze rule) within the rollback window; decision criteria (go/no-go checklist) written.
- [ ] S13-O10 Cost review: monthly cost of compute, storage, egress, backups, monitoring compared with All-Inkl and the business plan; budget alerts configured.

### D — Docs

- [ ] S13-D01 Module spec N/A (reason: infrastructure step); module map unchanged (verified), glossary updated (Worker, Mercure hub, Quarantine, Cutover), OpenAPI updated (`/realtime/token`, `/realtime/capabilities`, file scan states) and CHANGELOG updated.
- [ ] S13-D02 ADR-0002 updated (phase 2 executed, date, deviations) and architecture overview §2 marks phase 2 adapters as active.
- [ ] S13-D03 Runbooks in `docs/06-operations/`: deploy, rollback, restore, rotate secrets, scale workers, quarantine handling, incident response.
- [ ] S13-D04 Sub-processor list, TOMs and privacy notice updated (to be reviewed).
- [ ] S13-D05 [PROGRESS.md](./PROGRESS.md) updated and gate report written, including what was **not** tested (G51).

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-13`.

- [ ] S13-R01 A message posted by user A reaches member B via SSE within 2 s; with SSE blocked, the polling fallback still delivers it.
- [ ] S13-R02 A Mercure token never grants topics of another tenant or of conversations the user is not a member of.
- [ ] S13-R03 The EICAR test file is quarantined and cannot be downloaded; clean files become available after scanning.
- [ ] S13-R04 External uploads cannot be enabled while `NullScanner` is active.
- [ ] S13-R05 Downloading another tenant's file through the API returns 404; no bucket object is publicly readable (anonymous GET → 403).
- [ ] S13-R06 `/health/ready` reports DB, Redis, Mercure, S3, ClamAV and worker heartbeat; a stopped worker turns it red.
- [ ] S13-R07 A failed async message lands in the `failed` transport and is retried according to policy without duplicate side effects.
- [ ] S13-R08 Streamed assistant answers include citations at the end and can be cancelled.
- [ ] S13-R09 Internal ports (MySQL, Redis, clamd, Mercure admin) are not reachable from the internet (external scan).
- [ ] S13-R10 The nightly backup job succeeded within the last 26 h and the latest backup passes an integrity check.
- [ ] S13-R11 CI check: no diff in `src/*/Domain` caused by infrastructure-only changes (architecture test).

## Demo script

1. Show `infra/` and provision a fresh staging host from scratch (recorded run), then the hardening report (ssh-audit, port scan).
2. Open messaging as Anna (desktop) and Mehmet (360 px): a message appears instantly via SSE; block EventSource in dev tools — delivery continues via polling.
3. Ask the assistant "Wie beantrage ich Urlaub?" — the answer streams with citations; press "Stopp" mid-answer.
4. Upload the EICAR test file → "Blockiert"; upload a PDF → "Wird geprüft…" → "Bereit".
5. Show the storage migration checksum report (100 % verified) and the DB row-count/audit-chain comparison.
6. Show dashboards (queue lag, worker heartbeat, ClamAV signature age) and trigger a test alert.
7. Walk through the cutover log (TTL, read-only minutes) and the rollback rehearsal report; finish with the cost review.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed against the VPS production environment.
- Production runs on the VPS/PaaS; All-Inkl is in read-only standby until the rollback window ends.
- Restore drill and rollback rehearsal succeeded and are documented.
- No domain or application-layer code changed (CI evidence).

## Open questions

- `TODO(decision)` Provider: Hetzner, IONOS, netcup or an EU PaaS? Self-hosted MySQL container or managed MySQL?
- `TODO(decision)` Provisioning tool: Ansible vs. Terraform + cloud-init.
- `TODO(decision)` Object storage provider and second-location backup target.
- `TODO(decision)` RPO/RTO targets and backup retention period (to be reviewed against contracts).
- `TODO(decision)` Maximum acceptable read-only window during cutover and length of the rollback window (default 30 days).
- `TODO(decision)` Redis or Doctrine as the Messenger transport for durability.
- `TODO(decision)` On-call setup and alert channel for a small team.
