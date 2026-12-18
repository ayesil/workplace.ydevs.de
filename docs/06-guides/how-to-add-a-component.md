# How to add a UI component

> For shared components in `frontend/src/ui/`. Feature-only components live in their feature folder and follow the same rules where they apply.

## 1. Check first

- Is there a component that does the job? See the [component inventory](../03-design/design-system.md#5-components-built-in-step-02-extended-per-step) and Storybook.
- Interactive widgets (menus, dialogs, listboxes, tabs) are built on Radix primitives (`radix-ui`). Do not write focus traps or roving tabindex by hand.

## 2. Build

1. Create `frontend/src/ui/<Name>.tsx`. Export named components. Props are typed; no `any`.
2. Style it in `frontend/src/ui/ui.css` with the `ui-<name>` class prefix and `data-*` attributes for variants. **Tokens only** (`var(--…)`, G40). `npm run lint:tokens` and stylelint reject raw colours, sizes and arbitrary Tailwind values.
3. Use logical properties (`margin-inline`, `inset-inline-start`, `block-size`).
4. No `style` attributes: the CSP blocks them. A dynamic value goes through the CSSOM (`element.style.setProperty`) in an effect or ref.
5. Text inside the component comes from the `ui` i18n namespace (`src/ui/i18n/de.json` and `en.json`) or from props. `npm run lint:strings` rejects hard-coded JSX text and labels.
6. Accessible name: every control has a visible label or a required `label` prop (`IconButton`). Status is never shown by colour alone.
7. Motion: use `--duration-*` and `--ease-*`; no looping animation. Reduced motion is handled globally.

## 3. Document in Storybook

Add or extend `frontend/src/ui/<Group>.stories.tsx`:

- one story per variant and state (default, hover is visual only, disabled, loading, error, empty);
- `parameters.docs.description.component` with: usage, do / don't, **keyboard** behaviour and content guidelines;
- a `play` function for interaction where the component has behaviour;
- synthetic data only, from `src/storybook/fixtures.ts` (G14).

The story test (`src/storybook/stories.test.tsx`) picks up the file automatically and runs every story with axe.

## 4. Test

- Behaviour and keyboard tests in `frontend/src/ui/ui.test.tsx` (Vitest + Testing Library): what the user does, not implementation details.
- Run `ddev exec -d /var/www/html/frontend "npm run qa && npx vitest run src/ui src/storybook"`.

## 5. Visual baseline

- Build Storybook and update the baselines on purpose:
  `ddev exec -d /var/www/html/frontend "npm run storybook:build && npm run test:visual -- --update-snapshots"`.
- Look at the new PNGs in `frontend/visual/__screenshots__/` before you commit them. A baseline changes only with an intended visual change.

## 6. Finish

- Add the component to the inventory in the design system (§5) with its status.
- `bin/check` must pass.
