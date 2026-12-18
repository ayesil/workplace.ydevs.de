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

Tokens are defined once (`tokens.json`, W3C Design Tokens format), compiled to CSS variables (light and dark), and consumed by Tailwind and Storybook. **Components never use raw values** (golden rule G40).

### 2.1 Colour

| Token group | Light | Dark | Use |
| --- | --- | --- | --- |
| `--color-bg` | neutral-25 (#FBFBFC) | neutral-975 (#0B0D12) | App background |
| `--color-surface` / `-raised` / `-sunken` | white / white + shadow / neutral-50 | neutral-950 / 925 / 990 | Cards, panels, wells |
| `--color-text` / `-muted` / `-subtle` | neutral-900 / 600 / 500 | neutral-50 / 400 / 500 | Text hierarchy |
| `--color-border` / `-strong` | neutral-200 / 300 | neutral-800 / 700 | Dividers, inputs |
| `--color-accent` | **Deep teal-blue** (#0F6E8C, to be tuned) | lighter tint | Primary actions, focus, links |
| `--color-ai` | Soft violet (#6D5BD0, to be tuned) | lighter tint | AI-only marker (badge, glow, assistant) |
| Semantic | success, warning, danger, info (each with bg, fg, border) | | Status |

- The neutral scale is slightly cool (blue-grey), 13 steps.
- **Theme presets (decided 2026-12-18):** `calm-teal` (default; teal-blue accent, cool neutrals), `graphite-indigo` (indigo accent, neutral graphite) and `warm-sage` (sage accent, slightly warm neutrals). Each preset fills the same tokens for light, dark and high-contrast; `--color-ai` and the semantic colours are shared. The tenant sets the default preset; each user may choose another. More presets can be added as token blocks.
- **Module colours:** `--color-module-<key>`, low saturation, per preset and theme. Only for the sidebar icon and the thin rule under the page header; never for actions, links or status.
- **Contrast:** meet WCAG 2.2 AA: normal text ≥ 4.5:1, large text ≥ 3:1, and meaningful non-text controls/indicators ≥ 3:1. Higher contrast is a design target where it preserves the visual hierarchy. CI verifies token pairs; final combinations are checked in rendered states.
- Tenant branding can choose the default preset, override `--color-accent` (the preset's neutrals stay) and set the logo. The system auto-generates the accessible scale and rejects colours that fail contrast.

### 2.2 Typography

- **Inter** (variable, self-hosted, `font-display: swap`) for UI. Tabular numbers (`font-variant-numeric: tabular-nums`) in tables, times and money.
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
- Page anatomy: breadcrumb → title + one primary action + secondary actions menu → filters → content.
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

Every shared or interactive component has a Storybook story covering its supported variants and relevant states, usage guidance, keyboard behavior, an accessibility check and light/dark visual coverage where the appearance changes. Simple primitives do not need redundant documentation or tests for impossible states. Use RTL-safe logical CSS properties.

## 6. Data visualisation

- Prefer one simple chart that answers a question (title = the insight, for example "Schulungsquote: 87 % — +5 % ggü. Vormonat").
- Colour-blind-safe palette (8 categorical tokens). Never rely on red vs. green only.
- Every chart has a data-table alternative and a screen-reader summary.

## 7. Iconography and illustration

- Lucide icons, 1.5 px stroke, sizes 16 and 20 (24 in mobile nav).
- One illustration style: monoline, two-tone (neutral + accent), drawn to the same grid. Commission or create one set. Do not mix stock styles.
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
