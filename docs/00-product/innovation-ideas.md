# Innovation Ideas — beyond the original spec

> This is a proposal backlog that extends [WORKPLACE_PRODUCT_SPEC.md](./WORKPLACE_PRODUCT_SPEC.md). Step references are possible destinations, not commitments or validated priorities. Product direction and prioritisation follow [product-strategy.md](./product-strategy.md); an idea enters delivery only after discovery, scope, dependency and risk review at the step kickoff.
>
> Legend: ⭐ = strong differentiator for the DACH SMB market · ⚖️ = legal/compliance relevance (needs review) · 🤖 = AI-powered

---

## 1. Frontline-first workplace (the biggest gap in the market)

Most workplace tools assume everyone has a laptop and a company email. German manufacturing, logistics and service companies have **many employees without either**.

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-01 ⭐ | **Accounts without email** | Employees can be invited via SMS or a printed QR code with a one-time code and sign in with personnel number + password (see I-72) or a passkey. Admins can print onboarding QR cards with a one-time start password. A PIN is used only on shared kiosk terminals (I-02). | 03 |
| I-02 ⭐ | **Kiosk / terminal mode** | A shared tablet at the factory entrance: clock in/out with badge (NFC/QR) + PIN, read the announcements of the day, acknowledge safety instructions, and see the shift plan. Large touch targets, auto logout after 30 s. | 21 |
| I-03 ⭐🤖 | **Automatic multilingual content** | Announcements, instructions and courses are auto-translated into the reader's language (Turkish, Polish, Romanian, Arabic, Ukrainian, Russian, English…). Each translation is labelled "AI-übersetzt", the original is one tap away, and the author can lock reviewed translations. | 05 |
| I-04 🤖 | **Read aloud** | Text-to-speech for announcements and lessons (accessibility, low literacy, noisy environments with headphones). | 08 |
| I-05 | **Offline-capable PWA** | Install on the phone. Clock-in, read cached announcements and fill in forms work offline and sync later (with conflict rules). | 18 |
| I-06 | **Simple language mode** | An AI-generated "Leichte Sprache" / plain-language version of important announcements, reviewed by the author. | 05 |

## 2. German compliance as a product feature ⚖️

DACH companies must fulfil many obligations that are usually handled in Excel. Turning them into guided workflows is a strong reason to buy.

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-10 ⭐⚖️ | **Unterweisungen (safety instructions)** | Recurring mandatory instructions (Arbeitsschutz §12 ArbSchG, DGUV, fire safety, data protection, IT security) with a yearly recurrence, signature/acknowledgement, a proof archive, and auto-assignment by role, location or department. Includes an audit-ready PDF evidence export. | 08 |
| I-11 ⭐⚖️ | **Qualification & certificate tracking** | Forklift licence, first aider, fire warden, crane operator, G25 medical-check *validity date only*. Expiry reminders at 90/30/7 days, a team matrix and a link to training. | 08 → 22 |
| I-12 ⭐⚖️ | **Whistleblower channel (HinSchG)** | Companies with 50+ employees in Germany must run an internal reporting channel. Anonymous reports with a secure mailbox (case code + password), deadline tracking (7-day acknowledgement, 3-month feedback), a restricted case handler role, and no IP logging. | 24 |
| I-13 ⚖️ | **Arbeitszeiterfassung** | Working-time capture that follows German requirements (break rules §4 ArbZG, maximum daily hours warnings, rest periods), with a correction trail and an export. Legal rules are configurable and reviewed. | 18 |
| I-14 ⚖️ | **E-invoicing (XRechnung / ZUGFeRD)** | Receive and issue structured e-invoices with validation (KoSIT validator) for the German B2B e-invoice obligation. | 25 |
| I-15 ⚖️ | **Works council information sheets** | Auto-generated "Information for the works council" per enabled module: which data, which purpose, who has access, retention. This speeds up the Betriebsvereinbarung. | 03 → every module |
| I-16 ⚖️ | **GDPR self-service** | The employee sees "My data" (what is stored, why, for how long) and can export it. Admins handle access/deletion requests with deadlines. | 10 |
| I-17 ⚖️ | **Policy acknowledgement with versioning** | "I have read and understood" with version diffs ("what changed since you last confirmed"). | 06 |

