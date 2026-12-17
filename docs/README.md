# Workplace — Documentation Hub

> **The AI Workplace Platform** · `workplace.ydevs.de` · Product owner: Abdullatif Yeşil
>
> Every project document lives in this `docs/` folder. If it is not written here, it is not decided.

---

## 1. Quality mantra

These three lines are the filter for every decision — product, code, design and copy:

| Mantra | What it means in practice |
| --- | --- |
| **Evidence-led quality** | Required checks pass on the release commit; no open release-blocking defects; residual risks, skipped checks and recovery actions are visible. This reduces risk but cannot prove that no bugs exist. |
| **Award-level design** | Every screen is designed, not assembled. Tokens, motion, typography, empty states and micro-copy are deliberate. |
| **Clean & useful** | Fewer, better features. Every screen answers "what do I do next?" in under 5 seconds. |

---

## 2. Document map

| Folder | Purpose | Start here |
| --- | --- | --- |
| [00-product/](./00-product/) | Why we build it, for whom and what could be included | [product-strategy.md](./00-product/product-strategy.md), [WORKPLACE_PRODUCT_SPEC.md](./00-product/WORKPLACE_PRODUCT_SPEC.md), [innovation-ideas.md](./00-product/innovation-ideas.md), [glossary.md](./00-product/glossary.md) |
| [01-rules/](./01-rules/) | **Binding rules** for all work | [00-golden-rules.md](./01-rules/00-golden-rules.md), [07-quality-management.md](./01-rules/07-quality-management.md) |
| [02-architecture/](./02-architecture/) | How the system is structured | [architecture-overview.md](./02-architecture/architecture-overview.md), [module-map.md](./02-architecture/module-map.md), [adr/](./02-architecture/adr/) |
| [03-design/](./03-design/) | Design system and UX patterns | [design-system.md](./03-design/design-system.md) |
| [04-steps/](./04-steps/) | **Sequential delivery plan with evidence-based gates** | [README.md](./04-steps/README.md), [PROGRESS.md](./04-steps/PROGRESS.md), [master-check.md](./04-steps/master-check.md) |
| [05-modules/](./05-modules/) | Detailed module specs (written at each step kickoff) | [README.md](./05-modules/README.md) |
| [06-guides/](./06-guides/) | Developer how-to guides | [Add a tenant-owned resource](./06-guides/tenant-owned-resource.md) |
| [templates/](./templates/) | Templates for ADRs, module specs, PRs and gate reports | — |

---

## 3. Order of authority

When two documents disagree, the higher one wins, and the lower one **must be corrected in the same change**:

1. Accepted product-owner ADRs that explicitly amend a named rule, then [01-rules/00-golden-rules.md](./01-rules/00-golden-rules.md). No other document silently overrides a golden rule.
2. The remaining binding rule files in [01-rules/](./01-rules/).
3. Accepted ADRs in [02-architecture/adr/](./02-architecture/adr/) for architecture decisions.
4. [00-product/product-strategy.md](./00-product/product-strategy.md) for current market focus and prioritisation; [WORKPLACE_PRODUCT_SPEC.md](./00-product/WORKPLACE_PRODUCT_SPEC.md) is the broader capability catalogue.
5. Reviewed module specs in [05-modules/](./05-modules/) and active step files in [04-steps/](./04-steps/). A module spec may narrow its scope, but may not weaken rules or accepted architecture decisions.
6. [innovation-ideas.md](./00-product/innovation-ideas.md) is an uncommitted proposal backlog and never overrides the roadmap.

When two documents conflict, stop the affected work, identify the higher-authority decision, and correct the lower document in the same change. Record the correction in the gate report when it affects status or scope.

---

## 4. How we work (in one minute)

1. Read [04-steps/PROGRESS.md](./04-steps/PROGRESS.md) and the [product strategy](./00-product/product-strategy.md).
2. **Kickoff:** use the [Definition of Ready](./01-rules/07-quality-management.md#5-definition-of-ready), resolve blockers, and review the step spec and module spec.
3. **Build:** deliver one reviewable vertical slice per PR, with evidence, under [01-rules/](./01-rules/).
4. **Gate:** run checks on the exact candidate commit; close blockers, run the cumulative [master check](./04-steps/master-check.md), and record residual risks.
5. Write the gate report ([template](./templates/step-gate-report.md)), update `PROGRESS.md`, and tag only after the gate passes.
6. Start the next step only after the previous step and master check pass.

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

## 6. Current status

The current step and unresolved blockers are recorded in [PROGRESS.md](./04-steps/PROGRESS.md) and the [Step 00 gate report](./04-steps/gate-reports/step-00.md). A successful historical local run is not evidence that the current `main` commit is green.
