# 03 — Frontend Rules (React + TypeScript SPA)

## 1. Stack

| Concern | Choice |
| --- | --- |
| Language | TypeScript 7, `strict: true`, `noUncheckedIndexedAccess: true`, `exactOptionalPropertyTypes: true` |
| UI library | React (current major) |
| Build | Vite. The production build runs in CI; shared hosting never runs Node. |
| Routing | TanStack Router (type-safe routes, search-param validation) |
| Server state | TanStack Query. **Fetched data lives only here.** |
| Client state | Local component state first; Zustand for small cross-cutting UI state (sidebar, command palette) |
| Forms | React Hook Form + Zod. Zod schemas are generated or derived from the OpenAPI contract where possible. |
| API client | Generated from `openapi.json` (`openapi-typescript` + a thin fetch wrapper). Never hand-write API types. |
| Styling | Tailwind CSS v4 driven **only** by design tokens (CSS variables). No arbitrary values. |
| Primitives | Radix UI primitives, wrapped in our own `@/ui` components (shadcn-style ownership) |
| Icons | Lucide, through one `<Icon>` wrapper |
| Motion | Motion (Framer Motion), through token-based presets only |
| i18n | i18next + ICU message format; namespace per module |
| Dates and numbers | `Intl` APIs + date-fns with locale. Format through shared helpers only. |
| Tests | Vitest + Testing Library, Playwright (E2E + visual), axe-core, Storybook (component workshop + interaction tests) |
| Lint and format | Oxlint with type-aware rules (tsgolint) and the `react`, `jsx-a11y`, `import`, `vitest` plugins; boundaries via `no-restricted-imports` ([ADR-0003 amendments](../02-architecture/adr/0003-application-stack.md#amendments-step-00)) + Prettier |

## 2. Folder structure

```text
frontend/
  src/
    app/            # Bootstrapping, providers, router, error boundaries
    ui/             # Design-system components (no business logic, no API calls)
    lib/            # api client, i18n, formatting, permissions, telemetry
    features/
      <module>/
        api/        # Query/mutation hooks for this module only
        components/ # Feature components
        routes/     # Route definitions + page components
        i18n/       # de.json, en.json
        types.ts
    styles/         # tokens.css (generated), globals
```

- `ui/` must not import from `features/`.
- One feature module may import another only through its `index.ts` public surface. Oxlint `no-restricted-imports` enforces this.

## 3. Component rules

- Use function components. Keep components focused; around 200 lines is a review signal, not an automatic reason to split a coherent component.
- Props are explicitly typed. No `any` and no non-null `!` without a comment.
- No business rules in components. Permission checks use `can('module.resource.action')` for **display only**; the server always re-checks.
- Every data view handles the five states: `loading` (skeleton), `empty`, `error` (with retry), `success` and `limited` (partial permissions).
- Every async action gives feedback within 100 ms (pressed state, optimistic update or spinner) and a clear success or error toast.
- Destructive actions use a confirmation dialog that names the object. An "Undo" toast is preferred where it is technically safe.
- Forms validate on blur and on submit, keep focus on the first error, and never lose user input on error.
- Lists can be filtered, sorted and searched, and they persist that state in the URL so it can be shared.
- Use keyboard shortcuts through a central registry and show them in the command palette (`⌘K` / `Ctrl+K`).

How to add a shared component, step by step: [guide](../06-guides/how-to-add-a-component.md).

## 4. Accessibility

- Use semantic HTML first. Use ARIA only when semantics cannot express the meaning.
- Focus is always visible (token `--focus-ring`) and managed in dialogs, drawers and route changes.
- Every interactive element is reachable and operable by keyboard. Hit targets are at least 24×24 px (44×44 px on touch).
- Colour never carries meaning alone; status badges have an icon and text.
- Respect `prefers-reduced-motion` and `prefers-contrast`.
- Live regions announce toasts, async results and chat messages.
- Playwright runs axe on every route; any violation fails the build.

## 5. Performance budgets

| Metric | Budget (75th percentile, mid-range laptop and mid-range Android) |
| --- | --- |
| LCP | < 2.0 s |
| INP | < 200 ms |
| CLS | < 0.05 |
| Initial JS (gzip) | < 200 KB. Routes are code-split. |
| Route chunk (gzip) | < 80 KB |
| Lighthouse (performance, a11y, best practices) | Report scores on key routes in a stable repeatable CI environment; route-specific budgets and field metrics are the release criteria |

- Images are responsive, lazy-loaded and served as AVIF/WebP.
- Virtualise lists with more than 100 rows.
- Prefetch on hover or intent for primary navigation.
- CI runs `size-limit` and Lighthouse CI; compare repeatable runs and fail on a confirmed route-budget regression. Lighthouse scores are noisy indicators and do not replace route-level budgets or manual review.

## 6. Security

- Authentication uses a same-origin **session cookie** (HttpOnly, Secure, SameSite=Lax) + a CSRF token. **No tokens in `localStorage`.**
- `dangerouslySetInnerHTML` is forbidden except inside the sanitised `RichTextView` (DOMPurify with a strict allowlist).
- A strict Content Security Policy without `unsafe-inline` scripts is set by the backend.
- Never put personal data in URLs, analytics or error-tracking breadcrumbs.

## 7. i18n and copy

- Keys are named `module.screen.element`, for example `announcements.editor.publishButton`.
- de-DE is the source language. en must be complete before a gate.
- Use ICU plurals and gender-neutral German wording where possible. The default form of address is defined in [design-system.md §9](../03-design/design-system.md#9-voice-tone-and-micro-copy).
- Never concatenate translated strings. Use placeholders.

## 8. Forbidden

- `any`, `@ts-ignore`, `oxlint-disable` without an issue link.
- `console.log` in committed code (use the `logger` wrapper).
- Fetching inside components without TanStack Query.
- Literal colours, pixel spacing or z-index values.
- Copying a `ui/` component to tweak it. Extend it through variants instead.
