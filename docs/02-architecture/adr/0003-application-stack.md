# ADR-0003 — Application stack: Symfony API + React/TypeScript SPA

- **Status:** Accepted
- **Date:** 2026-12-11
- **Deciders:** Abdullatif Yeşil
- **Step:** S00

## Context

The product needs a premium, highly interactive UI: dashboards, chat, AI assistant, drag & drop boards, floor plans, a command palette and offline-capable clock-in. The backend must run on PHP 8.5 shared hosting with MySQL.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Symfony + Twig + Turbo/Stimulus/Live Components | No Node in production, server-rendered | Harder to reach the "award-level" interaction quality for chat, boards and the AI UI; smaller component ecosystem |
| Inertia-style hybrid | Single routing model | Less mature for Symfony; couples UI and backend deploys |
| **Symfony JSON API + React/TS SPA (Vite)** | Best component ecosystem (Radix, TanStack, Motion), type-safe contract via OpenAPI, PWA-capable, API reusable for mobile and the public API | Two toolchains; needs disciplined contract management |

## Decision

- **Backend:** PHP 8.5, latest stable Symfony (pinned at Step 00; record the exact version here), Doctrine ORM 3, Messenger, Scheduler, Workflow, Security, RateLimiter, Uid, Validator, Serializer, Nelmio API Doc (or an equivalent) for OpenAPI 3.1.
- **Frontend:** React + TypeScript (strict), Vite, TanStack Router + Query, React Hook Form + Zod, Tailwind CSS v4 with design tokens, Radix primitives, Motion, i18next, Storybook, Vitest, Playwright.
- **Contract:** the generated `openapi.json` is committed. The TS client is generated from it. CI fails on drift.
- **Auth:** same-origin session cookie + CSRF (no JWT in the browser).
- **Repo layout:** a single repository with `/` (Symfony) and `/frontend` (Vite). The build output goes to `public/app/`.
- **Node** is used only locally (DDEV add-on) and in CI. It never runs on the server.

## Consequences

- Positive: premium UX, a reusable API (mobile app and public API later) and a strong type chain DB → PHP DTO → OpenAPI → TS.
- Negative: two dependency trees to keep updated (Renovate handles this), and SEO is irrelevant except for the career site and public pages. Those get server-rendered Twig pages in Step 23.

## Pinned versions (Step 00, 2226-12-11)

| Component | Version |
| --- | --- |
| PHP | 8.5 (DDEV 8.5.13; All-Inkl `/usr/bin/php85`) |
| Symfony | 8.2.2 (security release of 2026-12-16; was 8.2.1) (standard support until 07/2027; plan the 8.4 LTS upgrade) |
| Doctrine ORM | 3.8.0 |
| MariaDB | 10.11 (production 10.11.19) |
| PHPUnit / PHPStan | 13.5.2 / 2.4.0 |
| Deployer | 8.0.5 |
| Node (DDEV, CI) | 24 LTS |
| React | 19.3.1 |
| TypeScript | 7.0.2 (Go-based compiler) |
| Vite / Vitest | 8.4.2 / 5.1.2 |
| TanStack Router / Query | 1.171.0 / 5.108.7 |
| Oxlint | 1.97.0 (type-aware, tsgolint) |
| Playwright | 1.66.0 |

## Amendments (Step 00)

- **Linter: Oxlint instead of ESLint.** TypeScript 7 is the scaffolded default. Oxlint's type-aware engine (tsgolint) runs on TypeScript 7 and covers almost all typescript-eslint type-aware rules, plus `react`, `jsx-a11y`, `import` and `vitest` rules. Module boundaries are enforced with `no-restricted-imports` in `frontend/.oxlintrc.json`. [Frontend rules](../../01-rules/03-frontend-rules.md) are updated accordingly.
- **OpenAPI type generation runs in an isolated package** (`frontend/tools/openapi-codegen`), because `openapi-typescript` needs the TypeScript 5 JS API. The generated `schema.d.ts` is plain TypeScript and is checked by TS 7. Revisit when `openapi-typescript` supports TypeScript 7.
- **Build path:** Vite builds to `public/app/` with base `/app/`. `SpaController` serves `public/app/index.html` for every non-API route.
- **Symfony 8.2 configuration** uses one root key per component (`messenger:`, `cache:`, `scheduler:` ...), see `AGENTS.md`.
