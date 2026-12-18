# ADR-0012 — Token pipeline, theme presets and tenant accent colour

- **Status:** Accepted
- **Date:** 2026-12-18
- **Deciders:** Abdullatif Yeşil
- **Step:** S02

## Context

Every colour, size and duration in the UI must come from one source (G40), and the UI must work in light, dark and high-contrast themes. Tenants want their own look: a default design and their brand colour. Members may prefer another design. A tenant colour must never make text unreadable. The CSP forbids inline scripts and style attributes, so the theme cannot be set by an inline script in `index.html`.

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Tailwind theme only | No extra tooling | Values live in a JS config; no W3C format; Storybook and PHP cannot read them |
| CSS-in-JS theme object | Runtime theming | Needs style injection (CSP), runtime cost |
| **W3C tokens → Style Dictionary → CSS variables, presets as token blocks, accent generated at runtime** | One source; CSS variables switch theme and preset without re-render; tests read the same JSON | A build step; generated files must stay in sync |

## Decision

- `frontend/src/styles/tokens/tokens.json` (W3C Design Tokens) holds palettes, themes, presets, module colours, space, type, radius, shadow, z-index and motion. `scripts/build-tokens.ts` (Style Dictionary 5) generates `tokens.css`, `tailwind-theme.css` (variables only), `presets.ts` and `public/theme-boot.js`. `npm run tokens:check` fails when a generated file differs from the build output.
- Theme and preset are attributes on `<html>`: `data-theme` (`light`, `dark`, `high-contrast`; `system` follows the OS) and `data-preset` (`calm-teal`, `graphite-indigo`, `warm-sage`). A preset binds one neutral palette and one accent palette; `--color-ai` and the semantic colours are shared. A new preset is a new block in `tokens.json`.
- `theme-boot.js` is a static file (no inline script, CSP) that applies the stored theme and preset before the first paint.
- The tenant stores a default preset and an optional accent colour (`branding` setting). A member's own preset choice wins over the tenant default; the tenant accent replaces only the `--color-accent*` roles and is applied through the CSSOM (allowed by the CSP).
- Accent rule (PHP `AccentColour`, TS `lib/theme/accent.ts`, same OKLab maths): white text on the colour ≥ 4.5:1, the colour ≥ 3:1 against the light background, and the derived dark variant (OKLCH lightness 0.74, chroma ≤ 0.15) ≥ 3:1 against the dark background with ≥ 4.5:1 for dark text on it. The API rejects other colours with `accent-contrast-insufficient` and a `suggestion` (same hue, darker in 0.01 lightness steps). Both implementations read `tests/Fixtures/Branding/accent-colours.json`.
- Runtime `<style>` elements from the UI primitives (scroll lock) carry a per-response nonce (`<meta name="csp-nonce">`); scripts never get a nonce.

## Consequences

- Positive: one source for CSS, Tailwind, Storybook, contrast tests and PHP; theme and preset switch without reload; a tenant colour can never break contrast; presets are added without code changes in components.
- Negative / trade-offs: generated files are committed and must be rebuilt (`npm run tokens`); the accent algorithm exists twice and depends on the shared vectors to stay equal; high-contrast uses fixed accent values, so the tenant accent has less effect there.
