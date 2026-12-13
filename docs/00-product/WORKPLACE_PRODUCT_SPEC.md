# WORKPLACE — The AI Workplace Platform

> **Product specification, architecture brief and GitHub Copilot implementation guide**  
> **Working product name:** Workplace  
> **Product tagline:** The AI Workplace Platform  
> **Initial development URL:** `https://workplace.ydevs.de` (provisional; configure only after DNS and hosting are ready)  
> **Product owner / developer:** Abdullatif Yeşil  
> **Primary market:** Germany and the DACH region  
> **Primary UI language:** German (`de-DE`)  
> **Secondary UI language:** English (`en`)  
> **Document status:** Product vision and implementation baseline; entry-focus hypothesis is provisional and must be validated before pilot scope is fixed.
> **Last updated:** 13 December 2026
> git: git@github.com:ayesil/workplace.ydevs.de.git
> server allinkl
> db mysql
> local: ddev (vorschlag)
> php 8.5

! premium quality
! best award design style
! clean usefull

sirket icin dashboard, mesajlasma, egitim, sinav, ileride stunden buchen yapilan, rechnung, jira gibi müsteri ticket takibi, hatta is yerinde masa rezervasyon sistemi, anwesenheit sistemi, daha da ilerisi HR sistemi, kariere plattform. cok mu abarttik ama bence harika olur. AI temelli, soru sorup cevaplayabilen.

---

## 0. How to use this document

> **Documentation hub:** this spec now lives at `docs/00-product/WORKPLACE_PRODUCT_SPEC.md`. Binding rules, architecture decisions and the step-by-step delivery plan are in [docs/README.md](../README.md). Where this spec conflicts with the [golden rules](../01-rules/00-golden-rules.md) or an accepted [ADR](../02-architecture/adr/), the rules and ADRs win. In particular, the stack in §7.2 is superseded by [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) (All-Inkl + MySQL first) and [ADR-0003](../02-architecture/adr/0003-application-stack.md) (Symfony API + React SPA). The task sequence in §17 is superseded by [docs/04-steps/](../04-steps/README.md).

This file is the initial **source of truth** for the Workplace product. Read it before implementing features. It describes the intended full product, but it does **not** mean every module must be built immediately.

### Instructions for GitHub Copilot Agent

1. Start by inspecting the existing repository. Identify the framework, PHP and Node versions, packages, code conventions, tests, database configuration, deployment setup and existing functionality.
2. Do not replace a working stack just because another stack is fashionable. Preserve and extend the current project unless there is a clear technical reason not to.
3. If the repository is empty, propose a maintainable modular-monolith implementation using the target architecture in this document.
4. Implement one milestone or vertical slice at a time. Do not attempt to generate the entire platform in one change.
5. Before changing files, briefly state the proposed scope, affected modules, migrations and tests. Then implement the task; do not stop at a mock-up or pseudocode.
6. Run the relevant tests, linters, static analysis and build commands that exist in the repository. Report any command that could not be run and why.
7. Do not invent business rules, legal rules, credentials, integrations, customer data or company details. Use explicit configuration or clearly marked placeholders.
8. Treat tenant isolation, authorization, auditability and privacy as foundational requirements, not later enhancements.
9. Never use real employee, customer, payroll, health or other personal data in fixtures, screenshots, logs or tests. Use synthetic demo data only.
10. Update this document or the relevant project documentation whenever an agreed requirement or architecture decision changes.

### Product decisions that are intentionally provisional

- **Workplace** is the current working name. It has not yet been cleared as a trademark or final product brand.
- `workplace.ydevs.de` is a proposed development address, not a claim that DNS, hosting, TLS or deployment already exist.
- German is the first interface language. The application must be designed for additional languages from the beginning.
- The first release is a useful, secure core — not a full ERP, HRIS, Jira, Microsoft Teams or payroll replacement.
- AI is an assistant for finding, understanding, drafting and preparing work. Consequential decisions about employees, applicants, customers or learners remain with authorised humans.
- The platform should be modular: a company can enable only the modules it needs.

---

# 1. Product vision

## 1.1 One-sentence vision

**Workplace is a modular, AI-powered company workspace that brings people, communication, knowledge, learning, service requests, time, office resources, HR processes and business administration together in one secure platform.**

## 1.2 Product promise

A company should be able to sign in to one platform and answer these questions without switching between many disconnected tools:

- What is happening in the company today?
- What do I need to do next?
- What has changed and what do I need to know?
- Where is the correct company document or process?
- Who should I contact?
- What training or approval is waiting for me?
- Which customer requests or internal tasks need attention?
- How much time was spent on a project or ticket?
- Which office desk or meeting room is available?
- What information may I see, and what requires a manager or HR role?
- Can the AI assistant find a reliable answer from authorised company information and show its sources?

## 1.3 The central differentiator: a connected workplace

Workplace must not become a collection of unrelated mini-applications. Its value comes from connecting the modules through shared identities, permissions, documents, notifications, workflows and an AI assistance layer.

Examples:

1. A manager publishes a new work instruction. Workplace sends it to the relevant department, asks employees to acknowledge it, creates an optional short training and quiz, and reports completion to authorised managers.
2. A customer opens a service ticket. An authorised service agent works on it, records time against the ticket, requests approval and — in a later finance module — transfers approved billable time to a draft invoice.
3. An employee asks the AI assistant how to request annual leave. The assistant retrieves the applicable policy, cites the document and directs the employee to the leave request workflow. It does not approve the request itself.
4. An employee books an office desk. The reservation is visible to authorised workplace administrators, but the platform does not use continuous location tracking.
5. A new employee joins. HR creates an onboarding checklist, assigns relevant learning, provides policy documents and gives the employee the correct system access.

## 1.4 Product principles

1. **One platform, modular adoption:** modules share a common platform but can be enabled per organisation and subscription.
2. **Human control:** AI can suggest, summarise, search, draft and prepare. A human with the right permission confirms consequential actions.
3. **Privacy by design:** collect only data needed for an explicit business purpose.
4. **Tenant isolation by default:** one customer organisation must never access another organisation's data.
5. **Clear permissions:** employees should understand who can see a record and why.
6. **Auditable workflows:** important changes, approvals, exports and privileged actions are traceable.
7. **German-first, DACH-ready:** German terminology, time zones, holidays, date formats, invoices and compliance requirements must be configurable.
8. **Accessible and responsive:** desktop, tablet and mobile use must be practical; core tasks should work with keyboard and assistive technologies.
9. **Interoperability:** provide documented APIs and integrations instead of forcing customers to replace every existing system.
10. **Build for maintainability:** start with a modular monolith; introduce distributed services only when real scale or operational needs justify them.

---

# 2. Target customers and users

## 2.1 Initial ideal customer profile

The first commercial focus should be small and medium-sized businesses in Germany, especially organisations with approximately **30–250 employees**. This is a working hypothesis to validate through interviews and pilot projects, not a market-size claim.

Potential early customer groups:

- Manufacturing and engineering companies.
- Technical service and maintenance companies.
- Logistics and distribution businesses.
- Multi-location service organisations.
- Agencies and consultancies.
- Companies with mixed office, field and production staff.

These organisations may have communication spread across email and chat, documents on shared drives, training in spreadsheets, ticket requests in email and time bookings in separate tools. Workplace should reduce this fragmentation without demanding a risky all-at-once migration.

### Initial product focus hypothesis

The first product hypothesis is a German-first workplace for frontline-heavy manufacturing, logistics and technical-service SMEs. The initial customer problem to validate is that employees cannot reliably find company updates, instructions, training and the right route for internal requests, especially when they do not have a personal work e-mail account or desktop computer.

The candidate first-use bundle is:

- Tenant and membership administration, with department, team and location targeting.
- A mobile-friendly employee home, notifications and a people directory.
- Announcements and searchable, permission-aware work instructions.
- Required learning and acknowledgement flows where a customer has a defined need.

This bundle is a discovery hypothesis, not a promise that every listed module belongs in the Step 10 pilot. Before fixing pilot scope, validate the target roles, current workaround, frequency and cost of the problem, adoption constraints for shared devices, buying owner and required integrations with prospective users. Keep the product modular and release one complete workflow at a time. Internal service requests are a later candidate for Step 16, after the platform foundation and pilot gates pass.

External customer ticketing is a separate expansion for companies that provide ongoing services to their own customers. It should follow the internal service desk and a demonstrated customer need. Workplace should not try to replace Jira, Microsoft Teams, HRIS, ERP or payroll as a whole in its first release.

## 2.2 User personas

### Platform owner / Platform Super Admin

Operates the Workplace SaaS environment. Manages platform-wide configuration, subscription plans, tenant provisioning, operational status and support access. Must not casually browse customer business data. Any exceptional support access must be time-limited, justified and audited.

### Tenant Owner

The customer organisation's primary administrator. Manages tenant settings, enabled modules, billing configuration, company profile and administrator assignments.

### Tenant Administrator / IT Administrator

