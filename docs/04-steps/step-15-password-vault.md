# Step 15 — Team password vault (zero-knowledge)

> **Goal:** Employees store and share project and service credentials (for example the Facebook API login of a marketing project) in collections that their groups can access, with end-to-end encryption so that neither the server nor the platform operator can read any secret.
> **Why now:** The VPS (Step 13) gives a controlled delivery environment; groups, roles and MFA are stable; SSO (Step 14) makes a separate vault passphrase the clear design choice. Companies replace spreadsheets of passwords before they adopt the business modules that need those credentials.
> **Prerequisites:** Steps 00–14 ✅ · Master check passed
> **Modules touched:** Vault (new, `src/Vault` + `frontend/src/features/vault`), Identity (step-up, passkeys), Organisation (groups, departments, roles, membership events), Notification, Audit, Search (excluded), AI (explicitly excluded), Tenant (entitlement `vault`)
> **Ideas included:** I-73 (team password vault with group access) · I-74 (credential hygiene: generator, breach check, rotation reminders)
> **Module spec:** [05-modules/password-vault.md](../05-modules/password-vault.md) (written at kickoff) · Decision: [ADR-0007](../02-architecture/adr/0007-zero-knowledge-password-vault.md)

---

## Scope

**In scope**

- Vault setup per user (vault passphrase, key pair) and per tenant (recovery key pair and printable recovery kit)
- Collections with access for users and groups (departments, teams, roles) and the rights `view`, `use`, `edit`, `manage`
- Item types: login (user name, password, URL, TOTP seed), API credential (key, secret, endpoint), secure note, Wi-Fi, file attachment (encrypted, ≤ 10 MB)
- Client-side encryption, key grants for new members, revocation with rotation workflow
- Reveal, copy (clipboard auto-clear), TOTP code display, password generator, breach check with k-anonymity, rotation reminders
- Metadata audit ("who revealed what, when") and access reports
- Organisation recovery with two-person approval

**Out of scope (deferred)**

- Browser extension with autofill, desktop/mobile apps → backlog (after pilot feedback)
- Unlock with passkey (WebAuthn PRF) → Step 28 together with passkeys, if browser support is sufficient
- Secure one-time share links to external people → backlog
- Import from Bitwarden/1Password/KeePass CSV → included only as CSV import of logins (S15-F09); other formats backlog
- Personal (non-company) vaults → not planned (company tool only)

## Deliverables

1. `src/Vault` (server: ciphertext storage, collections, memberships, key grants, audit) and `frontend/src/features/vault` (all cryptography in the browser).
2. Vault UI: unlock, collections, items, sharing, access report, recovery.
3. Threat model document `docs/05-modules/password-vault-threat-model.md`.
4. External cryptographic review and penetration test reports referenced in the gate report.
5. User guide "Passwörter sicher teilen" (de + en) and the recovery runbook.

---

## Checklist

### P — Product & spec

- [ ] S15-P01 Module spec [password-vault.md](../05-modules/password-vault.md) written and reviewed (personas employee, team lead, tenant owner, auditor; user stories, acceptance criteria, permissions, data, retention, risks).
- [ ] S15-P02 Threat model written (STRIDE): compromised server, database leak, malicious platform operator, malicious tenant admin, removed employee, stolen laptop, XSS, supply-chain attack on the vault bundle; each threat mapped to a control and a test.
- [ ] S15-P03 Exact crypto parameters fixed in the spec: libsodium build and version, Argon2id parameters (memory ≥ 64 MiB, ops, salt length), XChaCha20-Poly1305 for items, X25519 sealed boxes for key wrapping, key and nonce sizes, versioned envelope format (`v1`).
- [ ] S15-P04 Passphrase policy: minimum 14 characters or 4 words, strength meter, no reuse of the login password (checked client-side by comparing a derived value, never sent), clear warning that a lost passphrase without recovery cannot be restored by support.
- [ ] S15-P05 Recovery policy: who holds the recovery kit (tenant owner), two-person approval for recovery, storage advice (printed, sealed, safe), rotation of the recovery key when an owner leaves.
- [ ] S15-P06 Works council information sheet: the vault stores company credentials, not personal data about employees; metadata audit (who revealed which item) is visible only to collection managers and auditors, for security purposes, never for performance evaluation (G17) (to be reviewed).
- [ ] S15-P07 External cryptographic review booked; scope and reviewer recorded.
- [ ] S15-P08 Glossary entries: vault, vault passphrase, collection, item, key grant, recovery kit, reveal, rotation.