## 3. AI that actually saves time 🤖

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-20 ⭐🤖 | **"Mein Tag" daily briefing** | Every morning: what's new, what's due, which approvals wait, today's shift, room and desk. One paragraph, fully sourced and linked, generated only from records the user can access. | 07 |
| I-21 ⭐🤖 | **Knowledge-gap radar** | Questions the AI couldn't answer (no source) are clustered anonymously (k ≥ 5) and shown to knowledge owners: "12 people asked about parental leave — no document found." One click to draft the missing document. | 07 |
| I-22 🤖 | **Course from document** | Turn a PDF work instruction into a short lesson + 5 quiz questions. The trainer reviews and publishes. | 08 |
| I-23 🤖 | **Ticket co-pilot** | Summarise long threads, detect duplicates, suggest category and priority, draft a reply from the knowledge base and suggest a time booking. The agent always confirms. | 16 |
| I-24 🤖 | **Meeting notes → tasks** | Paste or upload notes (later: transcription). The AI extracts decisions and tasks with owners as *proposals*. | 12 |
| I-25 🤖 | **Smart search everywhere** | Natural-language search: "Wer ist für Gabelstapler-Schulungen zuständig?" returns the person, document and course. | 07 |
| I-26 🤖 | **Receipt OCR** | Photo of a receipt → expense draft with amount, VAT and date. | 26 |
| I-27 🤖 | **Admin copilot** | "Lege eine Abteilung Logistik in Werk 2 an und lade diese 5 Personen ein" → the AI drafts a batch of actions, and the admin reviews and confirms. | 28 |
| I-28 🤖 | **Writing assistant** | Improve tone, shorten, make it friendlier, translate. Available in every rich-text editor, with a diff view before accepting. | 05 |
| I-29 🤖 | **Personal AI memory (opt-in)** | The user can save preferences ("Ich arbeite in Werk 2, Schicht B") that the assistant uses. It is visible, editable and deletable. | 07 |

## 4. Connected workflows (the "one platform" promise)

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-30 ⭐ | **Unified Inbox** | Every "needs you" item from every module in one keyboard-driven triage list. | 04 |
| I-31 | **Universal "Create" button** | One `+` menu for all creatable items across enabled modules, also available in `⌘K`. | 04 |
| I-32 ⭐ | **No-code automations** | "When a new employee starts in department X → assign onboarding course, book a desk for day 1, create IT ticket." Trigger → condition → action, with templates. | 27 |
| I-33 | **Forms builder** | Custom request forms (e.g. "Werkzeug bestellen") with approvals and routing, without a developer. | 27 |
| I-34 | **Approval engine** | One reusable approval flow (single, sequential, parallel, delegation, out-of-office substitution) used by leave, time corrections, expenses and offers. | 16 (built), reused after |
| I-35 | **Time-to-invoice** | Approved ticket and project hours → draft invoice lines → e-invoice. | 25 |
| I-36 | **Onboarding journeys** | A timeline for a new hire (before day 1, week 1, month 1, month 3) with tasks for HR, IT, the manager and a buddy. | 22 |
| I-37 | **Offboarding with access checklist** | Revoke access, collect equipment, prepare the certificate, run an exit survey. | 22 |

## 5. Culture & engagement (privacy-respecting)

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-40 | **Kudos / recognition wall** | Thank colleagues publicly with company values as tags. No points race, no leaderboards by default. | 24 |
| I-41 | **Ideas management (Betriebliches Vorschlagswesen)** | Submit improvement ideas, evaluation workflow, optional reward and status transparency. | 24 |
| I-42 | **Pulse surveys** | Short anonymous surveys, results only for groups of at least 5 people, plus an action-plan follow-up. | 12 |
| I-43 | **Birthdays & anniversaries (opt-in)** | Only if the employee opts in. | 04 |
| I-44 | **People directory & org chart** | Interactive org chart, skills ("Wer spricht Polnisch?", "Wer kann SAP?") and reachability status. | 04 |
| I-45 | **Internal job market** | Internal vacancies, project staffing and mentoring matches. | 23 |

