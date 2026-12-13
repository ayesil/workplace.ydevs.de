# Product Strategy and Validation

> This document records the current product focus, the assumptions behind it and the evidence required before the pilot scope is fixed. It is the decision document for product priorities. The [product specification](./WORKPLACE_PRODUCT_SPEC.md) is the broader capability catalogue; the [innovation list](./innovation-ideas.md) is a proposal backlog, not a delivery commitment.

## 1. Product direction

Workplace is a modular company workspace for German and DACH small and medium-sized businesses. The long-term vision includes employee communication, knowledge, learning, service requests, time, workplace resources, HR workflows and business administration. The first release must solve a narrower problem and prove that customers use and value it.

### Current entry hypothesis

Start with frontline-heavy manufacturing, logistics and technical-service organisations. The hypothesis is that employees struggle to find current company updates, work instructions and training, especially when they have no personal work e-mail account or desktop computer.

The candidate pilot workflow is:

1. A tenant administrator creates locations, departments, teams and employee accounts.
2. An employee opens a mobile-friendly home page or shared kiosk and sees the items relevant to their role or location.
3. The employee reads a current announcement or work instruction, finds its source and completes assigned training when required.
4. An authorised manager can see completion at the permitted team or group level and follow up through an explicit workflow.

This remains a hypothesis until prospective users confirm the problem, workflow, device constraints, owner, purchasing path and integration needs. Do not treat the current target size (30–250 employees) or industry list as validated market facts.

## 2. Release focus

The step sequence remains binding in [PROGRESS.md](../04-steps/PROGRESS.md). This strategy does not skip gates or promise that every planned module belongs in release 1.0.

| Horizon | Candidate value | Guardrail |
| --- | --- | --- |
| Steps 00–04 | Secure tenant foundation, accessible shell, organisation setup, directory, notifications and navigation | Do not build business features on unverified identity, tenant or permission foundations |
| Steps 05–10 | Employee communication, knowledge, learning and a supported pilot | Pilot scope is selected from customer evidence; AI and legal-sensitive features need their own review |
| Steps 11–15 | Collaboration, infrastructure, identity federation and secrets | Adopt only when a validated pilot or operational need justifies their cost and risk |
| Steps 16–29 | Service desk, customer portal, time, workplace, people and business modules | Each module needs its own discovery, measurable outcome, module spec and gate |

The internal service desk (Step 16) and external customer portal (Step 17) are different customer problems. The service desk may support internal requests first. Add the customer portal when service providers confirm the need for external customer access. Do not use the broad roadmap as a promise to build every module.

## 3. Product discovery before commitment

Before a step's feature scope is committed, record:

- The user and the task the user needs to complete.
- The current workaround and the concrete cost or risk it creates.
- Evidence from prospective users, pilots, support requests or observed workflow. Label assumptions separately from observations.
- The primary workflow and its acceptance criteria, including failure and permission-limited paths.
- The buyer or operational owner, onboarding needs and likely system dependencies.
- The data required, its purpose, access, retention, privacy and works-council impact.
- The smallest useful release and what is deliberately deferred.
- A success signal that does not require hidden monitoring or individual productivity scoring.

Discovery evidence may be qualitative. Do not fabricate numeric thresholds to make a decision look precise. The product owner records whether the evidence is sufficient, what uncertainty remains and why the step should proceed, change or wait.

## 4. Prioritising ideas

Ideas enter development only through a step kickoff. Compare candidates using the same short record:

| Factor | Question |
| --- | --- |
| User value | Which validated user problem does this solve? |
| Reach | Which roles and organisations need it, based on evidence we have? |
| Confidence | What do we know, and what is still an assumption? |
| Cost | What ongoing support, operations, migration and security work does it add? |
| Risk | Could it expose data, affect employment or financial decisions, or create legal obligations? |
| Fit | Does it strengthen the connected-workplace promise or duplicate an existing tool? |
| Dependency | Which foundations, integrations or policy decisions must exist first? |

Security, privacy, accessibility and legal-review needs are constraints, not score discounts. When priorities change, record what moves out, why, and whether the step sequence or an ADR changes. Prefer integration with specialised systems over building a replacement for an entire ERP, HRIS, payroll or project-management suite.

## 5. Product guardrails

- A module must have an owner, a user outcome, an explicit scope boundary and an ongoing support plan.
- A module being technically possible or present in `innovation-ideas.md` is not a reason to build it.
- AI, SSO, password-vault, HR, recruitment, time, finance and customer-facing features need a risk review proportionate to their impact.
- Keep product adoption modular. A tenant must be able to operate safely without enabling unrelated modules.
- Do not use individual activity scores, hidden observation, or manager dashboards that turn ordinary workflow data into employee rankings.
- Use integrations and exports where a mature specialist system is a better owner of the record.

### Additional opportunity hypotheses

The following are useful discovery directions, not scheduled features. Check whether they are already covered by an existing idea before adding a duplicate:

- **Trusted instruction lifecycle:** show an owner and review date for important work instructions; alert the owner when a policy changes and identify which published learning material may need review.
- **Frontline access that survives real conditions:** validate sign-in without a work e-mail, shared-device sign-out, low-connectivity tasks, language needs and accessibility on kiosk-sized controls.
- **Setup readiness for tenant admins:** show which enabled modules still need an owner, policy, content, audience or integration configured. Avoid a dashboard of activity metrics about employees.
- **Safe automation operations:** show a preview of affected records, support a test run, keep a version history, allow pause/rollback where possible, and explain failed actions.
- **Customer data portability:** define a tenant export and deletion path early enough that integrations and storage do not make safe customer exit difficult.

These directions add value only if discovery confirms a user problem and an owner. They must not be added to the active step checklist without a product decision.

## 6. Revisit conditions

Revisit this strategy when pilot evidence shows that the target user, core problem or first workflow is wrong; when a customer requires a foundation not in the current sequence; or when the cost of the current roadmap exceeds the validated value. Record the change in the decision log and update affected steps, module map and ADRs in the same change.
