# Runbook

> How to operate Workplace: deploy, roll back, run jobs, read logs and check health. Started in Step 00 and extended at every step (incident process and backups in Step 10). Server details (host, user, paths, credentials) are **never** written here; they live in GitHub environment secrets and the git-ignored `server.local.md` / `.env.deploy.local`.

## 1. Environments

| Stage | URL | Folder on the server | Deploy trigger |
| --- | --- | --- | --- |
| staging | `https://staging.workplace.ydevs.de` | `<base>/staging/current/public` | merge to `main` after CI is green |
| live | `https://workplace.ydevs.de` | `<base>/live/current/public` | tag `v*` + approval in the `live` environment |

`<base>` is `DEPLOY_BASE_PATH` (secret). Each stage has `releases/`, `shared/` (`.env.local`, `var/log`, `var/share`, `var/storage`) and the `current` symlink.

## 2. One-time server setup per stage

1. KAS: create the subdomain, select **PHP 8.5**, set the document root to `<base>/<stage>/current/public`, enable Let's Encrypt. For staging, enable **Verzeichnisschutz** at the stable `<base>/staging/` directory, outside the rotating `current` symlink. Use the same Basic Auth user/password for the staging URL cron and `CRON_HTTP_USER` / `CRON_HTTP_PASSWORD` in `shared/.env.local`.
2. KAS: create a MariaDB database and user for the stage.
3. KAS: authorise the Workplace deploy key (Ed25519, dedicated to this project) for SSH.
4. SSH: check the binaries: `/usr/bin/php85 -v` (8.5.x) and `/usr/bin/php85 /usr/bin/composer --version`.
5. SSH: create `<base>/<stage>/shared/.env.local` (mode 600):

   ```dotenv
   APP_ENV=prod
   APP_SECRET=<64 random hex chars>
   DEFAULT_URI=https://staging.workplace.ydevs.de
   DATABASE_URL="mysql://<user>:<password>@localhost:3306/<db>?charset=utf8mb4&serverVersion=10.11.19-MariaDB"
   HEALTH_READY_TOKEN=<random token>
   CRON_HTTP_USER=<random username, unique per stage>
   CRON_HTTP_PASSWORD=<random password, unique per stage>
   CRON_HTTP_TIME_LIMIT=20
   MAILER_DSN=smtp://<user>:<password>@<kas-smtp-host>:587
   MAILER_FROM="Workplace <noreply@<stage-host>>"   # a mailbox or alias that exists in KAS (SPF/DKIM of the domain)
   TRUSTED_PROXIES=127.0.0.1
   SENTRY_DSN=<project DSN from Sentry (EU)>
   SENTRY_ENVIRONMENT=staging   # or live
   MFA_ENCRYPTION_KEY=<php -r 'echo base64_encode(random_bytes(32));'>   # own key per stage; losing it disables every TOTP enrolment
   PRIVACY_EXPORT_KEY=<php -r 'echo base64_encode(random_bytes(32));'>   # own key per stage; encrypts subject exports for at most 7 days, a new key only makes open exports unreadable
   ```

6. KAS cron (every minute, or the shortest interval the tariff allows):

   Create an active URL cron for `https://<stage-host>/_internal/cron/tick`, select the shortest interval (one minute when available), and fill in the HTTP user/password from that stage's `shared/.env.local`. The endpoint accepts HTTPS GET requests with HTTP Basic Auth, returns `204` after a successful tick, hides invalid credentials with `404`, and caps the run at 50 seconds (configured to 20 seconds by default). The existing tick lock skips overlapping runs. Successful and failed ticks write a duration and exit code to the rotating `cron.log`; no credentials are logged. Do not put credentials in the URL.