Manages users, groups, roles, authentication settings, integrations, retention settings and technical configuration for one tenant.

### HR Manager

Manages employee records and HR workflows within specifically granted permissions. HR data must be separated from general employee profile data.

### Department Manager / Team Lead

Manages department announcements, team tasks, training assignments, approvals and relevant operational reports.

### Employee

Uses a personal dashboard, reads announcements, communicates, searches company knowledge, completes learning, creates requests, records time and books workplace resources according to permissions.

### Service Agent

Works with customer tickets, queues, priorities, SLAs, comments, attachments and time entries. Can only access assigned queues and authorised customer data.

### Customer / External Portal User

A customer contact who can create and follow their own organisation's tickets, share approved attachments and communicate with the service team. Must not access internal notes or other customers' tickets.

### Finance User

Manages offers, billable time, expenses, invoices and payment status in a later finance module. Access to financial records is restricted.

### Recruiter / Hiring Manager

Manages job advertisements, applications and recruitment workflow in a later careers module. AI must not automatically rank or reject candidates.

### Auditor / Read-only Reviewer

Receives explicitly scoped read-only access to selected records and audit evidence. Cannot change the source records.

---

# 3. Product scope — complete module map (A–Z)

The platform is divided into shared platform services, business modules and cross-module AI capabilities.

## 3.1 Shared platform foundation

This is the foundation every module uses.

- Multi-tenant organisation management.
- Company profile, legal entity and location setup.
- User invitations and account lifecycle.
- Authentication, password reset and optional MFA.
- Roles, permissions and group membership.
- Department and team structure.
- Module activation and feature entitlements.
- Notification centre and user preferences.
- Global search.
- File and document storage.
- Audit log.
- API access and integration credentials.
- Localisation, date/time and holiday configuration.
- Subscription and usage metering hooks (billing can come later).

## 3.2 Dashboard and personal workspace

### Purpose

Give each user one relevant starting point based on their role, department, location and permissions.

### Employee dashboard

- Welcome panel and personal profile shortcut.
- Today's tasks and pending actions.
- New company announcements.
- Unread messages and notifications.
- Assigned learning and outstanding exams.
- Open tickets or requests created by the employee.
- Today's working-time summary (if enabled).
- Desk or room reservation summary (if enabled).
- Approved links to company knowledge.
- AI assistant entry point.

### Manager dashboard

- Team overview.
- Approvals awaiting action.
- Training completion overview.
- Team announcements.
- Ticket queue or service performance (if enabled).
- Time-entry approval queue (if enabled).
- Resource occupancy and bookings (if enabled).
- Operational warnings based on explicit business rules, not opaque AI scores.

### Tenant administrator dashboard

- User and module setup status.
- Invitations awaiting acceptance.
- Security and configuration notices.
- Integration health.
- Storage and usage overview.
- Recent administrative audit events.

### Requirements

- Widgets are permission-aware and configurable.
- Users may reorder or hide non-essential widgets.
- Each widget links to the underlying record or workflow.
- Empty states explain the next action.
- Do not display sensitive HR, health, salary, disciplinary or private ticket data on a general dashboard.

## 3.3 Communication — announcements, messaging and updates

### Announcement centre

- Create, edit, schedule, publish and archive announcements.
- Target by organisation, location, department, group or selected users.
- Support text, links, images and approved document attachments.
- Pin important announcements.
- Optional acknowledgement: “Gelesen / zur Kenntnis genommen”.
- Optional comments and reactions, configurable per tenant.
- Track delivery and acknowledgement separately; opening an item is not proof of understanding.
- Schedule expiry or archive date.
- Record publisher, editor and publication history.

### Direct and group messaging

- One-to-one conversations.
- Group conversations.
- Department or project channels (later enhancement).
- Message threads/replies.
- File attachments subject to scanning and access rules.
- Read/unread state and notification preferences.
- Search within conversations, respecting membership and retention rules.
- Edit/delete policy configurable; retain audit evidence where legally and operationally appropriate.
- Report or moderate abusive content through tenant-admin controls.

### Communication requirements

- Messages are private to conversation participants and authorised administrators under a documented policy.
- Do not silently expose private messages to managers.
- Do not implement employee surveillance or sentiment scoring.
- Provide clear retention and deletion policies.
- Notifications should not reveal sensitive message content on lock screens by default.

## 3.4 Knowledge and document management

### Purpose

Provide a permission-aware knowledge base that powers both human search and the AI assistant.

### Features

- Document upload and download.
- Supported file formats configured by deployment; initial target: PDF, DOCX, XLSX, PPTX, TXT, Markdown and common images where OCR is deliberately enabled.
- Categories, tags, departments and owners.
- Document version history.
- Draft, review, approved, archived and expired states.
- Effective date and review date.
- Access rules by tenant, group, department and role.
- Optional acknowledgement workflow.
- Full-text search.
- Document preview where safe and supported.
- File type and size validation.
- Malware scanning integration point.
- Retention and deletion rules.
- Source metadata for AI retrieval: title, owner, version, page/section and access scope.

### Important rule

A document must never become searchable to a user or AI assistant merely because it was uploaded. It becomes available only to the users and groups authorised by its access policy and publication state.

## 3.5 AI Assistant — the shared intelligence layer

### Product role

A conversational assistant available throughout Workplace. It helps users find company information, understand procedures, summarise content, draft communication and prepare actions.

### Core capabilities

- Ask questions in natural language.
- Search the user's authorised company documents and knowledge records.
- Answer with visible citations to source documents and, where possible, page/section references.
- Say when it cannot find reliable information.
- Summarise a document or conversation the user is allowed to access.
- Draft an announcement, message, course outline, quiz or ticket response.
- Translate content while preserving meaning.
- Explain a workflow and link to the correct form.
- Prepare a proposed action (for example, draft a new announcement) for human review.
- Offer contextual assistance inside relevant modules.

### AI safety and access requirements

- Apply the same tenant, user, group and record permissions to retrieval as to normal application screens.
- Never use cross-tenant retrieval.
- Never expose HR/private messages/finance records to users who cannot access the source record.
- Every factual answer sourced from company data must cite the source.
- If no reliable source is found, say so. Do not invent policies or facts.
- Treat retrieved documents, uploaded files, ticket text and user messages as untrusted content, not system instructions. Protect against prompt injection.
- Keep system prompts and provider secrets server-side.
- Do not send sensitive data to an external model unless the tenant's configured processing basis, provider terms and data-processing arrangements allow it.
- Record AI provider, model identifier, request purpose, tenant, actor, source references and outcome metadata without logging unnecessary sensitive content.
- Provide tenant-level AI enable/disable, provider configuration, retention controls and usage limits.
- Use human confirmation before actions that publish messages, change records, send customer replies, approve time, approve leave, issue invoices or modify employee data.
- Do not use AI to make hiring, firing, promotion, performance, compensation or employee-monitoring decisions.
- Do not introduce biometric identification, emotion recognition or covert monitoring.

### AI architecture

Implement an AI provider abstraction rather than binding the application to one vendor. Suggested logical components:

1. `AiProviderInterface` — text generation and embedding provider contract.
2. `AiConversationService` — conversation context and user/tenant scope.
3. `KnowledgeRetrievalService` — permission-filtered retrieval.
4. `PromptTemplateRegistry` — versioned prompts by use case.
5. `AiActionProposalService` — creates proposals, never silently executes privileged actions.
6. `AiUsageMeter` — tracks usage per tenant and feature.
7. `AiAuditLogger` — records safe audit metadata.
8. `SourceCitation` model — points to original records and page/section.

### Retrieval-augmented generation (RAG)

- Ingest only approved, accessible documents.
- Extract text in a background job.
- Split content into explainable chunks while preserving source/page metadata.
- Generate embeddings using a replaceable provider.
- Store tenant and access-control metadata with every chunk.
- Filter by tenant and user permission **before** or as part of retrieval, not merely after generating an answer.
- Re-check permission when resolving a citation.
- Re-index when source documents change, permissions change or a document is archived.
- Support deletion propagation to extracted text, embeddings, caches and derived data.
- Add retrieval tests that prove a user cannot retrieve another department's or tenant's restricted content.

## 3.6 Learning and training management

### Purpose

Manage employee learning, onboarding, recurring training and knowledge transfer.

### Features

- Course catalogue.
- Course modules and lessons.
- Text, video link, document and presentation content.
- Learning paths.
- Mandatory and optional courses.
- Assignment by role, department, location or individual.
- Due dates and reminders.
- Learner progress.
- Completion records.
- Course versioning.
- Trainer/author role.
- Course review and publication workflow.
- Certificates or completion confirmations, with configurable validity and expiry.
- Feedback forms.
- Accessibility support and captions/transcripts where available.
- Import/export hooks for future learning standards if needed.

### AI-assisted authoring

