# ADR-0002 — Start on All-Inkl hosting, stay VPS-ready

- **Status:** Accepted (partly verified 2026-12-11; remaining items in Step 00)
- **Date:** 2026-12-11
- **Deciders:** Abdullatif Yeşil
- **Step:** S00

## Context

The project owner already has All-Inkl hosting and wants to start there with **MariaDB 10.11** (the engine the tariff provides) and PHP 8.5. The original spec (§7.2) assumed PostgreSQL, Redis, S3 and long-running workers. These are not available on typical shared hosting.

## Decision

1. **Phase 1 (Steps 00–12): All-Inkl.**
   - Database: **MariaDB 10.11** (production: 10.11.19). DDEV uses `mariadb:10.11`. Code targets the Doctrine `MariaDBPlatform` and must not rely on MySQL-8-only features such as `utf8mb4_0900_*` collations or functional JSON indexes. `FOR UPDATE SKIP LOCKED`, which the Messenger Doctrine transport uses, is supported. MariaDB 10.11 has **no native vector type**, so the PHP-similarity vector adapter applies.
   - Jobs: Symfony Messenger **Doctrine transport**, consumed by a cron tick (`messenger:consume --time-limit=50 --memory-limit=128M`) every minute, or at the shortest interval the tariff allows.
   - Live updates: smart polling behind a `RealtimePublisher` port.
   - Files: local Flysystem adapter outside the web root.
   - Cache, locks and rate limiter: filesystem/PDO adapters.
   - Search: MySQL FULLTEXT. Vectors: MySQL table + PHP similarity, prefiltered by tenant and permissions.
   - External (customer) uploads stay disabled until a malware scanner exists.
2. **Secrets.** Use ignored `.env.local` files as the runtime secret source: a local file for DDEV and `<base>/<stage>/shared/.env.local` (mode 600, outside the document root) on All-Inkl. GitHub Environment secrets hold deployment credentials only. Do not enable the Symfony secrets vault for these environments; it adds a second secret mechanism without improving protection when the host still needs the decryption key. Feature-specific encryption keys remain environment secrets, with rotation documented by the feature that introduces them. Revisit this decision if hosting moves to a managed secret store.
3. **Phase 2 (Step 13): migrate to a German VPS** with Redis, workers, Mercure, S3-compatible storage and ClamAV. Only adapters change; no domain code changes.
4. **Migration triggers.** Pull Step 13 earlier if any of these occur: queue lag > 2 min at p95, messaging needs real-time, hosting CPU/time limits are hit, an external upload is needed, or a pilot customer requires it.

## Verification checklist (Step 00)

> Account-specific values (server hostname, IP, KAS account ID, absolute home path, SSH user) are **not** recorded here. They live in the GitHub `staging` and `live` environment secrets and in the local, git-ignored `.env.deploy.local`. Never paste KAS session links (`?l=…`) anywhere.

- [x] All-Inkl tariff supports **SSH** access (confirmed by the product owner on 2026-12-11). Set up key-based login for a deploy key; no password auth in CI.
- [x] PHP **8.5** is offered by the tariff (KAS PHP version selector: 5.6 … 8.5). Select 8.5 for the domain and subdomain.
- [x] **PHP 8.5 CLI** binary path over SSH confirmed: `/usr/bin/php85` reports PHP 8.5.13; `/usr/bin/composer` reports Composer 2.11.3 (2026-12-13).
- [x] **Cron type:** URL call with HTTP Basic Auth, because KAS Cronjobs invokes URLs. `/_internal/cron/tick` requires HTTPS, compares dedicated stage credentials in constant time, returns no command output, and caps each run at 50 s (default 20 s). The existing lock prevents overlapping ticks.
- [x] Shortest cron interval: **one minute** (the KAS form offers a minutely interval).
- [x] Database engine and version: **MariaDB 10.11.19**. DDEV: `database: {type: mariadb, version: "10.11"}`.
- [x] Disk quota: the owner reported 25.894 / 50.000 GB used on 2026-12-13 (24.106 GB free). Keep ≥ 5 GB headroom and monitor disk usage.
- [x] Deployment pattern: **Deployer 8 + GitHub Actions**. The staging Actions pipeline deployed release 7 from commit `009153a`, passed the HTTP smoke test, rolled back to release 6, and passed the post-rollback smoke test (2026-12-14; runs `49187606914` and `49187862905`). See [architecture-overview §7](../architecture-overview.md#7-deployment-phase-1).
- [ ] `max_execution_time`, `memory_limit`, `upload_max_filesize` and `post_max_size` (PHP-FPM). CLI reports `0`, `512M`, `512M`, `512M`. **Moved to Step 04 (S04-O06)** by product-owner decision on 2026-12-14.
- [x] The document root can point to `current/public` (symlink) for atomic deploys. Staging currently serves release 6 through `current/public`; release 7 was deployed and rolled back through GitHub Actions. The live root is configured to `/live/current/public` and awaits its first release.
- [x] PHP CLI extensions: `intl`, `pdo_mysql`, `sodium`, `gd`, `imagick`, `zip`, `opcache`, `mbstring` are loaded. `gd` is available; Imagick emits an ImageMagick version mismatch warning during CLI startup.
- [ ] Output buffering and proxy behaviour: SSE/streaming possible? **Moved to Step 07 (S07-O07).**
- [x] Let's Encrypt TLS for `staging.workplace.ydevs.de`. The certificate was verified on 2026-12-13.
- [x] Let's Encrypt TLS for `workplace.ydevs.de`: certificate issued by Let's Encrypt (YE1) for `workplace.ydevs.de`, valid until 2027-03-11, checked externally on 2026-12-15. The live app is deployed in Step 10.
- [ ] SMTP limits (mails per hour) recorded. Notification digests respect them. **Moved to Step 01 (S01-O05), then to Step 04 (S04-O07) on 2026-12-17.**

Error tracking: Sentry EU (decision 2026-12-14). `SENTRY_DSN` and `SENTRY_ENVIRONMENT` are set per stage in `shared/.env.local`.

Runtime secrets use the ignored `shared/.env.local` file with mode 600. The Symfony secrets vault is not used for All-Inkl deployment; see decision 2 above.

## Consequences

- Positive: zero extra hosting cost at the start and a familiar provider.
- Negative: no true real-time, limited background throughput, and no malware scanning in phase 1. All are mitigated by ports and adapters and by the migration triggers.
