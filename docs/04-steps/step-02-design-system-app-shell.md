# Step 02 — Design system & app shell

> **Goal:** A token-driven, accessible component library documented in Storybook, a responsive app shell (sidebar, top bar, mobile bottom bar, context panel) and polished auth and error screens wired to the Step 01 API — in light, dark and high-contrast, in German and English.
> **Why now:** Every later module renders inside the shell and is assembled from these components. If tokens, components, states and accessibility are not fixed now, each module invents its own and the "Calm Precision" quality bar is lost forever.
> **Prerequisites:** Steps 00–01 ✅ · Master check passed
> **Modules touched:** Shared (frontend `src/ui`, `src/styles/tokens`, `src/app/shell`), Identity (auth screens, frontend only), Tenant (accent colour + logo setting)
> **Ideas included:** — (prepares I-02 kiosk density and I-03 `TranslationToggle` placement; the shell reserves slots for the Step 04 command palette, inbox and create button)
> **Module spec:** baseline is [03-design/design-system.md](../03-design/design-system.md); no separate module spec. Decisions go into an ADR for the token pipeline and the [design system](../03-design/design-system.md) itself.

---

## Scope

**In scope**

- Token pipeline: W3C Design Tokens (`tokens.json`) → Style Dictionary → CSS variables for light, dark and high-contrast + Tailwind theme + Storybook theme
- Three **theme presets** (`calm-teal` default, `graphite-indigo`, `warm-sage`), each with light, dark and high-contrast variants; the tenant sets the default, every user may choose another (decided 2026-12-18). A new preset is one token block.
- Subtle **module colours** (`--color-module-<key>`) for the sidebar icon and the page-header rule only (decided 2026-12-18)
- Tenant accent colour with an auto-generated accessible scale and a contrast guard; it replaces the accent of the active preset, the neutrals stay; tenant logo
- Self-hosted Inter (variable) and the decision on an optional display face
- Component library per [design system §5](../03-design/design-system.md#5-components-built-in-step-02-extended-per-step): foundations, actions, basic inputs, feedback, overlays, navigation, plus the minimal data-display set the shell needs (`Card`, `Badge`, `Avatar`, `List`)
- Storybook with a docs page, every variant/state, keyboard spec, axe test and visual baselines per component
- App shell: collapsible sidebar, top bar (with reserved slots), mobile bottom tab bar, right context panel, page anatomy
- Styled auth screens (login, MFA challenge, MFA enrolment, forgot/reset password, invite accept, session expired) wired to the Step 01 API
- Error pages 403, 404, 500 and offline; global error boundary
- i18n infrastructure (ICU messages, de-DE + en, formatting helpers, missing-key check)
- Theme, density and reduced-motion handling (system default, stored locally until Step 04 persists preferences)
- Lighthouse CI budgets and visual regression in CI
- Illustration style guide and the first set of empty/error illustrations
- "Sie" copy rules applied (decided 2026-12-11); address-sensitive strings isolated so that a later "du" variant is cheap

**Out of scope (deferred)**

- Advanced inputs `DatePicker`, `DateRangePicker`, `TimePicker`, `MoneyField`, `NumberField`, `FileDrop`, `MentionInput`, `AudiencePicker` → built in the step that first needs them (Step 03/04/05; each gets the same Storybook standard)
- `RichTextEditor` (Tiptap, sanitised) → Step 05
- `DataTable`, `Timeline`, `Calendar`, `Kanban`, `Chart`, `MetricTile` → Steps 03, 04, 12, 27
- `CommandPalette` behaviour, notifications bell content, Unified Inbox, create menu content → Step 04 (Step 02 only reserves the slots)
- AI components (`AiPanel`, `CitationChip`, …) → Step 05 (`AiBadge`, `TranslationToggle`) and Step 07 (the rest)
- Persisting theme/density/language preferences server-side → Step 04
- Invitation creation and accounts without email (personnel number + PIN login) → Step 03 (Step 02 builds the invite-accept screen against a stubbed contract)
- Kiosk mode shell → Step 21; RTL layouts and Arabic UI → backlog (logical CSS properties now)
- Branding beyond accent + logo, custom domains → Step 29

## Deliverables

1. `frontend/src/styles/tokens/tokens.json` + build script producing `tokens.css` (light, dark, high-contrast), the Tailwind preset and the Storybook theme; ADR "Token pipeline and theming".
2. `frontend/src/ui` component library with Storybook deployed to staging (`/storybook`, basic-auth protected).
3. App shell in `frontend/src/app/shell` used by every authenticated route, responsive from 360 px.
4. Styled auth flows and error pages wired to Step 01 endpoints, E2E-tested.
5. CI jobs: token contrast test, visual regression (light/dark/high-contrast × 360/1440), Lighthouse CI, Storybook axe run, i18n completeness check.
6. Illustration style guide + first illustration set; updated [design system](../03-design/design-system.md) with all Step 02 decisions.

---

## Checklist

### P — Product & spec

- [x] S02-P01 Design system baseline reviewed and extended: every open item in [design-system.md](../03-design/design-system.md) for Step 02 (display face, final accent and AI violet values, address form) decided or carried as `TODO(decision)` with a date. _Done: Display face: none (Inter optical size). Accent per preset and AI violet final in design system §2.1. Address form „Sie“._
- [x] S02-P02 Form of address **"Sie"** (decided 2026-12-11) applied in all copy. Address-sensitive strings are isolated in their own i18n namespace or key suffix so that a later tenant-level "du" variant needs no refactoring. Documented in design system §9. _Done: All copy uses „Sie“. A later „du“ variant is an additional German resource bundle that overrides only address-sensitive keys and falls back to `de`; components need no change (design system §9)._
- [x] S02-P03 Navigation information architecture defined: sidebar groups (Arbeiten, Wissen, Organisation, Verwaltung), order rules, which items are hidden by entitlement or permission, mobile bottom-bar items (Home, Inbox, Search, AI, Menu). _Done: Design system §3 and `app/shell/navigation.ts` (groups, order, permission and entitlement filter, mobile bar)._
- [x] S02-P04 Auth flow copy written in de + en (login, MFA, reset, invite accept, session expired, locked out) and reviewed for B1-level clarity; generic login error never hints at account existence. _Done: de + en in the identity namespace; login error is generic. Product owner reads the copy at the gate review._
- [x] S02-P05 Error page copy (403, 404, 500, offline) written: what happened, why, what to do; 404 and cross-tenant 404 are indistinguishable. _Done: `app/shell/i18n` `errors.*`; 404 and cross-tenant 404 render the same page._
- [x] S02-P06 Illustration style guide (monoline, two-tone neutral + accent, 24-unit grid, no robots/brains) approved and the first set (empty, not found, no permission, error, offline, success) commissioned or drawn. _Done: Style guide in design system §7; six in-house drawings in `ui/Illustration.tsx` (Storybook UI/Data display → Illustrations)._
- [x] S02-P07 Component inventory for Step 02 listed with owner, status and the step that adds each deferred component. _Done: Inventory table with status, owner and target step in design system §5._

### B — Backend

- [x] S02-B01 Tenant branding settings: `branding.accent_colour` (hex) and `branding.logo` (SVG/PNG, max 200 KB, stored via a temporary local storage adapter until Files in Step 04) with validation; `GET /api/v1/tenant/branding` (any member) and `PUT /api/v1/tenant/branding` (`tenant.branding.manage`). _Done: `BrandingController` GET/PUT `/api/v1/tenant/branding`, logo GET/POST/DELETE; logo in the default storage (`var/storage`). `BrandingTest`._
- [x] S02-B02 Server-side contrast guard: an accent colour whose generated scale cannot reach 4.5:1 for text on accent and 3:1 for non-text against both light and dark backgrounds is rejected with a 422 Problem Details (`tenant.branding.accent_contrast_insufficient`) that suggests the nearest passing colour. _Done: `AccentColour` (OKLab); 422 `accent-contrast-insufficient` with `suggestion`. `AccentColourTest`, `BrandingTest`._
- [x] S02-B03 Uploaded SVG logos are sanitised (no scripts, no external references, no `foreignObject`) or rasterised; PNG dimensions limited; files served with `Content-Type` from detection, not the client. _Done: `LogoSanitiser`: type from content (finfo), SVG allow-list, PNG ≤ 1024 px, ≤ 200 KB; served with the API CSP. `LogoSanitiserTest`._
- [x] S02-B04 `GET /api/v1/auth/invitations/{token}` (public, rate-limited) returns only tenant name, logo and inviter display name for a valid token, and a generic 404 otherwise; contract agreed with Step 03 and stubbed in fixtures. _Done: `InvitationController` + `Invitations` contract, `NoInvitations` until Step 03, `FixtureInvitations` in tests; limiter `invitation_ip` 20/h. `BrandingTest::testInvitationLookup…`._
- [x] S02-B05 `GET /api/v1/i18n/{locale}` is **not** added; translations are bundled at build time. Server Problem Details translation keys are listed in a generated file consumed by the SPA so every server error has de + en text. _Done: `ProblemCatalogue` → `app:problems:dump` → `lib/api/problems.json`; `lib/problems/i18n` has de + en for every slug; `i18n-check` and `ProblemCatalogueTest` fail on a gap._
- [x] S02-B06 Audit events for `branding.updated` (old/new accent colour, old/new preset, logo changed yes/no; no file content). _Done: `AuditAction::BrandingUpdated` with metadata allow-list; asserted in `BrandingTest`._
- [x] S02-B07 Tenant default preset `branding.preset` (`calm-teal` · `graphite-indigo` · `warm-sage`, validated against the preset list) in `GET/PUT /api/v1/tenant/branding`; unknown presets → 422. _Done: `ThemePreset` enum (equal to `tokens.json`, `ThemePresetTest`); 422 `unknown-preset`._

### F — Frontend & design

- [x] S02-F01 `tokens.json` in W3C Design Tokens format holds every colour, type, space, radius, elevation, z-index, duration and easing token from the design system §2; Style Dictionary builds `tokens.css` with `[data-theme="light|dark|high-contrast"]` and `prefers-color-scheme` defaults. _Done: `frontend/src/styles/tokens/tokens.json` (DTCG) holds palettes, colour roles per theme, module colours, type, space, radius, border, size, container, breakpoint, shadow, z-index, duration and easing tokens. `npm run tokens` (Style Dictionary 5) writes `tokens.css` with `[data-preset][data-theme]` blocks and `:root:not([data-theme])` defaults for `prefers-color-scheme` and `prefers-contrast`._
- [x] S02-F02 Tailwind preset maps only token variables; arbitrary values (`[#…]`, `[13px]`) and raw colour utilities are blocked by a lint rule (stylelint + Oxlint) and CI fails on a violation (G40). _Done: `tailwind-theme.css` resets the Tailwind theme (`--*: initial`) and maps only token variables. `npm run lint:tokens` (part of `npm run qa`, so of `bin/check`) runs `scripts/token-lint.ts` (arbitrary values, raw palette utilities, inline styles, literal colours in TS/TSX) and stylelint (hex, named colours, colour functions, length and time units, raw z-index and shadows in CSS). Both were proven to fail on a probe file. Oxlint has no rule for class strings, so the token-lint script takes that part._
- [x] S02-F03 Tenant accent: `generateAccentScale(hex)` produces the accent scale for light, dark and high-contrast; the same contrast algorithm as S02-B02 runs client-side for the live preview; the accent never overrides `--color-ai` or semantic colours. _Done: `lib/theme/accent.ts` (`accentScale`, `applyAccent`); live check on the branding page; only `--color-accent*` roles change. Vectors shared with PHP (`accent.test.ts`)._
- [x] S02-F04 Inter variable font self-hosted (WOFF2, latin + latin-ext subsets for Turkish/Polish names), `font-display: swap`, preloaded; no request to any third-party font CDN (checked in CI). _Done: `src/assets/fonts` (latin + latin-ext, OFL), `font-display: swap`, preload injected with the hashed name (vite plugin); E2E `shell.spec.ts` fails on any request to another origin._
- [x] S02-F05 Foundations built: `Icon` (Lucide, 16/20/24, decorative vs. labelled), `Text`, `Heading` (balanced wrap), `VisuallyHidden`, `Stack`, `Grid`, `Divider`. _Done: `ui/Icon.tsx`, `Typography.tsx`, `Layout.tsx`._
- [x] S02-F06 Actions built: `Button` (primary, secondary, ghost, danger, AI; s/m/l; loading keeps width and announces busy), `IconButton` (mandatory accessible label), `SplitButton`, `Link` (internal router link vs. external with indicator). _Done: `ui/Button.tsx`, `ui/Link.tsx`; `ui.test.tsx` covers loading and labels._
- [x] S02-F07 Basic inputs built with shared `Field` wrapper (label, description, error, required marker, `aria-describedby`): `TextField`, `TextArea`, `Select`, `Combobox`, `MultiSelect`, `Checkbox`, `Radio`, `Switch`, `PasswordField` (show/hide, strength hint without composition rules), `OtpField` (6 digits, paste support, `autocomplete="one-time-code"`). _Done: `ui/Field.tsx` (+ `FileField`), `Select.tsx`, `Combobox.tsx`, `Choice.tsx`; keyboard tests in `ui.test.tsx`._
- [x] S02-F08 Feedback built: `Toast` (polite live region, pause on hover/focus, max 3), `Banner`, `InlineAlert`, `Progress`, `Skeleton` (layout-accurate presets), `EmptyState`, `ErrorState` (with retry), `PermissionNotice`. _Done: `ui/Feedback.tsx`, `Toast.tsx` (max 3, F6)._
- [x] S02-F09 Overlays built on accessible primitives (focus trap, return focus, `Escape`, inert background): `Dialog`, `ConfirmDialog` (danger variant with typed confirmation option), `Drawer`, `Popover`, `Tooltip` (not for essential info), `DropdownMenu`, `ContextMenu`. _Done: `ui/Dialog.tsx` (Radix; focus returns to the opener), `Popover.tsx`, `Menu.tsx`._
- [x] S02-F10 Navigation built: `Sidebar`, `TopBar`, `Tabs` (roving tabindex), `SegmentedControl`, `Breadcrumbs`, `Pagination`, `Stepper`; minimal data display for the shell: `Card`, `Badge`/`StatusBadge`, `Avatar`/`AvatarGroup` (initials fallback, no external image hosts), `List`. _Done: `ui/Navigation.tsx`, `ui/Data.tsx`, shell `Sidebar`/`TopBar`; avatars accept same-origin pictures only._
- [x] S02-F11 Every component has a Storybook story for each variant and state, a docs page (usage, do/don't, keyboard spec, content guidelines), light/dark/high-contrast toggles and uses logical CSS properties only (`margin-inline`, `inset-inline`). _Done: Stories with autodocs (usage, do/don't, keyboard) for every component; preset/theme toolbar; story test runs axe and play functions; stylelint enforces logical properties._
- [x] S02-F12 App shell: collapsible sidebar (state remembered locally, keyboard toggle, collapsed shows icons with tooltips), groups filtered by `can()` and enabled modules from `/api/v1/me`, active route marked with `aria-current="page"`. _Done: `app/shell/Sidebar.tsx`; `shell.test.tsx`, E2E `shell.spec.ts`._
- [x] S02-F13 Top bar: tenant logo/name, reserved slots for search/`⌘K`, create button, notifications, AI button (rendered disabled/hidden until their step), avatar menu (profile placeholder, security page from Step 01, theme switch, language switch, logout) and tenant switcher from Step 01. _Done: Tenant logo/name, user menu (appearance, security, shortcuts, theme, language, sign-out), tenant switcher. Search, create, notifications, AI and the profile entry stay hidden until their step (no dead controls)._
- [x] S02-F14 Mobile (< 768 px): bottom tab bar with Home, Inbox, Search, AI, Menu (placeholders hidden until their step), floating create slot, safe-area insets, touch targets ≥ 44 × 44 px, no horizontal scroll at 360 px. _Done: Bottom bar (Start, Menu; others hidden until their step), menu drawer, safe-area inset, 44 px targets; E2E at 360 px without horizontal scroll (pseudo-locale)._
- [x] S02-F15 Right context panel: resizable on desktop (width within token bounds), full-screen sheet on mobile, opened via route state so it is linkable and survives reload, closes with `Escape` and returns focus. _Done: `ContextPanel.tsx` + `?panel=`; resize by pointer and arrows within token bounds; `shell.test.tsx`, E2E reload and Escape._
- [x] S02-F16 Page anatomy component `PageLayout` (breadcrumb → title + one primary action + secondary actions menu → filters → content) and container widths (reading 720, form 640, fluid to 1440) used by every page. _Done: `ui/PageLayout.tsx`; app pages use it; `ResourcePage` template story._
- [x] S02-F17 Skip link ("Zum Inhalt springen"), landmark regions (`header`, `nav`, `main`, `aside`), route-change focus management and a polite route announcement for screen readers. _Done: `SkipLink` on public and shell pages, landmarks, `RouteAnnouncer` moves focus to the `h1`; E2E keyboard test._
- [x] S02-F18 Auth screens restyled and wired to Step 01: login, MFA challenge (TOTP + recovery code), MFA enrolment (QR + manual key + recovery code download), forgot password, reset password, session expired; all with loading, error, rate-limited (429 with countdown from `Retry-After`) and success states. _Done: Login, MFA (OTP boxes + recovery code), enrolment (QR, key, codes download), forgot, reset, session expired; 429 countdown (`useRetryCountdown`)._
- [x] S02-F19 Invite-accept screen: shows tenant name/logo, set display name and password, accept terms placeholder (to be reviewed), handles invalid/expired token with a generic message; works against the stubbed contract and the real endpoint once Step 03 ships. _Done: `/invite#token`; E2E with route mocks, Vitest for invalid token and terms._
- [x] S02-F20 Error pages: 403 (`PermissionNotice` + "Zur Startseite"), 404 (same for unknown and cross-tenant IDs), 500 (request ID shown for support, retry), offline (detected via `navigator.onLine` + failed fetch, auto-retry on reconnect); global React error boundary per route. _Done: `app/shell/ErrorPages.tsx`; router `defaultErrorComponent`; offline chunk failures no longer reload the page (`lazyPage`), retry reloads the route; E2E 403/404/offline._
- [x] S02-F21 i18n: ICU MessageFormat with `de-DE` default and `en`; `Intl` helpers for dates, relative times (absolute in tooltip), numbers and currency; `lang` attribute follows the UI language; `hyphens: auto` for German; no hard-coded strings (lint rule). _Done: ICU via `i18next-icu`, `lib/format.ts`, `ui/RelativeTime.tsx` (absolute time in tooltip), `<html lang>` sync, `hyphens: auto`, `npm run lint:strings`._
- [x] S02-F22 Theme handling: system / light / dark / high-contrast, plus density comfortable/compact and reduced motion (`prefers-reduced-motion` → opacity fades only); applied before first paint (no flash of the wrong theme). _Done: System/light/dark/high-contrast, density, reduced motion before first paint (`theme-boot.js`); switch in the user menu and on `/me/appearance`._
- [x] S02-F23 Every data view template (`ResourcePage` example in Storybook) demonstrates the five states — skeleton loading, helpful empty, recoverable error, success, permission-limited (G41). _Done: `ui/ResourcePage.stories.tsx` with all five states._
- [x] S02-F24 Motion tokens used through a small `motion` helper; dialogs, drawers and toasts animate with `--duration-base`/`--ease-out`; no looping animation anywhere. _Done: `ui/motion.ts`; overlays and toasts use `--duration-base`/`--ease-out`; no looping animation (spinner removed)._
- [x] S02-F25 Theme presets: `tokens.json` defines `calm-teal`, `graphite-indigo` and `warm-sage` (neutral scale + accent per light/dark/high-contrast) applied with `[data-preset]`; `--color-ai` and semantic colours are shared by all presets. The active preset is the user's choice, else the tenant default, else `calm-teal`; the user's choice is stored locally until Step 04 persists preferences. Adding a preset needs only a token block (the contrast test and Storybook pick it up automatically). _Done: User choice > tenant default (`branding.preset`) > `calm-teal`; E2E switches as tenant default and as user._
- [x] S02-F26 Module colours: `--color-module-<key>` per preset and theme (low saturation, ≥ 3:1 as non-text against the sidebar surface), registered with the navigation item; used only for the sidebar icon and the page-header rule, never for buttons, links or status. _Done: `data-module` on nav items and `PageLayout`; only icon and header rule._

### A — AI

- [x] S02-A01 `--color-ai` token, the sparkle glyph and `Button` AI variant exist and are documented as "AI-only" (never used for non-AI meaning) so AI is visibly labelled from Step 05 onward (G25). _Done: `--color-ai`, `Sparkles` glyph, `Button` variant `ai` and Badge tone `ai`, documented as AI-only (design system §2.1, Button story)._
- [x] S02-A02 N/A for AI behaviour — no AI calls in this step; the context panel reserves the slot for the assistant (Step 07). _Done: N/A: no AI calls; the context panel has the slot (`PANELS`)._

### S — Security & privacy

- [x] S02-S01 Cross-tenant tests for tenant branding (`GET/PUT /api/v1/tenant/branding` always resolves the active tenant; a TenantB logo URL from TenantA session → 404). _Done: `BrandingTest::testEachTenantSeesOnlyItsOwnBranding` (logo of tenant A → 404 for tenant B)._
- [x] S02-S02 Permission tests: `PUT /api/v1/tenant/branding` → 403 without `tenant.branding.manage`, 401 without session; invitation lookup is rate-limited (429). _Done: 403 without `tenant.branding.manage`, 401 without session, 429 on the invitation lookup (`BrandingTest`, `RouteAccessTest`)._
- [x] S02-S03 Content Security Policy tightened for the SPA: no `unsafe-inline` scripts, style hashes/nonces for the theme bootstrap script, `font-src 'self'`, `img-src 'self' data:`; CSP violations fail E2E tests. _Done: Style nonce per response (`SpaController`, `SecurityHeadersSubscriber`), zod `jitless`; every E2E test fails on a `securitypolicyviolation` (`e2e/fixtures.ts`)._
- [x] S02-S04 Malicious SVG test set (script, `onload`, external `href`, XXE) is rejected or neutralised by the logo pipeline. _Done: `LogoSanitiserTest` (script, onload, external href, javascript:, foreignObject, style, XXE)._
- [x] S02-S05 No personal data in Storybook, screenshots or visual baselines — only synthetic names from a fixed fixture list (G14); `returnTo` parameters accept only same-origin paths (open-redirect test). _Done: Synthetic names only (`storybook/fixtures.ts`; E2E company names masked in baselines); `safeReturnTo` test._
- [x] S02-S06 Audit event for branding changes asserted in an API test; `PersonalData` registry unchanged or extended with justification (no new personal fields expected). _Done: Audit asserted in `BrandingTest`; no new personal fields (the invitation preview data belongs to Step 03)._

### T — Tests

- [x] S02-T01 Token contrast test: every text/background and non-text pair defined in the token matrix meets the design-system thresholds in light, dark and high-contrast; runs in CI. _Done: `contrast.test.ts` checks 25 text pairs (≥ 4.5:1, high-contrast ≥ 7:1) and 44 non-text pairs including all 18 module colours (≥ 3:1, high-contrast ≥ 4.5:1) for every preset and theme; lowest light-theme text ratio 5.57:1._
- [x] S02-T02 Component unit tests (Vitest + Testing Library) for behaviour and keyboard interaction of every interactive component; axe (via Storybook test runner) passes with zero violations on every story. _Done: `ui/ui.test.tsx` (17 behaviour tests), `storybook/stories.test.tsx` (axe + play on every story)._
- [x] S02-T03 Visual regression (Playwright screenshots or Chromatic-equivalent self-hosted) for every story in light, dark and high-contrast and for the shell at 360/768/1024/1440 px; baselines changed only intentionally in the PR. _Done: `playwright.visual.config.ts`: every story × 3 themes, login and home × 360/768/1024/1440 × 3 themes; in `bin/check`._
- [x] S02-T04 Lighthouse CI on login, shell home and 404: Performance ≥ 90 (mobile profile), Accessibility 100, Best Practices ≥ 95; JS budget from [frontend rules](../01-rules/03-frontend-rules.md#performance-budgets) enforced; CLS < 0.05. _Done: `npm run lighthouse` in `bin/check`: login 1.0/1.0/1.0, 404 1.0/1.0/1.0, home 0.97/1.0/1.0 (perf/a11y/best practices), CLS budget 0.05._
- [x] S02-T05 i18n completeness check: every key exists in de and en, no unused keys, ICU syntax valid; pseudo-locale build (`en-XA`, +40 % length) renders the shell without truncation. _Done: `i18n-check` (parity, unused keys, ICU syntax, argument parity, problem texts); E2E pseudo-locale at 360 px._
- [x] S02-T06 Playwright E2E `@step-02`: login → shell → open/close context panel → switch theme → switch language → logout; login with MFA; reset password via Mailpit; invite accept (stub); 403 and 404 pages; offline page via network emulation. _Done: `e2e/shell.spec.ts` + `identity.spec.ts` (MFA, reset via Mailpit) in Chromium, WebKit and mobile._
- [x] S02-T07 Keyboard-only E2E: the full login → navigate sidebar → open dialog → close path works without a mouse with visible focus at every step. _Done: `shell.spec.ts` › works with the keyboard only._
- [x] S02-T08 Manual screen-reader pass (VoiceOver macOS/iOS, NVDA) on auth screens, shell and error pages documented in the gate report. _Moved: to S03-T08 by product-owner decision on 2026-12-18 (no time for the manual pass now; one pass covers the Step 02 and Step 03 screens). Automated evidence until then: axe on every story and route, keyboard-only E2E, route announcements and focus tests._
- [x] S02-T10 Preset tests: the contrast matrix runs for every preset × theme (and the module colours as non-text); E2E switches the preset as a user and as tenant default; no flash of the wrong preset on reload. _Done: Contrast matrix for 3 presets × 3 themes incl. module colours; E2E preset as tenant default and as user, no flash on reload._
- [x] S02-T09 Accent-colour tests: a list of known passing/failing colours is accepted/rejected identically by backend (PHPUnit) and frontend (Vitest). _Done: `tests/Fixtures/Branding/accent-colours.json` read by `AccentColourTest` and `accent.test.ts`._

### O — Ops & DevOps

- [x] S02-O01 Token build runs in `npm run build` and in CI; a committed `tokens.css` that differs from the build output fails CI. _Done: `npm run build` and `npm run qa` start with `npm run tokens:check`, which fails when `tokens.css`, `tailwind-theme.css`, `presets.ts` or `public/theme-boot.js` differ from the build output._
- [x] S02-O02 Storybook builds in CI and deploys to staging behind basic auth; build time and bundle size reported. _Done: `deploy:storybook` (staging only): `https://staging.workplace.ydevs.de/storybook/` behind the staging Verzeichnisschutz, `noindex`; release 12 (`ec38aa0`). Build time and bundle size are reported by `bin/check` (storybook build, size-limit)._
- [x] S02-O03 Static assets (fonts, illustrations) served with long-term immutable cache headers and content hashes on All-Inkl (`.htaccess` verified on staging). _Done: Checked on staging release 12: hashed JS and the Inter WOFF2 `public, max-age=31536000, immutable`; `theme-boot.js`, favicon and manifest `public, no-cache`._
- [x] S02-O04 Lighthouse CI and visual regression results stored as CI artefacts; flaky-screenshot rate tracked (fonts loaded and animations disabled before capture). _Done: Local artefacts: `frontend/lighthouse-report/`, `playwright-report/`, visual diffs in `test-results/`. Three consecutive visual runs without a flaky screenshot (fonts awaited, animations off, random names masked)._

### D — Docs

- [x] S02-D01 [Design system](../03-design/design-system.md) updated with final token values, display-face decision, address-form decision and the component inventory; [module map](../02-architecture/module-map.md) notes the frontend `ui` package boundary; [glossary](../00-product/glossary.md) extended (Context panel, Density, Tenant accent); `openapi.json` and `CHANGELOG.md` updated. _Done: Design system §2–§9, module map rule 7, glossary (Theme, Theme preset, Tenant accent, Density, Context panel, Branding), `openapi.json` regenerated, CHANGELOG._
- [x] S02-D02 ADR "Token pipeline and theming" (W3C tokens, Style Dictionary, CSS variables, tenant accent algorithm) written and accepted. _Done: [ADR-0012](../02-architecture/adr/0012-token-pipeline-and-theming.md)._
- [x] S02-D03 Developer guide "How to add a component" (tokens only, story per state, docs page, keyboard spec, axe, visual baseline) linked from the [frontend rules](../01-rules/03-frontend-rules.md). _Done: [How to add a component](../06-guides/how-to-add-a-component.md), linked from frontend rules §3._
- [x] S02-D04 Content guide (voice, tone, address form, error message pattern, button verbs) with de + en examples added to the design system §9. _Done: Design system §9 content guide with de + en examples._
- [x] S02-D05 [PROGRESS.md](./PROGRESS.md) updated. _Done: PROGRESS.md status line._

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-02`.

- [x] S02-R01 No literal colours, spacing, radii, shadows, z-index or durations in component code (lint rule green). _Done: `npm run lint:tokens` + stylelint green in `bin/check` on `ec38aa0`._
- [x] S02-R02 Token contrast test passes for light, dark and high-contrast. _Done: `contrast.test.ts` green (3 presets × 3 themes, module colours)._
- [x] S02-R03 Every Storybook story passes axe with zero violations. _Done: `stories.test.tsx`: axe 0 violations on every story._
- [x] S02-R04 Visual regression baselines match for all stories and the shell at 360 and 1440 px. _Done: `npm run test:visual` 138/138 on `ec38aa0`; three consecutive runs without a diff._
- [x] S02-R05 Lighthouse CI budgets (performance, accessibility 100, CLS) hold on login, home and 404. _Done: `npm run lighthouse` on `ec38aa0`: budgets met on login, home and 404._
- [x] S02-R06 Login, MFA challenge, password reset and invite accept work end to end in the styled UI. _Done: E2E on Chromium, WebKit and mobile: login, MFA, reset via Mailpit, invite accept (stub)._
- [x] S02-R07 The shell is fully keyboard-navigable (skip link, sidebar, dialogs return focus). _Done: Keyboard-only E2E (skip link, user menu, focus return) and `shell.test.tsx` (sidebar, panel)._
- [x] S02-R08 Every UI string exists in de and en; no hard-coded strings (i18n check green). _Done: `npm run i18n:check` and `npm run lint:strings` green._
- [x] S02-R09 A tenant accent colour that fails contrast is rejected by the API. _Done: `BrandingTest::testRejectsUnknownPresetsAndColoursWithoutContrast` (422 with suggestion)._
- [x] S02-R10 No third-party font, icon or image requests leave the app origin. _Done: E2E `shell.spec.ts` records requests to other origins: none; fonts self-hosted, avatars same-origin only._

## Demo script

1. Open Storybook → show `Button` docs page in light, dark and high-contrast; run the axe panel; show the keyboard spec.
2. Sign in on a 360 px viewport → bottom bar, safe areas, no horizontal scroll → resize to 1440 px → sidebar and top bar.
3. Collapse the sidebar, open the context panel via a link, reload → panel still open; press `Escape` → focus returns.
4. As tenant admin, set the accent colour to a pale yellow → rejected with a suggested colour → accept the suggestion → shell updates.
5. Switch language to English and theme to dark → no flash on reload; show German long-word hyphenation in German.
6. Sign in with MFA, then trigger a 429 by repeated wrong codes → countdown shown.
7. Open an unknown ID and a TenantB ID → identical 404 page; turn off the network → offline page → reconnect → auto-recovery.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Every Step 02 component has stories for all variants and states, a docs page, an axe pass and visual baselines.
- Lighthouse accessibility score is 100 on all measured pages; screen-reader pass documented.
- The display-face decision is recorded; all copy uses "Sie".

## Open questions

- `TODO(decision)` Later: offer a tenant-level "du" variant (backlog; isolation of address-sensitive strings is already required by S02-P02).
- Decided 2026-12-18: no display face; headings use Inter's display optical size.
- Decided 2026-12-18: start from #0F6E8C and #6D5BD0, tuned by the contrast test; three presets instead of one palette; the product owner approves the presets in Storybook.
- Decided 2026-12-18: in-house monoline SVG set following the style guide; replaceable later.
- Decided 2026-12-18: self-hosted Playwright screenshots inside DDEV, run by `bin/check` (ADR-0009).
- Decided 2026-12-18: invite accept shows a required checkbox linking to placeholder terms and privacy pages; final texts arrive in Step 10.