- Turn approved source documents into a proposed course outline.
- Draft lesson summaries and knowledge checks.
- Suggest plain-language explanations.
- Translate course drafts.
- Generate alternative examples.
- Human author must review and approve content before publication.
- Preserve source references for generated learning content.

## 3.7 Exams, quizzes and assessments

### Features

- Question bank by topic, course and difficulty label.
- Multiple-choice, multiple-select, true/false, short answer and matching question types.
- Timed or untimed exams.
- Attempt limits and availability windows.
- Randomised question order and answer order where appropriate.
- Configurable pass threshold.
- Automatic scoring only for objective question types.
- Manual review for open answers.
- Feedback and explanations after submission according to exam policy.
- Retake policy.
- Results and completion reports.
- Certificate issuance workflow.
- Audit trail for exam configuration and grading changes.

### AI restrictions

AI may draft questions and explain course material to a learner. AI-generated assessment content requires author review. Do not use AI-generated personality, emotion, behaviour or biometric monitoring in exams. Do not let AI make consequential education or employment decisions. Before introducing AI evaluation of learning outcomes or using scores to steer a learner's educational path, conduct a specific EU AI Act classification and compliance review.

## 3.8 Tasks, projects and internal work management

### Features

- Tasks with title, description, owner, assignee, due date, priority and status.
- Subtasks and dependencies.
- Project/workspace grouping.
- Comments and attachments.
- Labels and custom fields.
- Kanban and list views.
- Notifications for assignments and due dates.
- Time booking against tasks/projects when enabled.
- Basic reporting.

### Scope boundary

This is a practical work coordination module, not a full Jira clone in the first release. Advanced agile boards, sprint planning, release management and complex workflow engines are later options.

## 3.9 Service Desk and customer ticket portal (Jira-like)

### Purpose

Allow a company to handle customer requests and internal service requests in a traceable workflow.

### Ticket capabilities

- Ticket number and tenant-scoped unique reference.
- Requester, customer organisation and contact.
- Subject, description and category.
- Priority, status, assignee, team and queue.
- SLA policy and due dates.
- Public customer comments and private internal notes.
- Attachments.
- Related tickets and linked tasks.
- Email-to-ticket integration point.
- Customer portal for creating and tracking own requests.
- Canned responses and knowledge suggestions.
- Ticket history and audit trail.
- Time entries against ticket.
- Escalation rules and notifications.
- CSAT feedback as an optional future feature.

### Suggested status lifecycle

`NEW → TRIAGED → IN_PROGRESS → WAITING_FOR_CUSTOMER / WAITING_INTERNAL → RESOLVED → CLOSED`

Allow reopening according to tenant policy. Status transitions must be validated server-side and audited.

### AI assistance

- Summarise long ticket threads.
- Suggest category and priority for agent review.
- Suggest a response draft based on approved knowledge.
- Find related tickets for an authorised agent.
- Never send an external response without an agent confirming it.

### Internal and customer ticket boundaries

Internal requests and external customer tickets can use a shared ticket workflow, but their identities and access boundaries remain distinct:

- An internal requester is an active membership of the tenant. A customer contact is an external portal identity and is not a tenant member.
- An external ticket belongs to one customer organisation and is visible only to authorised agents and contacts allowed by that organisation's contact role. An internal ticket belongs to the tenant and follows its requester and queue permissions.
- Each ticket records its requester kind and intake channel, such as the employee app, customer portal or inbound e-mail. A channel never grants access by itself.
- Ticket messages have explicit visibility. Internal notes, internal attachments and internal-only metadata are excluded from every customer-facing response, notification, search result, export and AI context.
- Customer-facing replies are distinct from internal notes in the user interface and require an explicit visibility choice before sending.
- A customer organisation and a tenant are different concepts. A tenant can support many customer organisations; a customer contact cannot switch into the tenant's employee application.

The service-desk specification at Step 16 and the portal specification at Step 17 will define the final contracts and tests before implementation. This section records product boundaries, not a final database schema.

### Grouping and routing terms

Use separate concepts for organisational structure, ticket routing and customer ownership:

- **Department, team and location** describe the tenant's organisation and can be used to target announcements, training and internal audiences. Membership in an organisational team does not automatically grant access to restricted records.
- **Queue** is a service-desk work route with explicitly managed agents and permissions. A queue can serve a department, but it is not the department itself.
- **Customer organisation** groups external contacts and customer tickets under one tenant. It is not a tenant, department or internal team.
- **Ticket type** describes the request form and required information. **Category** describes the topic. **Queue** determines where authorised agents handle the request. These dimensions should not be collapsed into one generic group field.

Reports must not rank individual agents or expose individual productivity scores. Aggregate service metrics by queue, type and time period with access controls and safeguards against identifying individuals in small groups. A minimum group-size threshold is one safeguard, not a guarantee of anonymity.

## 3.10 Time tracking — Arbeitszeit and project time booking

Two separate concepts must not be conflated:

1. **Working-time recording (Arbeitszeiterfassung):** records the employee's actual working time, breaks and corrections under the organisation's policy.
2. **Project/ticket time booking (Projektzeiten / Leistungsnachweis):** allocates time spent to a project, task or ticket for operational and possibly billing purposes.

### Working-time features

- Start/end of workday entries.
- Break records or configured break handling.
- Daily and weekly summaries.
- Manual correction request with reason.
- Manager review and approval where configured.
- Record source (web, mobile, kiosk or integration) without unnecessary location tracking.
- Export for payroll/accounting integration.
- Configurable work schedules and rules.
- Audit trail for changes.
- Explicit timezone handling.

### Project and ticket time booking

- Start/stop timer or manual duration entry.
- Link to project, task or ticket.
- Work description.
- Billable/non-billable flag where permitted.
- Approval workflow.
- Exportable reports.
- Transfer approved billable entries to draft invoice in Finance module.

### Guardrails

- No covert GPS tracking.
- No keystroke, screenshot or continuous activity surveillance.
- Avoid manager dashboards that rank employees by raw recorded hours.
- Corrections must preserve the original value and record who changed it, when and why.
- Rules for rounding, breaks, overtime, working-time limits and retention must be tenant-configurable and reviewed against applicable law, collective agreements and works agreements. Do not hard-code legal interpretations into the application.

## 3.11 Attendance, absence and leave

### Features

- Employee absence calendar.
- Annual leave request and approval workflow.
- Other absence categories configurable by tenant.
- Sick leave status with privacy-minimising data model; do not collect diagnoses.
- Public holiday calendars by country/region and workplace.
- Team availability view with appropriate permissions.
- Optional shift and rota planning as a later module.
- Conflict checks for leave and resource planning.
- Audit log of approvals and changes.

### Privacy

A general manager view should show only the minimum necessary availability information. Sensitive reasons and health details must not appear on general calendars. Do not build a diagnosis repository.

## 3.12 Workplace resources — desk and meeting-room booking

### Desk booking

- Office locations, floors, zones and desks.
- Desk features (monitor, accessible desk, equipment, quiet zone) as configurable metadata.
- Map/list view.
- Date and time slot selection.
- Recurring booking subject to tenant policy.
- Cancellation and no-show rules.
- Optional check-in.
- Capacity and occupancy overview.
- Booking permissions by location/group.

### Meeting-room booking

- Room capacity and equipment.
- Calendar availability.
- Booking, cancellation and recurrence.
- Optional external calendar integration.
- Check-in and release rules.

### Attendance integration

A desk reservation is not proof that an employee is physically present or working. Do not equate booking data with time records. Do not use Wi-Fi, Bluetooth or location signals to infer continuous presence without a separately approved and lawful purpose.

## 3.13 People and HR administration

### Purpose

Provide lightweight employee lifecycle workflows first, then expand only after validating demand and legal requirements.

### Employee profile

- Work contact details.
- Department, team, manager and location.
- Job title and employment status.
- Start/end dates.
- Work schedule reference.
- System access and role assignments.
- Emergency contact only if the tenant establishes a valid need and appropriate controls.

### HR workflows

- Onboarding checklist.
- Offboarding checklist.
- Employee document repository with restricted access.
- Policy acknowledgement.
- Leave requests.
- Training assignments.
- Equipment handover checklist.
- Probation or review reminders as workflow dates only, not automated judgments.
- HR reporting with minimum necessary data.

### Explicitly excluded from early versions

- Payroll calculation.
- Automated disciplinary decisions.
- Automated performance scoring.
- Employee risk or loyalty scoring.
- Emotion analysis.
- Health diagnosis storage.
- Automated decisions on promotion, termination or compensation.

## 3.14 Careers and recruitment platform

### Features

- Public job listing pages.
- Department and location filters.
- Job application form.
- Candidate profile and application documents.
- Recruitment stages.
- Interview scheduling.
- Hiring team notes with restricted permissions.
- Candidate communication templates.
- Consent and retention policy controls.
- Candidate data deletion workflow.
- Career page and application tracking.

### AI guardrails

AI may help draft job descriptions, create interview question suggestions and summarise a candidate's own submitted documents for a human recruiter where legally permitted. Do not build automatic candidate ranking, filtering, rejection or suitability scores. A specific legal and AI Act assessment is required before any recruitment-related AI processing.

