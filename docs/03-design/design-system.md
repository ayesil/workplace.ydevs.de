# Design System — "Calm Precision"

> The visual and interaction language of Workplace. Goal: a product that could win a design award (Red Dot / iF / Awwwards-level SaaS) because it is **calm, precise, fast and humane**, not because it is decorated.
> Implementation lives in `frontend/src/ui` + `frontend/src/styles/tokens`. Storybook is the living reference.

---

## 1. Design principles

| # | Principle | Test question |
| --- | --- | --- |
| P1 | **Calm by default** | Does the screen feel quiet even with a lot of data? |
| P2 | **One clear next step** | Can a new user say what to do next within 5 seconds? |
| P3 | **Content over chrome** | Is any border, shadow or colour here *not* carrying meaning? Remove it. |
| P4 | **Fast feels premium** | Is feedback immediate (< 100 ms) and is the layout stable? |
| P5 | **Humane, not cute** | Is the copy respectful, short and clear for a stressed employee on a phone? |
| P6 | **Trust is visible** | Does the user see who can see this, where the AI answer came from, and what was saved? |
| P7 | **Consistent, then delightful** | Is it consistent with the system first? Only then add a small moment of delight. |

## 2. Design tokens

Tokens are defined once (`tokens.json`, W3C Design Tokens format), compiled to CSS variables (light, dark and high-contrast per preset), and consumed by Tailwind, Storybook, the contrast test and the PHP branding check ([ADR-0012](../02-architecture/adr/0012-token-pipeline-and-theming.md)). **Components never use raw values** (golden rule G40).

### 2.1 Colour