### B — Backend

- [ ] S15-B01 Entities `VaultAccount` (user, public key, encrypted private key, KDF parameters and salt, key fingerprint, state), `TenantRecoveryKey` (public key, fingerprint, created by, state), `Collection` (tenant, encrypted name, owner), `CollectionMember` (user or group, right), `CollectionKeyWrap` (collection, recipient user or recovery key, key version, sealed key), `VaultItem` (collection, type, key version, ciphertext envelope, revision, timestamps), `KeyGrantRequest`, `VaultAuditEvent` — all `TenantOwned`, UUIDv7.
- [ ] S15-B02 The server stores only ciphertext envelopes and public keys; there is no column, cache entry or log field that can contain plaintext secrets or private keys (enforced by a schema test listing allowed column types per vault table).
- [ ] S15-B03 Permissions: `vault.use` (have a vault), `vault.collection.create`, `vault.recovery.manage` (tenant owner), `vault.recovery.approve` (second admin), `vault.audit.view`; per-collection rights `view`, `use`, `edit`, `manage` are checked by a voter on every request.
- [ ] S15-B04 API: `POST /api/v1/vault/account` (enrol), `GET /api/v1/vault/account` (encrypted private key + KDF params after step-up), `GET/POST /api/v1/vault/collections`, `GET/PATCH/DELETE …/{id}`, `GET/POST/PATCH/DELETE …/{id}/members`, `GET/POST /api/v1/vault/collections/{id}/items`, `GET/PUT/DELETE /api/v1/vault/items/{id}` (optimistic locking with `revision`).
- [ ] S15-B05 Key grants: when a user gains access (direct or through a group), a `KeyGrantRequest` is created; `GET /api/v1/vault/key-grants/pending` lists requests the current user can fulfil (right `manage`); `POST …/{id}/fulfil` stores the sealed key; the server validates that the recipient fingerprint is confirmed.
- [ ] S15-B06 Group sync: listeners on `MembershipDeactivated`, group/department/role membership changes create key grant requests or remove access; removal stops ciphertext delivery immediately and creates a rotation task.
- [ ] S15-B07 Rotation workflow: `POST /api/v1/vault/collections/{id}/rotate` accepts a new key version with re-encrypted items and new wraps in one transaction; older versions are deleted after success.
- [ ] S15-B08 Recovery: `POST /api/v1/vault/recovery/requests` (user or admin), approval by owner + second admin, then the owner's client unwraps with the recovery kit and re-wraps for the user's new key; every step audited; the server never sees the recovery private key.
- [ ] S15-B09 Metadata audit API: `GET /api/v1/vault/items/{id}/activity` and `GET /api/v1/vault/collections/{id}/access-report` (who can access, via which group, last reveal); events `revealed`, `copied`, `totp_viewed`, `edited`, `shared`, `exported` are posted by the client and stored with server time.
- [ ] S15-B10 Step-up: opening the vault after 15 minutes of inactivity (configurable) or on a new device requires re-authentication of the Workplace session (password/MFA/SSO) **and** the vault passphrase.
- [ ] S15-B11 Rate limits on account fetch (encrypted private key) and grant endpoints to slow offline guessing setups; repeated failed unlocks reported by the client are rate-limited and alerted to the user.
- [ ] S15-B12 Encrypted file attachments up to 10 MB stored through Flysystem (S3, Step 13) as ciphertext, with ClamAV skipped (content is encrypted) and the file type restricted client-side.
- [ ] S15-B13 Retention: deleted items in a 30-day trash (ciphertext), then hard delete; audit events kept 2 years (to be reviewed); vault data excluded from GDPR exports of the employee (company data), but audit events about the employee included.
- [ ] S15-B14 Entitlement `vault`; disabled tenants return 404; the Search module never indexes vault data and the AI gateway refuses any vault source type (test).

