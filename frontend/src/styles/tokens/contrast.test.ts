import tokens from './tokens.json';
import { MODULE_COLOURS, PRESETS, THEMES, type Preset, type Theme } from './presets';

/**
 * Token contrast matrix (S02-T01, S02-T10): every text and non-text pair of
 * every preset and theme meets WCAG 2.2 AA; high-contrast meets 7:1 for text.
 * A new preset in tokens.json is checked without changes here.
 */

type Tree = { [key: string]: Tree | string | number | unknown[] };

const TEXT_PAIRS: [string, string][] = [
  ['text', 'bg'],
  ['text', 'surface'],
  ['text', 'surface-raised'],
  ['text', 'surface-sunken'],
  ['text', 'accent-subtle'],
  ['text-muted', 'bg'],
  ['text-muted', 'surface'],
  ['text-muted', 'surface-sunken'],
  ['text-subtle', 'bg'],
  ['text-subtle', 'surface'],
  ['text-subtle', 'surface-sunken'],
  ['accent-text', 'bg'],
  ['accent-text', 'surface'],
  ['accent-text', 'accent-subtle'],
  ['on-accent', 'accent'],
  ['on-accent', 'accent-hover'],
  ['ai-text', 'surface'],
  ['ai-text', 'ai-subtle'],
  ['on-ai', 'ai'],
  ['on-ai', 'ai-hover'],
  ['success-fg', 'success-bg'],
  ['warning-fg', 'warning-bg'],
  ['danger-fg', 'danger-bg'],
  ['info-fg', 'info-bg'],
  ['on-danger', 'danger'],
];

const NON_TEXT_PAIRS: [string, string][] = [
  ['border-strong', 'surface'],
  ['border-strong', 'bg'],
  ['accent', 'surface'],
  ['accent', 'bg'],
  ['focus', 'bg'],
  ['focus', 'surface'],
  ['ai', 'surface'],
  ['danger', 'surface'],
  ...MODULE_COLOURS.flatMap((module): [string, string][] => [
    [`module.${module}`, 'surface'],
    [`module.${module}`, 'bg'],
  ]),
];

const tree = tokens as unknown as Tree;

function node(path: string[]): unknown {
  return path.reduce<unknown>((current, key) => (current as Tree | undefined)?.[key], tree);
}

function presetPalettes(preset: Preset): { neutral: string; accent: string } {
  const config = node(['preset', preset, '$extensions', 'workplace']) as {
    neutral: string;
    accent: string;
  };

  return config;
}

function resolve(value: string, preset: Preset): string {
  const reference = /^\{(.+)\}$/.exec(value);
  if (reference?.[1] === undefined) {
    return value;
  }
  const [group = '', ...rest] = reference[1].split('.');
  const palettes = presetPalettes(preset);
  const path =
    group === 'neutral'
      ? ['palette', palettes.neutral, ...rest]
      : group === 'accent'
        ? ['palette', palettes.accent, ...rest]
        : [group, ...rest];
  const target = node([...path, '$value']);
  if (typeof target !== 'string') {
    throw new Error(`Unresolved token reference ${value}.`);
  }

  return resolve(target, preset);
}

function colour(role: string, preset: Preset, theme: Theme): string {
  const value = node(['theme', theme, ...role.split('.'), '$value']);
  if (typeof value !== 'string') {
    throw new Error(`Missing colour role ${role} in ${theme}.`);
  }

  return resolve(value, preset);
}

function luminance(hex: string): number {
  const channels = [1, 3, 5].map((start) => Number.parseInt(hex.slice(start, start + 2), 16) / 255);
  const [r = 0, g = 0, b = 0] = channels.map((value) =>
    value <= 0.040_45 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4,
  );

  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrast(a: string, b: string): number {
  const [light, dark] = [luminance(a), luminance(b)].toSorted((x, y) => y - x);

  return ((light ?? 0) + 0.05) / ((dark ?? 0) + 0.05);
}

describe('design token contrast', () => {
  it('computes WCAG ratios', () => {
    expect(contrast('#000000', '#FFFFFF')).toBeCloseTo(21, 1);
    expect(contrast('#777777', '#FFFFFF')).toBeCloseTo(4.48, 1);
  });

  describe.each(PRESETS.flatMap((preset) => THEMES.map((theme) => [preset, theme] as const)))(
    '%s / %s',
    (preset, theme) => {
      const strict = theme === 'high-contrast';

      it.each(TEXT_PAIRS)(
        `text %s on %s reaches ${strict ? '7' : '4.5'}:1`,
        (foreground, background) => {
          expect(
            contrast(colour(foreground, preset, theme), colour(background, preset, theme)),
          ).toBeGreaterThanOrEqual(strict ? 7 : 4.5);
        },
      );

      it.each(NON_TEXT_PAIRS)(
        `non-text %s against %s reaches ${strict ? '4.5' : '3'}:1`,
        (foreground, background) => {
          expect(
            contrast(colour(foreground, preset, theme), colour(background, preset, theme)),
          ).toBeGreaterThanOrEqual(strict ? 4.5 : 3);
        },
      );
    },
  );

  it('keeps the AI colour the same in every preset', () => {
    for (const theme of THEMES) {
      const values = new Set(PRESETS.map((preset) => colour('ai', preset, theme)));
      expect(values.size).toBe(1);
    }
  });
});