7. GitHub: environment `staging` / `live` with the secrets `DEPLOY_SSH_KEY`, `KAS_KNOWN_HOSTS`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_BASE_PATH` and the variable `APP_URL`. For staging smoke tests, also set `STAGING_HTTP_USER` and `STAGING_HTTP_PASSWORD` to the Verzeichnisschutz credentials. Set `live` to require a reviewer. Set the repository variable `DEPLOY_ENABLED=true`.
8. External uptime monitor on `<url>/health` (1 minute) and on `<url>/health/ready` with the `X-Health-Token` header (5 minutes).

## 3. Deploy and roll back

- Staging also gets Storybook at `https://staging.workplace.ydevs.de/storybook/` (`deploy:storybook`, S02-O02). It uses the staging Verzeichnisschutz; it is never deployed to live.

| Action | Command |
| --- | --- |
| Deploy staging from your machine | `vendor/bin/dep deploy staging` (needs `.env.deploy.local`) |
| Deploy live | push a tag `vX.Y.Z` or run the `Deploy` workflow with stage `live` |
| Roll back | `vendor/bin/dep rollback <stage>`, then check `/health` |
| Roll back through GitHub Actions | Run the `Deploy` workflow manually, choose `rollback`, then select the stage |
| Unlock after a failed deploy | `vendor/bin/dep deploy:unlock <stage>` |
| List releases | `vendor/bin/dep releases <stage>` |

`deploy:check_env` stops a deploy when `shared/.env.local` is missing a required key or enables debug. Migrations must be backward-compatible for one release (expand, migrate, contract), so a rollback never needs a down-migration.

## 4. Jobs and cron