### F — Frontend & design

- [ ] S15-F01 Crypto module `features/vault/crypto` wrapping libsodium (WASM) with a typed API (`deriveUnlockKey`, `generateKeyPair`, `sealKey`, `openKey`, `encryptItem`, `decryptItem`); no other code imports libsodium directly (lint rule).
- [ ] S15-F02 Enrolment flow: explain zero-knowledge in plain German, choose passphrase with strength meter, confirm, show the public key fingerprint; tenant owner flow additionally creates the recovery kit (PDF + text) and requires confirming that it was stored.
- [ ] S15-F03 Unlock screen with passphrase, clear error states, lock button, auto-lock after inactivity and on tab close; decrypted data only in memory (never in `localStorage`, `IndexedDB` or service-worker caches).
- [ ] S15-F04 Collections list and detail with members, rights and item count; five states; "Zugriff anfordern" for users who see a collection name shared with their group but lack a key yet ("Wartet auf Freigabe").
- [ ] S15-F05 Item view: masked fields, "Anzeigen" (reveal, audited), "Kopieren" (clipboard cleared after 30 s where the browser allows), TOTP code with countdown, open URL; edit with revision conflict handling.
- [ ] S15-F06 Sharing dialog with AudiencePicker (users, groups, departments, roles) and rights; pending key grants shown to managers with a one-click "Freigeben" that wraps keys locally.
- [ ] S15-F07 Password generator (length, character sets, words), breach check via HIBP k-anonymity from the browser (only the first 5 SHA-1 hex characters leave the device), weak/reused password warnings computed client-side.
- [ ] S15-F08 Rotation reminders and the "Rotation nötig" list after a member was removed; access report page per collection.
- [ ] S15-F09 CSV import of logins (client-side parsing and encryption; the file never leaves the browser) and encrypted export for managers (audited).
- [ ] S15-F10 Vault pages load a separate bundle; strict CSP without third-party origins, SRI hashes, no analytics/feedback/AI widgets; the build publishes the vault bundle hash.
- [ ] S15-F11 All strings `vault.*` in de + en; WCAG 2.2 AA (masked fields announced correctly, copy confirmation in a live region); mobile 360 px.

### A — AI

- [ ] S15-A01 The AI layer has **no** access to the vault: no RAG source, no tool, no prompt context; the AI gateway rejects `source_type=vault` (test, golden rule G18).
- [ ] S15-A02 The AI assistant answers questions like "Wo finde ich das Facebook-Passwort?" only with a link to the vault and the collection name **if** the user can see that collection name, never with content.

### S — Security & privacy

- [ ] S15-S01 Cross-tenant tests (404) for accounts, collections, members, items, grants, recovery requests and audit events.
- [ ] S15-S02 Permission tests (403) for every collection right and admin endpoint; a tenant admin without collection membership cannot read items (only ciphertext would exist, but even that is not delivered).
- [ ] S15-S03 Plaintext canary test: the E2E suite stores a unique canary secret; afterwards the database dump, all log files, error tracking events and HTTP access logs are scanned and must not contain it.
- [ ] S15-S04 Server cannot decrypt: a test with full database and server-side secrets proves that no item can be decrypted without a user passphrase or the recovery kit.
- [ ] S15-S05 Key substitution test: a changed public key blocks new grants until the fingerprint is re-confirmed; the change is audited and notified to the user and collection managers.
- [ ] S15-S06 Revocation test: a removed member receives 404 for the collection immediately; the rotation workflow re-encrypts all items with a new key version.
- [ ] S15-S07 XSS hardening: item fields are rendered as text only; CSP violation reports monitored; dependency audit for the vault bundle is a hard gate.
- [ ] S15-S08 Audit events: account enrolled/reset, collection created/shared/unshared/deleted, item created/edited/deleted/revealed/copied/exported, key grant fulfilled, rotation completed, recovery requested/approved/executed, recovery key rotated.
- [ ] S15-S09 External cryptographic review and penetration test completed; all findings of severity medium or higher fixed before the gate.

