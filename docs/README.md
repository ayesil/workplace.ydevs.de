# Workplace — Documentation Hub

> **The AI Workplace Platform** · `workplace.ydevs.de` · Product owner: Abdullatif Yeşil
>
> Every project document lives in this `docs/` folder. If it is not written here, it is not decided.

---

## 1. Quality mantra

These three lines are the filter for every decision — product, code, design and copy:

| Mantra | What it means in practice |
| --- | --- |
| **Premium quality** | Zero known bugs at a step gate. Strict types, full tests, no warnings, no "TODO later" in merged code. |
| **Award-level design** | Every screen is designed, not assembled. Tokens, motion, typography, empty states and micro-copy are deliberate. |
| **Clean & useful** | Fewer, better features. Every screen answers "what do I do next?" in under 5 seconds. |

---

## 2. Document map

| Folder | Purpose | Start here |
| --- | --- | --- |
| [00-product/](./00-product/) | What we build and why | [WORKPLACE_PRODUCT_SPEC.md](./00-product/WORKPLACE_PRODUCT_SPEC.md), [innovation-ideas.md](./00-product/innovation-ideas.md), [glossary.md](./00-product/glossary.md) |
| [01-rules/](./01-rules/) | **Binding rules** for all work | [00-golden-rules.md](./01-rules/00-golden-rules.md) |
| [02-architecture/](./02-architecture/) | How the system is structured | [architecture-overview.md](./02-architecture/architecture-overview.md), [module-map.md](./02-architecture/module-map.md), [adr/](./02-architecture/adr/) |
| [03-design/](./03-design/) | Design system and UX patterns | [design-system.md](./03-design/design-system.md) |
| [04-steps/](./04-steps/) | **Sequential delivery plan with gates** | [README.md](./04-steps/README.md), [PROGRESS.md](./04-steps/PROGRESS.md), [master-check.md](./04-steps/master-check.md) |
| [05-modules/](./05-modules/) | Detailed module specs (written at each step kickoff) | [README.md](./05-modules/README.md) |
| [templates/](./templates/) | Templates for ADRs, module specs, PRs and gate reports | — |

---

## 3. Order of authority

When two documents disagree, the higher one wins, and the lower one **must be corrected in the same change**:

1. [01-rules/00-golden-rules.md](./01-rules/00-golden-rules.md) — non-negotiable.
2. Accepted ADRs in [02-architecture/adr/](./02-architecture/adr/) — newest accepted ADR on a topic wins.
3. The other rule files in [01-rules/](./01-rules/).
4. Module specs in [05-modules/](./05-modules/) and step files in [04-steps/](./04-steps/).
5. [00-product/WORKPLACE_PRODUCT_SPEC.md](./00-product/WORKPLACE_PRODUCT_SPEC.md) — the original vision. Where the spec's stack section (§7.2) conflicts with ADR-0002/0003, **the ADRs win**.

---

## 4. How we work (in one minute)

1. Open [04-steps/PROGRESS.md](./04-steps/PROGRESS.md) and find the current step.
2. **Kickoff:** refine the step file, write or update the module spec in `05-modules/`, and record any new decisions as ADRs.
3. **Build** in small PRs that follow [01-rules/](./01-rules/). Every PR uses the [PR template](./templates/pull-request-template.md).
4. **Step gate:** tick every item in the step checklist, then run the **full** [master-check.md](./04-steps/master-check.md), which re-verifies all previous steps.
5. Write the gate report ([template](./templates/step-gate-report.md)), tag the release `step-NN-done` and update `PROGRESS.md`.
6. Only then start the next step. **No exceptions.**

---

## 5. Key facts

| Item | Value |
| --- | --- |
| Repository | `git@github.com:ayesil/workplace.ydevs.de.git` |
| Backend | PHP 8.5, Symfony (latest stable at start, pinned), Doctrine ORM, MariaDB 10.11 |
| Frontend | React + TypeScript (strict) SPA, Vite, built in CI |
| Local dev | DDEV |
| Hosting (phase 1) | All-Inkl (SSH ✅, PHP 8.5 ✅, MariaDB 10.11.19) → VPS migration in Step 13 ([ADR-0002](./02-architecture/adr/0002-hosting-allinkl-first.md)). Server details only in deploy secrets. |
| Form of address | "Sie" (a "du" variant may follow later) |
| UI languages | German (`de-DE`) first, English (`en`); content auto-translation for frontline staff |
| Docs language | English |
