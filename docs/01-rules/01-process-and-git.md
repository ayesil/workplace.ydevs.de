# 01 — Process, Git and Collaboration Rules

## 1. Branching model

- **Trunk-based development.** `main` is always deployable and protected.
- Short-lived branches (maximum 3 days) are named `<type>/<step>-<short-topic>`, for example `feat/s05-announcement-audience` or `fix/s03-invite-expiry`.
- Branch types: `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `security`.
- Direct pushes to `main` are forbidden (branch protection: pull request required). A pull request is merged only after a green full `bin/check` on its final commit ([ADR-0009](../02-architecture/adr/0009-local-quality-gate.md)).
- Feature PRs are **squash-merged**. The **step-final PR** that closes a step gate is merged with a **merge commit**, because the gate report cites its commit SHAs as evidence.
- While there is a single developer, `main` requires no approving review; the local quality gate (`bin/check`) and an AI or human code review replace it. Re-enable required approvals when a second developer joins.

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
5. Has a green full `bin/check` on its final commit with zero warnings; the description contains the `bin/check ... PASSED on <sha>` line.
6. Is reviewed. R0/R1 changes receive a reviewer read-through and automated checks. R2 changes receive an independent review by someone other than the implementer with relevant security or domain expertise. AI review can find issues but does not count as independent approval.

## 4. Versioning and releases

- SemVer for the product: `0.<step>.<patch>` until the pilot release (Step 10 = `1.0.0`).
- Every completed step is tagged `step-NN-done` on the commit that passed the gate.
- `CHANGELOG.md` is generated from Conventional Commits with `ddev exec npm --prefix frontend run changelog`; review the generated section before committing it.

## 5. Step workflow (summary)

```text
Kickoff ─► Module spec + ADRs ─► Build in small PRs ─► Step checklist ✓
        ─► Master check (all previous steps) ✓ ─► Gate report ─► Tag ─► Next step
```

Details: [04-steps/README.md](../04-steps/README.md).

## 6. Definition of Ready (before a PR starts)

- [ ] Step ID, user outcome and observable acceptance criteria are clear.
- [ ] Risk class, permissions, tenancy, audit and data classification are known.
- [ ] UI states, mobile behavior, accessibility and de/en copy are planned for UI work.
- [ ] Personal-data purpose, access, retention, export and deletion impact are defined.
- [ ] Migration, compatibility, rollback/recovery and operations impact are understood where relevant.
- [ ] Verification plan and synthetic test data are stated; blocking decisions are resolved.

## 7. Definition of Done (per PR)

Use the [Definition of Done and risk model](./07-quality-management.md#6-definition-of-done). A PR reports the evidence that applies to its risk class. Code changes include the relevant automated tests; documentation-only changes use documentation checks. No applicable check may be silently skipped.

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