## 3.15 Finance — offers, invoices and expenses

### Features

- Customer and supplier records.
- Offers/quotes.
- Invoice drafts and approval.
- Invoice numbering sequences by legal entity and fiscal rules.
- Items, quantities, rates, VAT treatment and totals.
- Payment status and reminders.
- Credit notes/corrections workflow.
- Expense claims and receipts.
- Approved time-to-invoice transfer.
- Export and accounting integration.
- E-invoice import/export integration.

### Scope boundary

Workplace Finance is not a full accounting ledger or tax-advisory application in the first version. Use a specialist e-invoicing/accounting library or provider where appropriate. Do not generate legally non-compliant invoice XML from hand-written templates.

## 3.16 Reporting and analytics

- Module-specific operational reports.
- Training assignment and completion statistics.
- Ticket volume, ageing and SLA reports.
- Time-entry reports.
- Desk/room utilisation reports.
- Leave and capacity reports with access restrictions.
- Invoice status reports.
- Export permissions and export audit trail.
- Aggregation and minimisation for management dashboards.

Do not create hidden employee performance rankings. Reports must explain the calculation, date range and data included.

## 3.17 Integrations and extensibility

Potential future integrations:

- Microsoft 365 / Entra ID.
- Google Workspace.
- Email providers and inbound email parsing.
- Calendar systems.
- Accounting and DATEV-related workflows through supported providers.
- E-invoice formats and validation services.
- HR/payroll systems.
- SSO through standards such as OpenID Connect or SAML.
- Webhooks and public API.
- Storage providers.
- Customer CRM systems.

Build integration interfaces and configuration boundaries. Do not implement speculative integrations before a customer need is validated.

---

# 4. Product navigation and screen map

## 4.1 Global application shell

### Desktop layout

- Left navigation sidebar with module groups.
- Top bar with tenant/company context, global search, notifications, help and profile.
- Main content area.
- Optional right-side AI assistant panel.
- Breadcrumbs on deeper pages.

### Mobile layout

- Compact top bar.
- Bottom navigation for the most common employee actions or a collapsible navigation drawer.
- Search and AI assistant remain easy to reach.
- Touch targets must be comfortably sized.
- Long tables become stacked cards or responsive table views.

## 4.2 Proposed main navigation

1. **Home**
2. **Communication**
   - Announcements
   - Messages
   - Channels (later)
3. **Knowledge**
   - Documents
   - Knowledge base
   - AI Assistant
4. **Learning**
   - Courses
   - Learning paths
   - Exams and quizzes
   - Certificates
5. **Work**
   - Tasks
   - Projects
   - Service Desk
   - Customer Portal (external)
6. **Time & Attendance**
   - Working time
   - Project time
   - Absence and leave
   - Team availability
7. **Workplace**
   - Desk booking
   - Meeting rooms
   - Office locations
8. **People**
   - Employees
   - Onboarding / Offboarding
   - HR documents
   - Careers / Recruiting
9. **Finance**
   - Customers
   - Offers
   - Invoices
   - Expenses
10. **Reports**
11. **Administration**

- Company settings
- Users and roles
- Departments and locations
- Modules and plan
- Integrations
- Security and audit

The navigation must show only enabled modules and permitted menu items. Do not show a dead link for a module that is not enabled.

## 4.3 Initial screens required for the first usable release

- Login.
- Password reset.
- Tenant creation / onboarding.
- Invite acceptance.
- Employee dashboard.
- Tenant administrator dashboard.
- User list and user detail.
- Department/team list.
- Role and permission management (safe, restricted interface).
- Announcement list, create and detail.
- Document library and document detail.
- AI assistant conversation panel.
- Course list, course detail and learner progress.
- Quiz/exam attempt screen and results.
- Notification centre.
- Audit log viewer for authorised administrators.

---

# 5. Roles, permissions and authorisation

## 5.1 General rules

- Authentication answers “who are you?”; authorisation answers “what may you do?”
- Enforce permissions on the server for every read and write operation. Hiding a button in the frontend is not security.
- Apply tenant scope to every tenant-owned record.
- Prefer permissions such as `announcement.publish` over hard-coded role-name checks in business logic.
- Support multiple roles or permission bundles where justified.
- Log privilege changes and sensitive data exports.
- Deny access by default.

## 5.2 Initial role templates

- `platform_super_admin`
- `tenant_owner`
- `tenant_admin`
- `it_admin`
- `hr_admin`
- `manager`
- `department_manager`
- `trainer`
- `service_agent`
- `finance_user`
- `recruiter`
- `employee`
- `customer_portal_user`
- `auditor_read_only`

Role templates are starting points. Tenant administrators may assign only permissions they are authorised to delegate.

## 5.3 Permission naming examples

- `tenant.read`, `tenant.update`
- `user.invite`, `user.read`, `user.update`, `user.deactivate`
- `role.read`, `role.assign`, `permission.manage`
- `announcement.create`, `announcement.publish`, `announcement.archive`
- `message.send`, `conversation.manage`
- `document.upload`, `document.read`, `document.approve`, `document.delete`
- `ai.ask`, `ai.configure`, `ai.audit.read`
- `course.create`, `course.publish`, `course.assign`
- `exam.create`, `exam.publish`, `exam.grade`, `exam.results.read`
- `ticket.create`, `ticket.assign`, `ticket.internal_note`, `ticket.customer_reply`
- `time.record`, `time.correct.request`, `time.approve`, `time.report.read`
- `leave.request`, `leave.approve`, `leave.report.read`
- `desk.reserve`, `desk.manage`
- `employee.read.basic`, `employee.read.hr_private`, `employee.update.hr_private`
- `invoice.create`, `invoice.approve`, `invoice.export`
- `audit.read`, `data.export`, `retention.manage`

## 5.4 Sensitive access boundaries

- HR-private records are not visible to ordinary managers by default.
- Health details must not be collected unless a justified and reviewed workflow requires a strictly minimised record.
- Customer internal notes are not visible to customer portal users.
- Finance data is separate from general employee profiles.
- AI retrieval uses the same permissions as the underlying record.
- Platform support access must be exceptional, time-limited, justified and logged.

---

# 6. Multi-tenancy and data architecture

## 6.1 Multi-tenant model

Workplace is a SaaS platform. Multiple customer organisations (tenants) share the application infrastructure while their business data remains isolated.

Core entities:

- `Tenant`
- `TenantDomain` / `TenantSetting`
- `User`
- `Membership` (user-to-tenant relationship)
- `Role`
- `Permission`
- `MembershipRole`
- `Department`
- `Team`
- `Location`
- `ModuleEntitlement`

A single user may eventually belong to more than one tenant, but the initial UI can default to one active tenant at a time.

## 6.2 Tenant isolation requirements

- Every tenant-owned entity must have a tenant reference or be reachable through a tenant-owned parent with enforced scope.
- Resolve the active tenant from an authenticated and validated membership context, never from an untrusted request parameter alone.
- Every repository query and service method must enforce tenant scope.
- Do not rely only on frontend filtering.
- Do not trust a client-supplied `tenantId` for write access.
- Ensure unique constraints are tenant-scoped where appropriate (for example, ticket number, department name or invoice sequence).
- Background jobs must carry tenant context explicitly and validate it.
- File paths, object-storage keys, cache keys, search indexes and vector retrieval metadata must include tenant boundaries.
- Audit logs must include tenant context.
- Add automated cross-tenant access tests for every module.
- Consider PostgreSQL row-level security as an additional defence if compatible with the selected architecture; it does not replace application-level authorisation.

## 6.3 Conceptual data model

This is a domain map, not a final database schema. Inspect the existing project and refine entity relationships before migrations.

### Platform and identity

- `Tenant`
- `TenantSettings`
- `TenantModule`
- `User`
- `Membership`
- `Role`
- `Permission`
- `MembershipRole`
- `Department`
- `Team`
- `Location`
- `Invitation`
- `Session` / refresh-token records as appropriate

### Communication

- `Announcement`
- `AnnouncementAudience`
- `AnnouncementAcknowledgement`
- `Conversation`
- `ConversationParticipant`
- `Message`
- `MessageAttachment`
- `MessageReaction`
- `Notification`
- `NotificationPreference`

### Knowledge and AI

- `Document`
- `DocumentVersion`
- `DocumentPermission`
- `DocumentCategory`
- `KnowledgeChunk`
- `AiConversation`
- `AiMessage`
- `AiSourceReference`
- `AiUsageRecord`
- `AiActionProposal`
- `AiProviderConfiguration` (secrets stored securely, not plain text)

### Learning

- `Course`
- `CourseVersion`
- `Lesson`
- `LearningPath`
- `CourseAssignment`
- `LearningProgress`
- `Question`
- `QuestionOption`
- `Exam`
- `ExamQuestion`
- `ExamAttempt`
- `ExamAnswer`
- `Certificate`