| Token group | Light | Dark | Use |
| --- | --- | --- | --- |
| `--color-bg` | neutral-25 (#FBFBFC) | neutral-975 (#0B0D12) | App background |
| `--color-surface` / `-raised` / `-sunken` | white / white + shadow / neutral-50 | neutral-950 / 925 / 990 | Cards, panels, wells |
| `--color-text` / `-muted` / `-subtle` | neutral-900 / 600 / 500 | neutral-50 / 400 / 500 | Text hierarchy |
| `--color-border` / `-strong` | neutral-200 / 300 | neutral-800 / 700 | Dividers, inputs |
| `--color-accent` | accent-600 (calm-teal #007090 · graphite-indigo #4D58B5 · warm-sage #327253) | accent-400 | Primary actions, focus, links |
| `--color-ai` | violet-600 (#654EB4) | violet-400 (#A497EA) | AI-only marker (badge, glow, assistant) |
| Semantic | success, warning, danger, info (each with bg, fg, border) | | Status |

- Each neutral scale has 13 steps: `neutral-cool` (calm-teal), `neutral-graphite` (graphite-indigo), `neutral-warm` (warm-sage). High-contrast uses white background, `accent-800` and `neutral-990` focus rings.
- **Theme presets (decided 2026-12-18):** `calm-teal` (default; teal-blue accent, cool neutrals), `graphite-indigo` (indigo accent, neutral graphite) and `warm-sage` (sage accent, slightly warm neutrals). Each preset fills the same tokens for light, dark and high-contrast; `--color-ai` and the semantic colours are shared. The tenant sets the default preset; each user may choose another. More presets can be added as token blocks.
- **Module colours:** `--color-module-<key>`, low saturation, per preset and theme. Only for the sidebar icon and the thin rule under the page header; never for actions, links or status.
- **Contrast:** meet WCAG 2.2 AA: normal text ≥ 4.5:1, large text ≥ 3:1, and meaningful non-text controls/indicators ≥ 3:1. Higher contrast is a design target where it preserves the visual hierarchy. CI verifies token pairs; final combinations are checked in rendered states.
- Tenant branding can choose the default preset, override `--color-accent` (the preset's neutrals stay) and set the logo. The system generates the accent roles for each theme and rejects colours that fail contrast: white text on the colour ≥ 4.5:1, the colour ≥ 3:1 on the light background, and its dark variant (OKLCH L 0.74) ≥ 3:1 on the dark background. The API answers with the nearest accessible colour of the same hue as a suggestion.

### 2.2 Typography

- **Inter** (variable weight and optical size, self-hosted WOFF2, Latin and Latin Extended subsets for Turkish and Polish names, `font-display: swap`, Latin file preloaded) for UI. Tabular numbers (`font-variant-numeric: tabular-nums`) in tables, times and money.
- No display face (decided 2026-12-18): headings use Inter's display optical size.
- Type scale (rem, 1.200 minor third, 16 px base): `xs 12 · sm 14 · base 16 · lg 18 · xl 20 · 2xl 24 · 3xl 30 · 4xl 36`.
- Line height: 1.5 for body, 1.25 for headings. Use `text-wrap: balance` on headings and `pretty` on paragraphs.
- Maximum reading width is 72ch.

### 2.3 Space, size, shape

- **4 px base grid.** Space tokens: `0, 0.5(2), 1(4), 1.5(6), 2(8), 3(12), 4(16), 5(20), 6(24), 8(32), 10(40), 12(48), 16(64)`.
- Radii: `sm 6`, `md 8` (inputs, buttons), `lg 12` (cards), `xl 16` (dialogs), `full`.
- Elevation: 4 levels of soft, low-opacity, two-layer shadows. In dark mode elevation uses lighter surfaces, not shadows.
- Density: **comfortable** (default) and **compact** (tables, power users). This is a user preference.

### 2.4 Motion

| Token | Value | Use |
| --- | --- | --- |
| `--duration-instant` | 80 ms | Press, hover |
| `--duration-fast` | 150 ms | Tooltips, small toggles |
| `--duration-base` | 220 ms | Dialogs, drawers, tabs |
| `--duration-slow` | 320 ms | Page-level transitions |
| `--ease-out` | `cubic-bezier(0.2, 0.8, 0.2, 1)` | Enter |
| `--ease-in-out` | `cubic-bezier(0.4, 0, 0.2, 1)` | Move |
| spring (Motion) | stiffness 400, damping 32 | Drag & drop, reorder |

- Motion explains *where things come from and go to*. It is never decorative looping.
- `prefers-reduced-motion` → opacity fades only.

## 3. Layout

- **App shell:** collapsible left sidebar (module navigation, grouped and reorderable), top bar (global search / `⌘K`, create button, notifications, AI button, avatar menu), main content, and an optional right **context panel** (details, AI assistant, comments).
- Breakpoints: `sm 640 · md 768 · lg 1024 · xl 1280 · 2xl 1536`. On mobile, a **bottom tab bar** (Home, Inbox, Search, AI, Menu) is used with a floating create button.
- Page anatomy (`PageLayout`): breadcrumb → title + one primary action + secondary actions menu → filters → content. The thin rule under the title uses the module colour.
- **Navigation (Step 02):** sidebar groups in fixed order: Start (no title), Arbeiten, Wissen, Organisation, Verwaltung. Inside a group, items keep registry order (`app/shell/navigation.ts`). An item is hidden when the member lacks its permission or the tenant has switched its module off; this is display only, the API checks again. The collapsed sidebar shows icons with tooltips; `[` toggles it.
- **Mobile bottom bar:** Start and Menu now; Inbox (Step 04), Search (Step 04) and AI (Step 07) join when their step ships. Menu opens the full navigation in a drawer.
- **Context panel:** opened through `?panel=<key>` so it is linkable; resizable between `--size-panel-min` and `--size-panel-max` with pointer or arrow keys; a full-screen sheet below 768 px; Escape closes it and returns focus.
- Container widths: reading 720, form 640, app content fluid up to 1440.

## 4. Signature experiences (what makes it "award-level")

1. **"Mein Tag" (My Day):** a dashboard hero that greets the user and summarises the day in one calm sentence ("3 things need you today"). Prioritised cards, never a widget soup.
2. **Command palette (`⌘K`):** search everything, jump anywhere, run actions ("Urlaub beantragen", "Raum buchen"), and ask AI. All of it works from the keyboard.
3. **AI assistant panel:** a docked right panel with a violet accent, streaming text, **citation chips** that preview the source on hover, and an inline confirmation card for proposed actions.
4. **Unified Inbox:** approvals, mentions, assignments and acknowledgements in one triage list with keyboard shortcuts (`E` done, `S` snooze).
5. **Empty states that teach:** a custom line illustration (one consistent style), one sentence and one primary action.
6. **Skeletons, not spinners:** layout-accurate skeletons, optimistic updates and zero layout shift.
7. **Thoughtful details:** relative times with an absolute tooltip, tabular numbers, smart defaults, undo instead of "are you sure?" where safe, and celebratory but subtle confirmation micro-animations (for example a course completed or an inbox emptied).
8. **Light and dark themes**, a high-contrast mode, and a kiosk mode (large hit targets, Step 21).

## 5. Components (built in Step 02, extended per step)

Foundations: `Icon`, `Text`, `Heading`, `VisuallyHidden`, `Stack`, `Grid`, `Divider`.
Actions: `Button` (primary / secondary / ghost / danger / AI; sizes s/m/l; loading), `IconButton`, `SplitButton`, `Link`.
Inputs: `TextField`, `TextArea`, `Select`, `Combobox`, `MultiSelect`, `Checkbox`, `Radio`, `Switch`, `DatePicker`, `DateRangePicker`, `TimePicker`, `NumberField`, `MoneyField`, `FileDrop`, `RichTextEditor` (Tiptap, sanitised), `MentionInput`, `AudiencePicker` (users/teams/departments/locations).
Feedback: `Toast`, `Banner`, `InlineAlert`, `Progress`, `Skeleton`, `EmptyState`, `ErrorState`, `PermissionNotice`.
Overlays: `Dialog`, `ConfirmDialog`, `Drawer`, `Popover`, `Tooltip`, `DropdownMenu`, `ContextMenu`, `CommandPalette`.
Data display: `DataTable` (sort, filter, column chooser, virtualisation, bulk actions), `List`, `Card`, `MetricTile`, `Badge` / `StatusBadge`, `Avatar` / `AvatarGroup`, `Timeline`, `Calendar`, `Kanban`, `Chart` (accessible, with a table fallback), `FloorPlan` (Step 20).
Navigation: `Sidebar`, `TopBar`, `Tabs`, `SegmentedControl`, `Breadcrumbs`, `Pagination`, `Stepper`.
AI: `AiPanel`, `AiMessage`, `CitationChip`, `SourceCard`, `ProposedActionCard`, `AiBadge`, `TranslationToggle`.

**Inventory (S02-P07).** Status: ✅ built in Step 02 · ⏳ later step.

| Group | Component | Status |
| --- | --- | --- |
| Foundations | `Icon`, `Text`, `Heading`, `VisuallyHidden`, `Stack`, `Grid`, `Divider`, `SkipLink`, `Illustration` | ✅ |
| Actions | `Button` (5 variants, 3 sizes, loading), `IconButton`, `SplitButton`, `Link`, `ExternalAnchor` | ✅ |
| Inputs | `TextField`, `TextArea`, `PasswordField`, `OtpField`, `FileField`, `Select`, `Combobox`, `MultiSelect`, `Checkbox`, `RadioGroup`, `Switch` | ✅ |
| Inputs | `DatePicker`, `DateRangePicker`, `TimePicker` | ⏳ Step 05 |
| Inputs | `NumberField`, `MoneyField` | ⏳ Step 25 (first money input; `NumberField` earlier if a step needs it) |
| Inputs | `AudiencePicker` · `FileDrop` · `RichTextEditor` · `MentionInput` | ⏳ Step 03 · 04 · 05 · 11 |
| Feedback | `Toast`, `Banner`, `InlineAlert`, `Progress`, `Skeleton`, `SkeletonGroup`, `EmptyState`, `ErrorState`, `PermissionNotice` | ✅ |
| Overlays | `Dialog`, `ConfirmDialog` (typed confirmation), `Drawer`, `Popover`, `Tooltip`, `DropdownMenu`, `ContextMenu` | ✅ |
| Overlays | `CommandPalette` | ⏳ Step 04 |
| Navigation | `Sidebar`, `TopBar`, `Tabs`, `SegmentedControl`, `Breadcrumbs`, `Pagination`, `Stepper`, `PageLayout`, context panel | ✅ |
| Data display | `Card`, `Badge`, `StatusBadge`, `Avatar`, `AvatarGroup`, `List` | ✅ |
| Data display | `DataTable` · `Timeline` · `MetricTile` | ⏳ Step 03 · 06 · 04 ("Mein Tag") |
| Data display | `Calendar`, `Kanban` · `Chart`, `FloorPlan` | ⏳ Step 12 · 20 |
| AI | `AiPanel`, `AiMessage`, `CitationChip`, `SourceCard`, `ProposedActionCard`, `AiBadge`, `TranslationToggle` | ⏳ Step 07 (the `ai` Button and Badge tone exist) |

Owner of the library: frontend lead (today the product owner). The step that adds a deferred component also adds its stories and visual baselines. How to add one: [guide](../06-guides/how-to-add-a-component.md).

Every shared or interactive component has a Storybook story covering its supported variants and relevant states, usage guidance, keyboard behavior, an accessibility check and light/dark visual coverage where the appearance changes. Simple primitives do not need redundant documentation or tests for impossible states. Use RTL-safe logical CSS properties.

## 6. Data visualisation

- Prefer one simple chart that answers a question (title = the insight, for example "Schulungsquote: 87 % — +5 % ggü. Vormonat").
- Colour-blind-safe palette (8 categorical tokens). Never rely on red vs. green only.
- Every chart has a data-table alternative and a screen-reader summary.

## 7. Iconography and illustration

- Lucide icons, 1.5 px stroke, sizes 16 and 20 (24 in mobile nav).
- **Illustration style guide (in-house set, `ui/Illustration.tsx`):** 24 × 24 unit grid, 1.5 stroke, round caps and joins, no fill. The neutral line uses `currentColor` (text-subtle); exactly one stroke per drawing uses the accent (`ui-art-accent`). Shapes are simple objects (tray, magnifier, lock, warning sign, signal arcs, check), never people, faces, robots or brains. Shown at 64 px next to a heading and one sentence; always decorative (`aria-hidden`), so the text must carry the meaning.
- Current set: `empty`, `not-found`, `no-permission`, `error`, `offline`, `success`. New drawings follow the same grid and are reviewed against the existing set in Storybook (UI/Data display → Illustrations). Do not mix stock styles.
- No generic "AI brain/robot" imagery. AI is shown with a small sparkle glyph and the violet accent.

## 8. Accessibility (summary)

WCAG 2.2 AA minimum. See [frontend rules §4](../01-rules/03-frontend-rules.md#4-accessibility). Test with VoiceOver (macOS/iOS) and NVDA (Windows) before every gate that adds new UI.

## 9. Voice, tone and micro-copy

- **German first**, written by a human, reviewed for clarity (target: understandable for B1-level German readers, which matters for frontline staff).
- **Form of address: "Sie"** (decided 2026-12-11). A tenant-level "du" variant may come later. To keep that cheap, address-sensitive strings live in a separate i18n namespace (`common.address.*` or keys suffixed `_formal`). Never hard-code "Sie" phrasing in shared components.
- Buttons are verbs that describe the outcome: "Ankündigung veröffentlichen", not "OK".
- Errors say what happened, why, and what to do: "Die Datei ist größer als 25 MB. Bitte verkleinern Sie sie oder teilen Sie einen Link."
- Don't blame the user, don't use exclamation marks in errors, avoid jargon, and use no emoji in system copy.
- Product terms are fixed in the [glossary](../00-product/glossary.md).

**Content guide (S02-D04).**

| Pattern | Deutsch | English |
| --- | --- | --- |
| Button: verb + object | „Erscheinungsbild speichern“, „Konto anlegen“ | "Save branding", "Create account" |
| Error: what · why · what to do | „Zu hell: Kontrast nur 1,6 : 1, benötigt sind mindestens 4,5 : 1.“ | "Too light: contrast only 1.6 : 1, at least 4.5 : 1 is needed." |
| Server error not caused by the user | „Ein Fehler ist aufgetreten. Das lag nicht an Ihnen. Bitte versuchen Sie es in einem Moment erneut.“ | "Something went wrong. This was not your fault. Please try again in a moment." |
| Rate limit with live number | „Zu viele Versuche. Bitte warten Sie 42 Sekunden.“ | "Too many attempts. Please wait 42 seconds." |
| Empty state: what it is + first action | „Noch keine Ankündigungen“ + „Ankündigung erstellen“ | "No announcements yet" + "Create announcement" |
| Generic login error (no account hints) | „Die Anmeldedaten sind nicht korrekt.“ | "The sign-in details are not correct." |
| Success toast: past tense, short | „Logo gespeichert.“ | "Logo saved." |

- Every server error has a de + en text in the `problems` namespace (`src/lib/problems/i18n`); `i18n-check` compares it with the generated slug list, so a new server error cannot reach the UI without text.
- 404 for unknown pages and for objects of other tenants is the same page and text, so existence never leaks.
- Use the ICU format for numbers and plurals (`{count, plural, one {…} other {…}}`); format dates and numbers with `lib/format.ts`, never by string concatenation.

## 10. Design QA checklist (used at every gate)

- [ ] Only tokens are used (lint rule + visual review).
- [ ] Light, dark and high-contrast are checked.
- [ ] 360 / 768 / 1024 / 1440 px are checked, with no horizontal scroll and no overlapping content.
- [ ] All five states exist for every data view.
- [ ] Keyboard-only path works for every flow; focus order is logical and focus is visible.
- [ ] Screen-reader pass for new flows.
- [ ] Motion respects reduced motion.
- [ ] Copy is reviewed (de + en), with no truncation in German (long words: use `hyphens: auto`, `lang="de"`).
- [ ] Visual regression baselines are updated intentionally.
- [ ] A task-understanding check was run with someone who did not build it when the screen introduces a new or high-impact workflow; record the task and observed confusion.
