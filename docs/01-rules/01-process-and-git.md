# 01 — Process, Git and Collaboration Rules

## 1. Branching model

- **Trunk-based development.** `main` is always deployable and protected.
- Short-lived branches (maximum 3 days) are named `<type>/<step>-<short-topic>`, for example `feat/s05-announcement-audience` or `fix/s03-invite-expiry`.
- Branch types: `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `security`.
- Direct pushes to `main` are forbidden. Only squash merges are allowed.

## 2. Commits

- Follow [Conventional Commits](https://www.conventionalcommits.org/), for example `feat(announcements): add audience preview`.
- The scope is the module name from [module-map.md](../02-architecture/module-map.md).
- Write in the imperative mood, in English, with a subject of 72 characters or less.
- A breaking change needs a `BREAKING CHANGE:` footer and an ADR.
- AI-assisted commits keep the co-author trailer.

## 3. Pull requests

Every PR:

1. Uses [pull-request-template.md](../templates/pull-request-template.md) (copied to `.github/pull_request_template.md` in Step 00).
2. References the step and checklist items it completes, for example `S05-B3`.
3. Contains tests, docs and translations for the change.
4. Includes screenshots or a short screen recording for UI changes in light **and** dark mode, on desktop **and** mobile.
5. Passes CI with zero warnings.
6. Is reviewed. The reviewer can be a human or a Copilot code-review pass followed by a human read-through for security-sensitive code.

## 4. Versioning and releases

- SemVer for the product: `0.<step>.<patch>` until the pilot release (Step 10 = `1.0.0`).
- Every completed step is tagged `step-NN-done` on the commit that passed the gate.
- `CHANGELOG.md` is generated from Conventional Commits.

## 5. Step workflow (summary)

```text
Kickoff ─► Module spec + ADRs ─► Build in small PRs ─► Step checklist ✓
        ─► Master check (all previous steps) ✓ ─► Gate report ─► Tag ─► Next step
```

Details: [04-steps/README.md](../04-steps/README.md).

## 6. Definition of Ready (before a PR starts)

- [ ] The step item is clear and has acceptance criteria.
- [ ] Permissions, tenancy and audit impact are known.
- [ ] UI states (loading, empty, error, success, limited) are sketched.
- [ ] Translation keys are planned.
- [ ] Data retention for new personal data is defined.

## 7. Definition of Done (per PR)

- [ ] The behaviour works end to end (DB → API → UI).
- [ ] Unit, integration and API tests cover the happy path, validation errors, permission denial and tenant isolation.
- [ ] E2E tests cover the main journey if the PR adds or changes one.
- [ ] Static analysis, lint, type check and build are green with zero warnings.
- [ ] The UI is checked in light and dark mode, at 360 px, 768 px and 1440 px, by keyboard only and with axe (zero violations).
- [ ] de and en translations are complete.
- [ ] Audit events exist for sensitive actions.
- [ ] Docs, ADRs, the module spec and the OpenAPI contract are updated.
- [ ] No secrets, no real personal data and no debugging leftovers (`dump`, `dd`, `console.log`).

## 8. Documentation rules

- All documentation lives in `docs/`. The root `README.md` contains only a short project intro and quick start that link into `docs/`.
- Use Markdown with relative links. Diagrams use Mermaid so they stay diffable.
- Every doc starts with a one-paragraph purpose statement.
- Outdated docs are bugs. If you find one, fix it or open an issue.
- `.github/copilot-instructions.md` is a thin pointer to `docs/01-rules/`. It must not duplicate the rules.

## 9. Working with AI coding agents

- Give the agent the step file, the relevant module spec and the rules folder as context.
- One agent task = one checklist item or one vertical slice.
- Review agent output like a junior developer's PR: check tenancy, permissions, tests and translations.
- Agents must report the commands they ran and what they could not run (golden rule G51).