### T — Tests

- [ ] S15-T01 Crypto known-answer tests (libsodium vectors) and round-trip tests for every envelope version; property tests for wrap/unwrap.
- [ ] S15-T02 Unit tests for rights evaluation, group sync, grant creation and rotation state machine.
- [ ] S15-T03 API tests for every endpoint: success, 422, 401, 403, cross-tenant 404, revision conflict 409.
- [ ] S15-T04 Playwright E2E `@step-15`: owner enrols and stores the recovery kit → creates collection "Marketing – Social Media" → shares with group Marketing → member enrols → manager approves the pending grant → member reveals the Facebook API secret → member removed → access gone → rotation completed → recovery of a forgotten passphrase with two-person approval.
- [ ] S15-T05 Performance: unlock (Argon2id) ≤ 2 s on a mid-range laptop and ≤ 4 s on a mid-range phone; decrypting a collection of 500 items ≤ 500 ms.

### O — Ops & DevOps

- [ ] S15-O01 Backup and restore test of vault tables and encrypted files; restored data decrypts with test accounts.
- [ ] S15-O02 Monitoring of CSP reports, unusual reveal volumes (aggregated alert to the tenant owner, not individual scoring) and failed unlock bursts.
- [ ] S15-O03 Published vault bundle hash per release in the CHANGELOG and the trust page (Step 29).

### D — Docs

- [ ] S15-D01 Module spec, threat model, [module map](../02-architecture/module-map.md), glossary, OpenAPI and CHANGELOG updated; ADR-0007 completed with the final parameters.
- [ ] S15-D02 User guide "Passwörter sicher teilen" and admin guide "Wiederherstellung" (de + en) in plain language.
- [ ] S15-D03 [PROGRESS.md](./PROGRESS.md) updated and the gate report written with the crypto review summary.

---

## R — Regression checks

- [ ] S15-R01 The plaintext canary never appears in the database, logs, error tracking or access logs.
- [ ] S15-R02 A user without collection access receives 404 for the collection and its items.
- [ ] S15-R03 Removing a member revokes access immediately and creates a rotation task.
- [ ] S15-R04 New group members get access only after a key grant by a manager; the server cannot complete a grant alone.
- [ ] S15-R05 Unlock requires the vault passphrase; the server never receives it (network capture test).
- [ ] S15-R06 Public key changes block grants until re-confirmed.
- [ ] S15-R07 Recovery requires the recovery kit and two approvals.
- [ ] S15-R08 The AI gateway and search never return vault data.
- [ ] S15-R09 Every reveal, copy and export creates an audit event.

## Demo script

1. Tenant owner enables the vault, sets a passphrase, prints the recovery kit.
2. Creates collection "Projekt Alpha – APIs", adds item "Facebook API" (App-ID, App-Secret, Token), shares with group "Marketing" with right `use`.
3. Marketing employee unlocks the vault → sees "Wartet auf Freigabe" → manager clicks "Freigeben" → employee copies the secret (no reveal right) → audit shows "kopiert".
4. Show the database row: only ciphertext.
5. Remove the employee from Marketing → access gone → "Rotation nötig" → rotate the secret.
6. Another employee forgot the passphrase → recovery request → owner + second admin approve → access restored.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- Plaintext canary and "server cannot decrypt" tests pass.
- External cryptographic review and penetration test: no open finding of medium or higher.
- The [master check](./master-check.md) passed.

## Open questions

- `TODO(decision)` Default auto-lock time (15 min proposed) and whether tenants may change it.
- `TODO(decision)` Should the `use` right (copy without reveal) be the default for shared collections?
- `TODO(decision)` Reviewer for the cryptographic review and budget.
- `TODO(decision)` Browser extension with autofill: build, or integrate an existing open-source client later?
