# ADR-0007 — Team password vault with zero-knowledge encryption

- **Status:** Accepted (cryptographic review required before release)
- **Date:** 2026-12-13
- **Deciders:** Abdullatif Yeşil
- **Step:** S15

## Context

Companies keep credentials for projects and services: social media and API logins (for example Facebook API), hosting panels, customer systems, Wi-Fi passwords. Today they sit in spreadsheets or chats. Employees should see the credentials that their **group** needs, and nothing else.

A breach of the Workplace server, a database dump, a rogue platform operator or a compromised admin account must **not** reveal any stored secret.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Server-side encryption (key on the server) | Simple, server-side search and recovery | Server compromise or an insider reveals all secrets |
| **Zero-knowledge (end-to-end) encryption in the browser** | Server stores only ciphertext; matches Bitwarden/1Password model | Key management, sharing and recovery are harder; trust in the delivered JavaScript |
| Integrate an external vault (Bitwarden, 1Password, HashiCorp Vault) | Proven products | Second tool and login; no group model from Workplace; licence costs |

## Decision

1. **Zero-knowledge.** Secrets are encrypted and decrypted only in the browser. The server never receives plaintext secrets or any key that can decrypt them.
2. **Crypto primitives** (libsodium via a maintained WebAssembly build, no hand-written crypto):
   - Vault unlock key: derived from a **vault passphrase** with Argon2id (parameters fixed in the module spec, at least 64 MiB memory). The vault passphrase is separate from the login password, because users can also sign in with SSO or a passkey. Optional later: unlock with a passkey using the WebAuthn PRF extension.
   - Each user has an X25519 key pair. The private key is stored encrypted with the unlock key (XChaCha20-Poly1305).
   - Each **collection** (for example "Marketing – Social Media" or "Project Alpha") has a random 256-bit collection key. It is encrypted ("wrapped") for every member's public key (`crypto_box_seal`).
   - Each **item** (login, API key, note, TOTP seed, file) is encrypted with its collection key, including the name, URL and notes. Only an opaque ID, the collection ID, the type, timestamps and the ciphertext are stored in plaintext.
3. **Access by group.** Collection membership is granted to users or to Workplace groups (departments, teams, roles) with the rights `view`, `use` (copy without reveal), `edit` and `manage`. When a new person joins a granted group, the server queues a **key grant**; a member with `manage` (or the admin's client) wraps the collection key for the new member the next time they are online. The server can never complete a grant alone.
4. **Revocation.** Removing a member stops delivery of ciphertext at once. Because the person may have seen secrets, the UI lists the affected items and asks for rotation; the collection key is rotated and the items are re-encrypted by the client.
5. **Organisation recovery.** Each tenant has a recovery key pair. The private key is generated in the browser of the tenant owner, shown once as a printable recovery kit, and never stored on the server. Every collection key is also wrapped for the recovery public key, so a lost passphrase can be recovered by the owner with the kit. Recovery is a two-person action (owner + second admin) and fully audited.
6. **Public key trust.** The server could swap a public key to read future grants. Mitigation: public key fingerprints are shown to users and admins, every key change is audited and requires re-verification, and grants to a changed key are blocked until it is confirmed.
7. **Delivery trust.** Vault routes use a strict CSP without third-party scripts, Subresource Integrity for the vault bundle, a separate code-split bundle with a published build hash, and no AI, analytics or support widgets on vault pages. A browser extension or desktop app may follow later.
8. **AI and search.** The AI layer never has access to vault data (golden rule G18). Search runs on the client after decryption.
9. **Metadata audit.** The server logs who opened, revealed, copied, edited or shared which item ID (never the content), so a company can answer "who saw the Facebook API password?".
10. **Hosting:** after the VPS migration (Step 13), with an external cryptographic review and penetration test before the first customer uses it.

## Consequences

- Positive: a company-wide credential store with group access that stays safe even if the server is compromised.
- Negative: forgotten passphrases without a recovery kit mean data loss; onboarding of new members needs an online key holder; server-side search and "AI help" for secrets are impossible by design.
- Follow-up: module spec with exact parameters, threat model document, recovery runbook, user guide in plain German.

## Verification

Crypto unit tests with known-answer vectors, an automated test that the database and all logs contain no plaintext test secret after a full E2E run, a test that the server cannot decrypt (no key material in any server-side table), and an external cryptographic review recorded in the Step 15 gate report.