- `app:cron:tick` runs due scheduler tasks and consumes the `async` queue for up to 50 s. A lock prevents overlapping ticks. On All-Inkl URL cron, `/_internal/cron/tick` runs the same command with a 20 s default time limit and HTTP Basic Auth. Tick results are stored in `<base>/<stage>/shared/var/log/cron-*.log`.
- The scheduler sends a heartbeat every minute. `/health/ready` reports `heartbeat: false` when the last one is older than 180 s: cron, scheduler or queue is stuck.
- Domain events: `app:cron:tick` first relays pending rows of `outbox_message` (up to 200 per tick), then consumes the queue. Rows that keep failing stop after 10 attempts with `last_error` set: `SELECT HEX(id), type, attempts, last_error FROM outbox_message WHERE relayed_at IS NULL AND attempts >= 10;` Fix the cause, then reset `attempts` to 0. Relayed rows are purged after 7 days.
- Failed messages: `bin/console messenger:failed:show`, retry with `messenger:failed:retry`.
- Demo data (dev only): `ddev exec php bin/console app:demo:seed` creates "Muster Maschinenbau GmbH" with one user per role template; the command does not exist in production.
- `/health/ready` also reports `outbox` (false when a row is stuck at 10 attempts), `outboxPending`, `outboxOldestPendingSeconds` and `queueLagSeconds`.
- Sessions: PHP sessions are in `http_session` under the SHA-256 hash of the cookie value (garbage-collected by PHP, 1 % of requests, 24 h lifetime); sign-in records are in `identity_user_session` and are purged daily 30 days after they end. To sign out one account everywhere in an emergency, end its records: `UPDATE identity_user_session SET ended_at = UTC_TIMESTAMP(), end_reason = 'revoked' WHERE user_id = UNHEX(REPLACE('<user-uuid>', '-', '')) AND ended_at IS NULL;` The next request of each session returns 401.
- Rotate the MFA key: 1. set the old key as `MFA_ENCRYPTION_KEY_PREVIOUS` and a new random key as `MFA_ENCRYPTION_KEY` in `shared/.env.local`; 2. run `bin/console app:mfa:reencrypt`; 3. recovery codes cannot be re-hashed (their plain text is unknown), so keep the previous key until users have new codes, or ask them to regenerate them; 4. remove `MFA_ENCRYPTION_KEY_PREVIOUS`.
- MFA key: `MFA_ENCRYPTION_KEY` encrypts TOTP secrets and keys the recovery-code hashes. Back it up with the other stage secrets. If it is lost or must be replaced, every account has to enrol TOTP again: delete the rows of `identity_mfa_totp` and `identity_recovery_code`, set the new key, and tell the users. Ciphertexts carry the prefix `v2.<key ID>.`, so a key rotation re-encrypts instead (see the rotation steps above).
- Lockout from MFA (lost phone and no recovery code): there is no self-service bypass. After identity checks, an operator deletes the account's rows in `identity_mfa_totp` and `identity_recovery_code` (by `user_id`) and records the reason in the ticket; the user enrols again.
- Break-glass (read-only support access, product owner only): once, flag the operator account with `bin/console app:platform:operator --email=<address>` (the account needs confirmed TOTP). To start: `bin/console app:platform:break-glass --tenant=<slug> --operator=<address> --reason="<why, ≥ 10 characters>" --ticket=<ticket> --minutes=<1–60>`; the command asks for the TOTP code, informs the tenant owners and prints a one-time entry token. Open the app, get a CSRF token and send `POST /api/v1/auth/break-glass {"token": "<entry token>"}` (the screen follows in Step 02). The session can only read. End early with `bin/console app:platform:break-glass:end <grant-id>`; otherwise it ends at expiry. Both start and end are in the platform chain and the tenant chain.
- Audit: `bin/console app:audit:verify` checks every hash chain (add `--tenant=<slug>` or `--tenant=platform` for one chain). A broken chain names the first bad sequence: treat it as a security incident, keep a database copy, and do not "repair" rows. Entries older than 2 years are purged daily; the chain head keeps the last purged hash as anchor.
- Create a tenant (controlled set-up path, no self-service sign-up yet): `bin/console app:tenant:create "<company name>" --slug=<url-key> --owner=<e-mail address> --owner-name="<name>"`. The owner gets the `owner` role but no password: send them the tenant login URL `https://<host>/<slug>/login` and ask them to choose "Passwort vergessen?" to set the first password.
- Locked-out tenant owner: a forgotten password is reset by the owner through "Passwort vergessen?" (the link works for 30 minutes). Too many attempts are lifted by the rate limiter after the window shown in the message (at most 1 hour). Lost MFA: see "Lockout from MFA" above. A tenant without any working role manager gets one with `app:tenant:assign-role` (next bullet). Record every manual step in the support ticket.
- Permissions and roles: every deploy runs `app:permissions:sync`. A tenant without a role manager (for example created before roles existed) gets one with `bin/console app:tenant:assign-role --tenant=<slug> --email=<address> --role=owner`.
- Tenant security policy (session timeouts, breached-password check, MFA for admins): `bin/console app:tenant:security-policy --tenant=<slug>` shows it; add `--idle=`, `--absolute=`, `--breach-check=on|off` or `--mfa-for-admins=on|off` to change it.

## 5. Logs and errors

- Logs: `<base>/<stage>/shared/var/log/prod.log` (JSON, rotated daily, 14 files). Every line has `extra.request_id`.
- Users see a request ID in error messages. Search the log for it: `grep '<request-id>' prod.log`.
- Logs never contain passwords, tokens, e-mail addresses, IBANs or content (PII scrubbing processor).

## 6. Health

| Endpoint | Access | Meaning |
| --- | --- | --- |
| `/health` | public | the PHP application answers |
| `/health/ready` | header `X-Health-Token` | database, storage and heartbeat; `503` when degraded |

## 7. Monitoring

- **Uptime:** the scheduled check is stopped (ADR-0009); `uptime.yml` runs only by hand. Check `/health` after every deploy and at each step gate. An external EU uptime service is set up before live traffic (Step 10).
- **Errors:** Sentry (EU region), `prod` only. `SentryEventScrubber` removes query strings, headers, cookies, bodies, IP addresses, e-mail addresses and IBANs before sending. Send a test event with `bin/console sentry:test --env=prod` after changing the DSN.