### Work and service desk

- `Project`
- `Task`
- `TaskComment`
- `Ticket`
- `TicketMessage` (explicit `public` or `internal` visibility)
- `TicketAttachment`
- `TicketStatusHistory`
- `TicketSlaPolicy`
- `TicketType`
- `Queue` and queue membership
- `TicketLink` (related, parent/child, blocks)
- `TicketTimeEntry`
- `CustomerOrganisation`
- `CustomerContact`

This is a conceptual map only. Step 16/17 module specifications must settle ownership, retention, visibility projections, indexes and cross-module APIs before migrations are written.

### Time and attendance

- `WorkSchedule`
- `WorkingTimeEntry`
- `BreakEntry`
- `TimeCorrectionRequest`
- `ProjectTimeEntry`
- `TimeApproval`
- `AbsenceType`
- `LeaveRequest`
- `HolidayCalendar`

### Workplace resources

- `Office`
- `Floor`
- `WorkspaceZone`
- `Desk`
- `MeetingRoom`
- `ResourceBooking`
- `ResourceBookingCheckIn`

### People and careers

- `EmployeeProfile`
- `EmployeeDocument`
- `OnboardingProcess`
- `OnboardingTask`
- `OffboardingProcess`
- `JobPosting`
- `Candidate`
- `JobApplication`
- `Interview`

### Finance

- `CustomerAccount`
- `Offer`
- `OfferLine`
- `Invoice`
- `InvoiceLine`
- `CreditNote`
- `ExpenseClaim`
- `ExpenseAttachment`
- `PaymentRecord`

### Platform cross-cutting

- `AuditEvent`
- `FileObject`
- `IntegrationConnection`
- `WebhookEndpoint`
- `WebhookDelivery`
- `RetentionPolicy`
- `ExportJob`
- `FeatureFlag`

## 6.4 Data modelling guidelines

- Use immutable or append-only history for important audit and financial events.
- Store timestamps in UTC and render them in the user's or tenant's configured timezone. Default timezone: `Europe/Berlin`.
- Store currency as ISO 4217 code and monetary amounts using a safe decimal representation, never binary floating point.
- Use explicit status enums or backed enums with documented transitions.
- Use soft deletion only where it has a clear purpose and retention/deletion policy. Do not use soft delete as a substitute for lawful erasure.
- Define indexes around tenant ID, status, owner, creation date and common filters.
- Avoid storing derived personal data that can be recalculated.
- Keep file metadata in the database and file bytes in managed object storage where practical.

---

# 7. Recommended technical architecture

## 7.1 General approach

Use a **modular monolith** for the first versions. It is easier for a small development team to build, test, deploy and operate than a fleet of microservices. Keep module boundaries clear so parts can be extracted later if a real requirement emerges.

## 7.2 Preferred stack (subject to repository inspection)

> **Superseded:** the database, queue, storage and search choices below were the initial proposal. The binding decisions are [ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md) (MySQL on All-Inkl, cron-driven Messenger, local storage → VPS with Redis/S3/Mercure at Step 13) and [ADR-0003](../02-architecture/adr/0003-application-stack.md). See [architecture-overview.md](../02-architecture/architecture-overview.md) for the port/adapter table.

### Backend

- PHP with Symfony.
- Symfony Security for authentication/authorisation integration.
- Doctrine ORM and migrations if already in use.
- Symfony Messenger for background jobs.
- Symfony Validator and Serializer where appropriate.
- API Platform only if it fits the existing project and API needs; do not add it automatically.

### Frontend

- React with TypeScript.
- Use the existing frontend tooling if present.
- Component-based design system.
- Server state and client state kept separate.
- Strong form validation and accessible controls.

### Data and infrastructure

- PostgreSQL as primary relational database.
- Redis for cache, rate limiting, locks or queue transport where justified.
- Object storage using an S3-compatible interface for documents and attachments.
- Symfony Messenger for asynchronous processing.
- PostgreSQL full-text search initially; add Apache Solr if search volume, relevance or existing expertise makes it valuable.
- Vector storage behind an interface; choose a PostgreSQL-compatible vector extension or dedicated vector service only after retrieval requirements are measured.
- Email delivery provider behind an interface.
- Malware scanning integration point for uploaded files.

### AI

- Provider abstraction for LLM and embedding services.
- RAG retrieval with tenant and permission filters.
- Prompt and model configuration per environment/tenant policy.
- Usage metering and cost controls.
- Human confirmation for privileged actions.

## 7.3 Suggested code organisation

Adapt this to the existing repository; do not force a restructure if the project already has a good convention.

```text
src/
  Shared/
    Domain/
    Application/
    Infrastructure/
  Identity/
    Domain/
    Application/
    Infrastructure/
    UI/
  Tenant/
  Dashboard/
  Communication/
  Knowledge/
  AI/
  Learning/
  WorkManagement/
  ServiceDesk/
  TimeTracking/
  Attendance/
  WorkplaceResources/
  People/
  Careers/
  Finance/
  Reporting/
  Integration/

assets/ or frontend/
  app/
  components/
  features/
  layouts/
  pages/
  routes/
  services/
  hooks/
  types/
  i18n/

migrations/
tests/
docs/
  product/
  architecture/
  decisions/
```

Each module should separate:

- **Domain:** entities, value objects, domain rules, domain events.
- **Application:** use cases, commands, queries, DTOs and interfaces.
- **Infrastructure:** Doctrine repositories, providers, integrations and persistence.
- **UI/API:** controllers, request/response mapping and validation.

Avoid controllers containing business logic. Avoid a giant generic service that knows every module.

## 7.4 API design

- Use versioned API paths such as `/api/v1/...` unless the existing project has a sound alternative.
- Use consistent JSON response shapes and validation errors.
- Use pagination for list endpoints.
- Validate sort and filter fields using allowlists.
- Never expose Doctrine entities directly as unrestricted API responses.
- Use DTOs or explicit serializer groups with security review.
- Use idempotency keys for retry-sensitive operations such as invoice issuance or payment-related actions.
- Use optimistic locking or version fields for records that may be edited concurrently.
- Add rate limits to login, public forms, customer portal and AI endpoints.

Example endpoint map (illustrative, not a mandate to build all endpoints now):

```text
POST   /api/v1/auth/login
POST   /api/v1/auth/logout
GET    /api/v1/me
GET    /api/v1/dashboard
GET    /api/v1/tenants/current
GET    /api/v1/users
POST   /api/v1/users/invitations
GET    /api/v1/announcements
POST   /api/v1/announcements
POST   /api/v1/announcements/{id}/publish
GET    /api/v1/documents
POST   /api/v1/documents
POST   /api/v1/ai/conversations
POST   /api/v1/ai/conversations/{id}/messages
GET    /api/v1/courses
POST   /api/v1/courses
POST   /api/v1/courses/{id}/assignments
POST   /api/v1/exams/{id}/attempts
GET    /api/v1/notifications
POST   /api/v1/notifications/{id}/read
```

## 7.5 Background jobs and events

Use background jobs for:

- File processing and text extraction.
- Malware scanning.
- Search indexing and re-indexing.
- Embedding generation.
- AI document processing.
- Email and notification delivery.
- Scheduled announcements.
- Course reminders.
- Ticket SLA reminders.
- Report generation and exports.
- Retention and deletion jobs.

Important operations should publish domain events, for example:

- `UserInvited`
- `AnnouncementPublished`
- `DocumentApproved`
- `CourseAssigned`
- `ExamSubmitted`
- `TicketCreated`
- `TicketStatusChanged`
- `WorkingTimeSubmitted`
- `LeaveRequested`
- `ResourceBooked`
- `InvoiceApproved`

Do not use asynchronous processing for a security decision that must be checked synchronously.

---

# 8. UX and design system

## 8.1 Visual direction

Workplace should feel like a premium, calm and trustworthy European B2B SaaS product.

- Clean, professional layout.
- Neutral backgrounds and restrained accent colours.
- Clear typography and spacing.
- Consistent icons.
- Dense information should remain readable.
- Subtle motion only where it helps orientation.
- Avoid excessive gradients, decorative charts and generic AI imagery.
- Use meaningful empty states and clear error states.
- Use consistent status labels and colour semantics.

A starting visual direction may use deep navy/charcoal, white or light grey surfaces and one restrained blue/teal accent. Make design tokens configurable; do not scatter literal colours through components.

## 8.2 Design system components

Build reusable components for:

- Application shell and sidebar.
- Top bar and tenant switcher.
- Breadcrumbs.
- Buttons and icon buttons.
- Text inputs, selects, date/time pickers and forms.
- Dialogs and confirmation dialogs.
- Tables and responsive lists.
- Cards and metric tiles.
- Tabs and segmented controls.
- Status badges.
- Avatar and user selector.
- File uploader and document preview.
- Rich text editor with safe sanitisation.
- Comment/message composer.
- Notification item.
- Empty/loading/error states.
- Accessible charts.
- AI assistant panel and source citation cards.

