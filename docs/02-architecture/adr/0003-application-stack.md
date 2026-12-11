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
- Negative: two dependency trees to keep updated (Renovate handles this), and SEO is irrelevant except for the career site and public pages. Those get server-rendered Twig pages in Step 21.

## Pinned versions (fill in at Step 00)

| Component | Version |
| --- | --- |
| PHP | 8.5.x |
| Symfony | |
| Doctrine ORM | |
| MariaDB | 10.11 (production 10.11.19) |
| Node (CI) | LTS |
| React | |
| TypeScript | |
| Vite | |