## 6. Workplace & facilities

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-50 | **Interactive floor plans** | Upload the floor plan, draw desks and rooms, and book by clicking. Includes amenities (monitor, height-adjustable) and accessibility filters. | 20 |
| I-51 | **Parking & e-charging spots** | Bookable like desks, with fair-use rules. | 20 |
| I-52 | **Visitor management** | Pre-register visitors, digital check-in at the kiosk, NDA/safety-instruction acknowledgement and host notification. | 20 |
| I-53 | **Equipment & IT asset lending** | Laptops, tools, vehicles: who has what, handover protocol, return reminders. Connects to offboarding. | 20 → 22 |
| I-54 | **Canteen menu & ordering (optional)** | Weekly menu, pre-order and allergen info. A simple module or integration. | Backlog |
| I-55 | **Fleet / pool cars** | Book pool vehicles, driver's licence check reminders (date only). | Backlog |

## 7. Platform & business

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-60 ⭐ | **15-minute onboarding wizard** | A new tenant answers 6 questions (industry, size, locations, modules). Workplace preconfigures departments, roles, holiday calendars by Bundesland, starter policies (templates, marked "Vorlage") and demo content. | 03 → 29 |
| I-61 | **Template gallery** | Templates for announcements, courses, policies, ticket forms and automations, shareable across tenants (curated by the platform). | 29 |
| I-62 | **Customer portal white-label** | The customer portal uses the tenant's branding and a custom domain. | 29 |
| I-63 | **Public API + webhooks + Zapier/Make/n8n connectors** | Integrations without custom development. | 28 |
| I-64 | **DATEV & lexoffice/sevDesk exports** | Accounting and payroll preparation exports (not payroll itself). | 28 |
| I-65 | **Microsoft 365 / Google Workspace** | SSO, calendar sync, Teams/Outlook notifications and file pickers. | 28 |
| I-66 | **Status page & transparency centre** | Uptime, sub-processor list, security overview and a "Trust Center" for sales. | 29 |
| I-67 | **Usage-based AI packages** | AI credits per plan, transparent usage dashboard for tenant admins. | 29 |

## 8. Identity & secrets

| # | Idea | Detail | Step |
| --- | --- | --- | --- |
| I-70 ⭐ | **Workplace SSO for company apps** | Workplace is the identity provider (OIDC, SAML) for the company's other apps, e.g. WordPress: "Mit Workplace anmelden", MFA once, access by group, and one deactivation ends access everywhere ([ADR-0006](../02-architecture/adr/0006-workplace-identity-provider.md)). | 14 |
| I-71 | **App Launcher** | All connected apps and admin-defined bookmarks on "Mein Tag" and in `⌘K`, filtered by the user's access. | 14 |
| I-72 | **One login field: e-mail or personnel number** | The same login form accepts an e-mail address or a personnel number + password. Personnel numbers resolve inside the tenant of the login URL `/{tenantSlug}/login`. | 01 → 03 |
| I-73 ⭐ | **Team password vault** | Project and service credentials (e.g. Facebook API keys, hosting panels) in collections shared by group, with zero-knowledge encryption, recovery kit and "who revealed what" audit ([ADR-0007](../02-architecture/adr/0007-zero-knowledge-password-vault.md)). | 15 |
| I-74 | **Credential hygiene** | Password generator, breach check (k-anonymity), reuse and weakness warnings, rotation reminders when someone leaves a group. | 15 |

---

## Explicitly rejected ideas (and why)

| Idea | Reason |
| --- | --- |
| Employee productivity scores / activity tracking | Golden rule G17; legally and ethically unacceptable in DACH; destroys trust. |
| AI candidate ranking or automatic rejection | Golden rule G20; high-risk under the EU AI Act; discrimination risk. |
| Continuous GPS tracking for field staff | Disproportionate. Use optional, explicit, per-event location only if a module ever needs it. |
| Building payroll | A specialised regulated domain. Export to payroll systems instead (I-64). |
| Gamified leaderboards for learning | Pressure and comparison; use personal progress and team aggregates instead. |