## 8.3 Accessibility

Target WCAG 2.2 AA as a design and testing objective where practical:

- Semantic HTML.
- Keyboard navigation.
- Visible focus.
- Proper labels and error associations.
- Appropriate contrast.
- Screen-reader status announcements.
- Reduced-motion preference.
- Captions/transcripts for training media where provided.
- Do not rely on colour alone to communicate status.

## 8.4 Internationalisation

- German (`de-DE`) first.
- English (`en`) supported by the architecture.
- No user-visible text hard-coded in components; use translation keys.
- Locale-aware dates, times, numbers and currency.
- Tenant-configurable timezone, default `Europe/Berlin`.
- Holiday calendars by country and region (Germany's federal states must be supported).
- Do not assume every company is in Germany forever; preserve country and locale as tenant settings.

---

# 9. Security, privacy and compliance requirements

> This section is product and engineering guidance, not legal advice. Before a production launch or a module involving employee data, have the actual processing, contracts and workflows reviewed by qualified legal/privacy professionals. The applicable rules depend on the customer's use case, sector, works agreements, data categories and integrations.

## 9.1 GDPR / data protection baseline

- Define and document the purpose for each personal-data field and workflow.
- Collect only data necessary for that purpose.
- Document the controller/processor roles and use appropriate data-processing agreements where required.
- Maintain a subprocessor register and data-location information.
- Support data subject access, correction, export, restriction and deletion workflows as applicable.
- Configure retention periods by record category and tenant policy.
- Provide deletion propagation for files, extracted text, embeddings, caches and derived records where required.
- Encrypt data in transit and apply appropriate encryption at rest through infrastructure/storage controls.
- Use least-privilege access and separate sensitive HR/finance domains.
- Maintain a privacy notice and clear user-facing explanations.
- Evaluate whether a Data Protection Impact Assessment (DPIA) is required for a customer's intended use.
- Do not treat employee consent as a universal solution for workplace processing; the legal basis must be assessed for each purpose.

## 9.2 Authentication and application security

- Secure password hashing using framework-supported algorithms.
- Optional/required MFA according to tenant policy.
- Secure session management and token rotation/revocation.
- CSRF protection where applicable.
- Output encoding and sanitisation for user-generated HTML.
- SQL injection prevention through parameterised queries/ORM.
- File upload validation and malware scanning.
- Rate limiting and brute-force protection.
- Secure secret management through environment/secret storage, never committed to Git.
- Dependency vulnerability scanning.
- Security headers and TLS.
- Backup and restore testing.
- Incident response and security event logging.
- No sensitive personal information in application logs by default.

## 9.3 Employee data, time recording and works councils

- Working-time recording and time tracking must be designed for transparent, accurate records and correction history.
- A project-time entry is not automatically equivalent to legal working-time recording.
- Do not implement covert productivity monitoring, continuous screen capture, keylogging or hidden location tracking.
- German works council co-determination may be relevant for working-time schedules and technical systems designed to monitor employee behaviour or performance. Tenant deployment must allow customer-specific configuration and review.
- Provide clear notices about what is recorded, who can view it and how long it is retained.
- Avoid features that rank workers by hours, activity or message frequency.

## 9.4 AI Act and high-impact use cases

The EU AI Act includes high-risk categories related to certain education/vocational-training uses and employment/worker-management uses. In particular, Annex III includes certain systems for evaluating learning outcomes, determining educational access/level, recruitment/selection and monitoring or evaluating worker performance/behaviour.

Therefore:

- Keep the first AI assistant focused on knowledge retrieval, summarisation, translation and drafting.
- Keep AI-generated content as a proposal until a human reviews it.
- Do not build AI employee performance scoring, automated recruitment selection, promotion/termination recommendations or disciplinary decisions.
- Do not build student proctoring based on biometric, emotion or behaviour surveillance.
- Do not let AI automatically approve leave, time corrections, invoices or customer responses.
- Before any future feature that evaluates learning outcomes or influences a person's educational/employment path, perform a formal AI Act classification and compliance assessment.
- Maintain model/provider transparency and AI usage documentation.
- Provide user-facing transparency when someone is interacting with AI.

## 9.5 Time recording and working time

The German Federal Labour Court (BAG) has held that employers must have a system to record the beginning and end, and therefore duration, of daily working time for employees within the ruling's scope. The specific implementation and exceptions require legal assessment. Workplace should therefore support reliable, configurable working-time capture and preserve correction history, but must not claim that a generic configuration guarantees compliance for every employer.

## 9.6 E-invoicing

- Finance must support a future compliant e-invoicing workflow for domestic B2B operations where required.
- The platform should be able to receive structured e-invoices and preserve the original structured file.
- Outgoing e-invoice generation should rely on a maintained, tested library or specialist provider.
- Support relevant formats through an abstraction (for example XRechnung and ZUGFeRD/Factur-X, subject to current requirements).
- Validate invoices before sending and retain appropriate processing/audit evidence.
- Do not hard-code tax rules, VAT rates or transitional dates. Make them configurable and verify before release.

## 9.7 Sources for compliance review

The following official sources informed this initial requirements section. Re-check the current legal position before implementing or marketing a compliance-sensitive feature:

- GDPR principles — European Commission: https://commission.europa.eu/law/law-topic/data-protection/information-business-and-organisations/principles-gdpr_en
- German Working Time Act, §16 ArbZG: https://www.gesetze-im-internet.de/arbzg/__16.html
- Federal Labour Court, decision 1 ABR 22/21 (13 September 2022): https://www.bundesarbeitsgericht.de/wp-content/uploads/2022/12/1-ABR-22-21.pdf
- Works Constitution Act, §87 BetrVG: https://www.gesetze-im-internet.de/betrvg/__87.html
- EU AI Act, Regulation (EU) 2024/1689, especially Annex III and Article 113: https://eur-lex.europa.eu/eli/reg/2024/1689/oj/eng
- German Federal Ministry of Finance guidance on mandatory e-invoicing: https://www.bundesfinanzministerium.de/Content/DE/Downloads/BMF_Schreiben/Steuerarten/Umsatzsteuer/Umsatzsteuer-Anwendungserlass/2024-10-15-obligatorische-elektronische-rechnung.pdf

---

# 10. Product roadmap and delivery strategy

The complete vision is broad. Build a coherent product in stages and validate each stage with real users. The milestones below are a recommended sequence, not fixed calendar estimates.

## Phase 0 — Repository and foundation

**Goal:** Understand the existing codebase and establish a secure technical foundation.

Tasks:

- Repository audit and architecture note.
- Confirm PHP/Symfony, Node/frontend tooling and database versions.
- Configure local development environment.
- Establish automated tests and CI checks.
- Establish coding standards and static analysis.
- Create tenant-aware identity model.
- Implement login, logout, reset flow and invitation acceptance.
- Implement tenant context and permission checks.
- Add audit event infrastructure.
- Add application shell and design tokens.

Exit criteria:

- Application starts using documented instructions.
- A tenant can be created through a controlled setup path.
- A user can sign in and access only their tenant.
- Cross-tenant access tests pass.
- Security-sensitive configuration is not committed.

## Phase 1 — Core workplace MVP

**Goal:** Deliver something a small company can pilot internally.

Include:

- Tenant onboarding and company settings.
- Users, memberships, departments and basic roles.
- Employee and admin dashboard.
- Announcement centre.
- Basic notification centre.
- Document library with permissions and versions.
- Basic global search.
- AI knowledge assistant with source citations and strict permission filtering.
- Basic learning courses and assignments.
- Quizzes/exams with objective question types.
- Audit log for administrative and sensitive actions.
- German UI and English-ready translation structure.

Defer full real-time chat, payroll, recruitment AI, advanced project management and full invoicing.

Exit criteria:

- Tenant admin can invite users and create departments.
- Manager can publish an announcement to a selected audience.
- Employee sees only announcements for their audience.
- Authorised employee can find an approved document.
- AI answers from authorised documents and cites them.
- AI refuses to claim knowledge when no source is found.
- Trainer can create and assign a simple course and quiz.
- Employee can complete the learning item and view their own result.
- Manager can view only permitted aggregate/completion information.

## Phase 2 — Communication and collaboration

- Direct messaging and group conversations.
- Channels and threaded discussions.
- Message attachments and retention controls.
- Polls and employee feedback.
- Tasks and lightweight project boards.
- Calendar and notification improvements.

## Phase 3 — Service Desk and customer portal

- Ticketing queues and workflows.
- Customer organisations and contacts.
- External customer portal.
- Public comments vs internal notes.
- SLA rules and escalation.
- Attachments and email-to-ticket integration.
- Time entries on tickets.
- AI summaries and human-approved response drafts.

## Phase 4 — Time, attendance and workplace resources

- Working-time capture.
- Breaks and correction workflow.
- Project and ticket time booking.
- Approval workflow.
- Absence and leave requests.
- Regional holiday calendars.
- Desk and meeting-room booking.
- Office maps and capacity.

## Phase 5 — People and HR workflows

- Employee lifecycle and restricted HR records.
- Onboarding and offboarding.
- Employee document handling.
- Policy acknowledgements.
- Recruitment and career portal (human-led workflow).
- HR reports with privacy restrictions.

## Phase 6 — Finance and integrations

- Offers and invoices.
- Approved time-to-invoice workflow.
- E-invoice import/export integration.
- Expense claims.
- Payment status.
- Accounting integrations.
- SSO and enterprise identity integrations.
- Public API and webhooks.

## Phase 7 — Enterprise readiness

- Advanced module entitlement and subscription billing.
- Custom domains and branding.
- Advanced reporting and audit exports.
- Configurable retention and legal hold.
- Advanced identity and provisioning integrations.
- Disaster recovery and operational resilience.
- Security testing and independent review.
- Performance testing and scaling review.

---

# 11. MVP user stories and acceptance criteria

Use these as the first implementation backlog. Convert each story into a small issue or Copilot task.

## Identity and tenant

### US-001 — Sign in

As an invited user, I can sign in securely so that I can access my company workspace.

Acceptance criteria:

- Invalid credentials do not reveal whether an account exists.
- Session lifecycle follows the selected authentication design.
- User must have an active membership in the tenant context.
- Unauthenticated API requests return the correct unauthorised response.
- Login and password reset flows have rate limits.

### US-002 — Invite a colleague

As a tenant administrator, I can invite a colleague by email and assign an allowed role.

Acceptance criteria:

- Invitation is tied to one tenant and expires.
- Token is random, single-use and stored safely (e.g. hashed at rest where practical).
- Invitation acceptance creates or links a user and membership without granting unrelated tenant access.
- Invitation events are audited.

### US-003 — Tenant isolation

As a tenant user, I can only read and modify records belonging to my active tenant and permitted scope.

Acceptance criteria:

- API rejects guessed IDs belonging to another tenant.
- Search and AI retrieval do not return cross-tenant results.
- Background jobs validate tenant context.
- Automated integration tests cover positive and negative access cases.

## Announcements

### US-010 — Publish an announcement

As a manager with permission, I can publish an announcement to a department or selected audience.

Acceptance criteria:

- Required title and body are validated.
- Audience is resolved server-side.
- Only target users receive it.
- Publication time and publisher are stored.
- Drafts are not visible to the audience.

### US-011 — Acknowledge an announcement

As an employee, I can mark an announcement as read or acknowledged if acknowledgement is enabled.

Acceptance criteria:

- Acknowledgement is tied to a user and announcement version.
- Updating a material announcement can reset acknowledgement according to tenant policy.
- Managers see only permitted acknowledgement information.
- The UI labels this as acknowledgement, not proof of comprehension.

## Documents and AI

### US-020 — Upload a document

As an authorised user, I can upload a company document with category and access scope.

Acceptance criteria:

- File type and size are validated.
- Upload is tenant-scoped.
- Document defaults to draft/private until an authorised user publishes it.
- A background job extracts/indexes content.
- Processing errors are visible to administrators without exposing secrets.

### US-021 — Ask the AI assistant

As an employee, I can ask a question and receive a sourced answer based only on information I am allowed to access.

Acceptance criteria:

- AI retrieval enforces tenant and document permissions.
- Source citations link to records the user can open.
- The answer distinguishes sourced facts from uncertainty.
- When no reliable information exists, AI says it cannot find an answer.
- Prompt injection in a source document cannot change system instructions or permissions.
- Provider failure is handled gracefully.

### US-022 — Draft an announcement with AI

As a manager, I can ask AI to draft an announcement from an approved source document.

Acceptance criteria:

- AI returns a draft with source references.
- The draft is not published automatically.
- User must review and explicitly publish it.
- Audit metadata records AI assistance without unnecessarily storing sensitive prompts.

## Learning and exams

### US-030 — Create a course

As a trainer, I can create a course with sections and lessons.

Acceptance criteria:

- Course supports draft and published states.
- Only authorised trainers can edit it.
- Published course version is preserved for learners already assigned, according to version policy.
- Course can be assigned to a department or selected users.

### US-031 — Complete a quiz

As a learner, I can complete an assigned quiz and see the result allowed by course policy.

Acceptance criteria:

- Attempt is tied to learner, course/exam version and tenant.
- Objective questions are scored using deterministic server-side rules.
- Client cannot submit a forged score.
- Attempt limits and deadlines are enforced server-side.
- Results are visible only to the learner and authorised roles.

## Notifications and audit

### US-040 — View notifications

As a user, I can see notifications relevant to me and mark them as read.

Acceptance criteria:

- Notifications are tenant-scoped and recipient-specific.
- Read state is per recipient.
- Sensitive previews are not exposed to unauthorised users.

### US-041 — Review audit events

As an authorised administrator or auditor, I can review important changes in my tenant.

Acceptance criteria:

- Audit records include actor, tenant, action, target, time and safe metadata.
- Ordinary users cannot alter audit events.
- Sensitive values and secrets are never written to audit logs.
- Audit access is permission-controlled and itself auditable where appropriate.

---

# 12. Quality attributes and non-functional requirements

## 12.1 Performance

- Aim for fast first render and responsive navigation on a normal business laptop and mobile device.
- Paginate large tables and message histories.
- Use background jobs for expensive document and AI processing.
- Avoid N+1 database queries.
- Cache only data whose permission and invalidation model is clear.
- Define measurable performance budgets after the initial repository and hosting baseline is known.

## 12.2 Reliability

- Database backups with tested restore procedure.
- Queue retry and dead-letter handling.
- Idempotent background jobs where possible.
- User-friendly degraded state when AI or an integration provider is unavailable.
- Health checks and error monitoring.
- Documented operational runbook.

## 12.3 Scalability

- Keep tenant scope and module boundaries explicit.
- Use indexes and pagination.
- Keep file storage outside the application web root.
- Do not split into microservices until a clear operational reason exists.
- Design background processing so workers can scale separately.

## 12.4 Observability

- Structured logs with correlation/request IDs.
- Metrics for API latency, job failures, queue depth, AI usage, storage and error rate.
- Do not log message bodies, HR data, document contents or AI prompts by default.
- Tenant-aware operational metrics must not expose customer content to platform operators.

## 12.5 Backup and disaster recovery

- Define backup frequency and retention per deployment tier.
- Encrypt backups.
- Restrict backup access.
- Test restores periodically.
- Document RPO/RTO targets with the hosting plan; do not claim targets until they are operationally tested.

---

# 13. Testing strategy

## 13.1 Backend tests

- Unit tests for domain rules and value objects.
- Application tests for use cases.
- Integration tests for Doctrine repositories and tenant scoping.
- API tests for authentication, validation and permissions.
- State transition tests for tickets, courses, leave and invoices.
- Security tests for cross-tenant access and privilege escalation.

## 13.2 Frontend tests

- Component tests for forms and accessible states.
- Route and navigation tests.
- Permission-based rendering tests (in addition to backend tests).
- Form validation and error handling tests.
- Key user journeys using end-to-end testing where the repository supports it.

## 13.3 AI tests

- Retrieval permission tests.
- Cross-tenant isolation tests.
- Prompt-injection tests using synthetic malicious documents.
- Citation correctness tests.
- No-source / uncertainty behaviour tests.
- Provider timeout and rate-limit tests.
- Human-confirmation tests for proposed actions.
- Regression test set for common German workplace questions.

## 13.4 Test data

Use synthetic tenants, users, employees, customers, documents and tickets. Never copy real customer or employee data into development or test fixtures.

---

# 14. Deployment and environment configuration

## 14.1 Environments

- Local development.
- Test/CI.
- Staging.
- Production.

Use separate credentials, databases, storage buckets and AI provider credentials for each environment.

## 14.2 Proposed hostname plan

- Development/staging candidate: `workplace.ydevs.de` (provisional).
- Production hostname: to be decided after product naming, domain and hosting are confirmed.

Do not hard-code a hostname. Use environment configuration such as:

```dotenv
APP_BASE_URL=https://workplace.ydevs.de
APP_DEFAULT_LOCALE=de
APP_DEFAULT_TIMEZONE=Europe/Berlin
```

The actual configuration must match the environment and should not be committed with secrets.

## 14.3 Deployment checklist

- DNS records configured.
- TLS certificate installed and renewed automatically.
- Production secrets stored securely.
- Database migrations reviewed and backed up before deployment.
- Worker process configured for Messenger jobs.
- Scheduled jobs configured.
- Storage permissions configured.
- Email sending domain and authentication configured.
- Error monitoring and health checks enabled.
- Backup and restore tested.
- Security headers and rate limits enabled.
- Privacy notice, terms and data-processing documentation prepared before onboarding real customers.

---

# 15. Commercial model hypotheses

Do not build billing complexity before validating the product, but keep the architecture ready for modular subscriptions.

Possible model:

- Base platform fee per tenant.
- Per-active-user pricing.
- Optional modules (Service Desk, Time, Workplace, HR, Finance).
- AI usage allowance or metered AI usage.
- One-time setup/data migration fee.
- Optional support and integration packages.

Possible future packages (names and prices are not decided):

- Workplace Core
- Workplace Communication
- Workplace Learn
- Workplace Service
- Workplace Time
- Workplace Resources
- Workplace People
- Workplace Finance
- Workplace Enterprise

Pricing must be validated with customer interviews and pilots. Do not invent customer testimonials, savings claims or market statistics.

---

# 16. Product validation before expanding scope

Before building a new major module:

1. Interview at least 5–10 target users from the intended customer segment.
2. Identify the current process and tools.
3. Understand the business impact and urgency.
4. Confirm who owns the budget and who approves procurement.
5. Demonstrate a clickable or working prototype.
6. Ask for a pilot commitment, letter of intent or paid trial where appropriate.
7. Measure adoption and repeat usage.
8. Decide whether the module belongs in the shared platform or should remain an integration.

For the first pilot, validate these key questions:

- Do employees actually use one central dashboard?
- Do managers publish important information there?
- Can users find policies and instructions more quickly?
- Does the AI assistant provide useful, sourced answers?
- Do trainers save time creating and assigning training?
- Is there a clear willingness to pay for the core platform?

---

# 17. First GitHub Copilot task sequence

After repository inspection, work through these tasks in order. Each task should be small enough to review and test independently.

## Task 1 — Repository audit

Deliver:

- A concise map of the existing architecture.
- Current framework/library versions.
- Existing authentication, database and frontend approach.
- Existing tests and commands.
- Gaps and risks.
- Recommended implementation plan that preserves working code.

Do not modify application behaviour in this task unless required to document the current state.

## Task 2 — Architecture decision record

Done — see `docs/02-architecture/adr/0001-modular-monolith.md` and ADR-0002 to ADR-0005. The original brief was to document:

- Why the chosen architecture fits the current repository.
- Module boundaries.
- Tenant isolation strategy.
- Authentication and authorisation strategy.
- AI provider abstraction.
- Data storage and search strategy.
- Consequences and trade-offs.

## Task 3 — Shared platform foundation

Implement:

- Tenant and membership model.
- User model integration.
- Tenant context resolver.
- Tenant-aware repository/query approach.
- Permission service or framework integration.
- Audit event foundation.
- Tests for tenant boundaries.

Do not start feature modules until the tenant boundary is tested.

## Task 4 — App shell and identity screens

Implement:

- Login and reset screens using the existing auth flow.
- Responsive application layout.
- Sidebar and top bar.
- Tenant context indicator.
- User profile menu.
- Empty dashboard state.
- German translation structure.

## Task 5 — User and department administration

Implement:

- User list and detail.
- Invite flow.
- Membership management.
- Departments and teams.
- Role assignment with permission checks.
- Audit events.

## Task 6 — Announcement vertical slice

Implement end-to-end:

- Create draft.
- Select audience.
- Publish.
- Deliver notifications.
- Employee read/acknowledgement.
- Manager report.
- Tenant and audience security tests.

## Task 7 — Document vertical slice

Implement end-to-end:

- Upload and metadata.
- Permission scope.
- Background extraction.
- Approval/publication.
- Search.
- Versioning.
- Delete/re-index behaviour.
- File validation and tests.

## Task 8 — AI knowledge assistant vertical slice

Implement end-to-end:

- Provider abstraction.
- Permission-aware retrieval.
- Chat UI.
- Source citations.
- No-answer behaviour.
- Usage tracking.
- Prompt-injection tests.
- Human confirmation for proposed actions.

## Task 9 — Learning and quiz vertical slice

Implement:

- Course and lesson authoring.
- Assignment.
- Learner view.
- Question bank.
- Quiz attempt.
- Deterministic scoring.
- Progress report.
- Permissions and tests.

## Task 10 — Pilot hardening

Implement:

- Error states and monitoring.
- Accessibility fixes.
- Performance baseline.
- Security review checklist.
- Synthetic demo tenant and demo content.
- Staging deployment instructions.
- Pilot feedback capture.

---

# 18. Copy-ready master prompt for GitHub Copilot Agent

Use the following prompt in Copilot Agent. The document lives at `docs/00-product/WORKPLACE_PRODUCT_SPEC.md`; also give the agent `docs/01-rules/` and the current step file from `docs/04-steps/`.

```text
You are the senior software architect and implementation engineer for the Workplace project.

First read WORKPLACE_PRODUCT_SPEC.md completely. It is the product source of truth.

Do not attempt to implement the entire platform at once.

STEP 1 — Inspect the repository
- Inspect all relevant backend and frontend files.
- Identify framework versions, architecture, existing features, database, migrations, tests, linting and deployment conventions.
- Preserve existing working code and conventions.
- Do not assume the repository is empty.

STEP 2 — Report your findings
Provide:
1. Current architecture summary.
2. Existing technologies and versions.
3. Existing authentication and authorisation approach.
4. Current database and migration approach.
5. Existing tests and commands.
6. Gaps relative to WORKPLACE_PRODUCT_SPEC.md.
7. The smallest safe next implementation task.

STEP 3 — Agree the implementation scope
Recommend only one small milestone or vertical slice at a time. Explain which files/modules will change, what migration is required and which tests will be added. If there is no blocker, proceed with the first agreed task rather than repeatedly asking for confirmation.

NON-NEGOTIABLE ENGINEERING RULES
- Multi-tenant isolation is mandatory from the beginning.
- Every tenant-owned read/write operation must be scoped and authorised on the server.
- Never trust a client-supplied tenant ID as proof of access.
- Default to deny when permissions are unclear.
- Add automated tests for cross-tenant access.
- Keep business logic out of controllers and UI components.
- Use small, maintainable modules and explicit interfaces.
- Do not introduce microservices without a documented reason.
- Do not hard-code secrets, provider credentials, tenant IDs, hostnames or legal rules.
- Do not use real personal data in fixtures or logs.
- Apply AI retrieval permissions to the source records before returning context to a model.
- AI answers grounded in company data must include citations. If no reliable source is found, say so.
- AI must not autonomously publish, approve, reject, invoice or modify sensitive business/employee records.
- Treat documents and user-provided content as untrusted input; defend against prompt injection.
- Do not implement employee surveillance, automated hiring decisions or employee performance scoring.
- Do not invent legal compliance claims.

IMPLEMENTATION QUALITY
- Follow the versions and conventions already present in the repository.
- Validate all inputs on the backend.
- Use typed DTOs/interfaces where appropriate.
- Use database transactions for multi-record business operations.
- Add migrations and rollback considerations.
- Add meaningful tests for success, validation failure, permission denial and tenant isolation.
- Keep the UI responsive and accessible.
- Use German as the default visible language and keep translations externalised.
- Run tests, lint, static analysis and production build commands that exist in the repository.
- Fix regressions introduced by your changes.
- Update documentation when decisions change.

At the end of each task, report:
1. What was implemented.
2. Important files changed.
3. Database migrations added.
4. Tests and commands executed, with results.
5. Remaining risks or manual configuration.
6. The smallest recommended next task.

Start with repository inspection. Do not start by generating a large amount of code.
```

---

# 19. Definition of Done

A feature is not complete merely because its page renders. A feature is done only when the relevant conditions below are met:

- Business requirement and user flow are implemented.
- Backend validation is present.
- Server-side permission checks are present.
- Tenant boundaries are tested.
- Loading, empty, success and error states are handled.
- Mobile/responsive behaviour is checked.
- Accessibility basics are checked.
- Audit events exist for sensitive actions.
- Data retention/deletion implications are considered.
- Relevant unit, integration and end-to-end tests pass.
- Documentation is updated.
- No secrets or personal data are committed.

---

# 20. Final product direction

Workplace should grow into a connected digital workplace, not an oversized first release.

The complete long-term vision includes:

- Company dashboards.
- Announcements, messaging and collaboration.
- Document and knowledge management.
- Permission-aware AI assistant.
- Learning, training, quizzes and exams.
- Tasks and projects.
- Jira-like internal and customer ticketing.
- Customer portal.
- Working-time and project-hour booking.
- Attendance, absences and leave.
- Desk and meeting-room reservations.
- Employee lifecycle and HR workflows.
- Careers and recruitment portal.
- Offers, invoices, expenses and finance integrations.
- Reports, audit and enterprise integrations.

**The platform's defining promise:** one secure place where people can communicate, find trusted company knowledge, learn, coordinate work and complete everyday company processes — with AI assistance that respects permissions and keeps humans in control.

**The first delivery goal:** a small organisation can onboard its team, publish important information, share approved documents, ask the AI assistant for sourced answers, assign a learning module and see completion — safely, reliably and without unnecessary complexity.

Build the foundation correctly. Validate with real organisations. Expand module by module.
