// Relative path: Oxlint's type-aware check cannot resolve `@/` from .storybook files that import this module.
import {
  DEFAULT_PRESET,
  PRESETS,
  THEMES,
  type Preset,
  type Theme,
} from '../../styles/tokens/presets';

/**
 * Theme, preset and density of the UI (S02-F22, S02-F25). The user's choice
 * wins over the tenant default; without either, the system settings decide.
 * Stored locally until Step 04 persists preferences on the server.
 * public/theme-boot.js applies the same rules before the first paint.
 */

export type ThemeChoice = Theme | 'system';
export type Density = 'comfortable' | 'compact';

export interface Appearance {
  theme: ThemeChoice;
  /** The user's own preset; `null` follows the tenant default. */
  preset: Preset | null;
  density: Density;
}

const KEYS = {
  theme: 'workplace.theme',
  preset: 'workplace.preset',
  tenantPreset: 'workplace.tenantPreset',
  density: 'workplace.density',
} as const;

const listeners = new Set<() => void>();

function notify(): void {
  for (const listener of listeners) {
    listener();
  }
}

function read(key: string): string | null {
  try {
    return window.localStorage.getItem(key);
  } catch {
    return null;
  }
}

function write(key: string, value: string | null): void {
  try {
    if (value === null) {
      window.localStorage.removeItem(key);
    } else {
      window.localStorage.setItem(key, value);
    }
  } catch {
    // Storage can be blocked; the choice then lasts for this page only.
  }
}

export function isPreset(value: unknown): value is Preset {
  return typeof value === 'string' && (PRESETS as readonly string[]).includes(value);
}

function isTheme(value: unknown): value is Theme {
  return typeof value === 'string' && (THEMES as readonly string[]).includes(value);
}

export function toThemeChoice(value: unknown): ThemeChoice {
  return isTheme(value) ? value : 'system';
}

function matches(query: string): boolean {
  return typeof window.matchMedia === 'function' && window.matchMedia(query).matches;
}

export function readAppearance(): Appearance {
  const theme = read(KEYS.theme);
  const preset = read(KEYS.preset);

  return {
    theme: isTheme(theme) ? theme : 'system',
    preset: isPreset(preset) ? preset : null,
    density: read(KEYS.density) === 'compact' ? 'compact' : 'comfortable',
  };
}

export function tenantPreset(): Preset {
  const value = read(KEYS.tenantPreset);

  return isPreset(value) ? value : DEFAULT_PRESET;
}

export function resolvedTheme(choice: ThemeChoice): Theme {
  if (choice !== 'system') {
    return choice;
  }
  if (matches('(prefers-contrast: more)')) {
    return 'high-contrast';
  }

  return matches('(prefers-color-scheme: dark)') ? 'dark' : 'light';
}

export function applyAppearance(appearance: Appearance = readAppearance()): void {
  const root = document.documentElement;
  root.dataset['preset'] = appearance.preset ?? tenantPreset();
  root.dataset['theme'] = resolvedTheme(appearance.theme);
  root.dataset['density'] = appearance.density;
}

export function setAppearance(change: Partial<Appearance>): Appearance {
  const next = { ...readAppearance(), ...change };
  write(KEYS.theme, next.theme === 'system' ? null : next.theme);
  write(KEYS.preset, next.preset);
  write(KEYS.density, next.density === 'compact' ? 'compact' : null);
  applyAppearance(next);
  notify();

  return next;
}

/** The tenant default from the branding API; cached so the next page load starts with it. */
export function setTenantPreset(preset: Preset): void {
  write(KEYS.tenantPreset, preset);
  applyAppearance();
  notify();
}

export function subscribeAppearance(listener: () => void): () => void {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
}

function onSystemChange(): void {
  if (readAppearance().theme === 'system') {
    applyAppearance();
    notify();
  }
}

/** Follows system changes while the theme choice is "system". */
export function watchSystemTheme(): () => void {
  if (typeof window.matchMedia !== 'function') {
    return () => undefined;
  }
  const queries = ['(prefers-color-scheme: dark)', '(prefers-contrast: more)'].map((query) =>
    window.matchMedia(query),
  );
  for (const query of queries) {
    query.addEventListener('change', onSystemChange);
  }

  return () => {
    for (const query of queries) {
      query.removeEventListener('change', onSystemChange);
    }
  };
}
