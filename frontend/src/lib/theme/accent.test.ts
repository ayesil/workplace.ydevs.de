import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import tokens from '../../styles/tokens/tokens.json';
import { THEMES } from '../../styles/tokens/presets';
import {
  accentScale,
  applyAccent,
  contrast,
  darkVariant,
  isAccessible,
  suggestion,
} from './accent';

interface Vector {
  hex: string;
  accessible: boolean;
  dark: string;
  suggestion?: string;
}

const vectors = JSON.parse(
  readFileSync(join(process.cwd(), '../tests/Fixtures/Branding/accent-colours.json'), 'utf8'),
) as Vector[];

const palettes = tokens.palette as unknown as Record<string, Record<string, { $value: string }>>;

describe('tenant accent colour', () => {
  it.each(vectors)('decides $hex like the backend', (vector) => {
    expect(isAccessible(vector.hex)).toBe(vector.accessible);
    expect(darkVariant(vector.hex)).toBe(vector.dark);
  });

  it.each(vectors.filter((vector) => vector.suggestion !== undefined))(
    'suggests the same colour as the backend for $hex',
    (vector) => {
      expect(suggestion(vector.hex)).toBe(vector.suggestion);
    },
  );

  it.each(
    vectors
      .filter((vector) => vector.accessible)
      .flatMap((vector) => THEMES.map((theme) => [vector.hex, theme] as const)),
  )('generates an accessible %s scale for %s', (hex, theme) => {
    const scale = accentScale(hex, theme);
    for (const neutral of ['neutral-cool', 'neutral-graphite', 'neutral-warm']) {
      const background =
        theme === 'dark'
          ? (palettes[neutral]?.['975']?.$value ?? '')
          : theme === 'light'
            ? (palettes[neutral]?.['25']?.$value ?? '')
            : '#FFFFFF';
      const surface = theme === 'dark' ? (palettes[neutral]?.['950']?.$value ?? '') : '#FFFFFF';
      const textMin = theme === 'high-contrast' ? 7 : 4.5;
      expect(contrast(scale['on-accent'], scale.accent)).toBeGreaterThanOrEqual(
        theme === 'high-contrast' ? 7 : 4.5,
      );
      expect(contrast(scale['accent-text'], surface)).toBeGreaterThanOrEqual(textMin);
      expect(contrast(scale['accent-text'], scale['accent-subtle'])).toBeGreaterThanOrEqual(
        textMin,
      );
      expect(contrast(scale.accent, background)).toBeGreaterThanOrEqual(3);
    }
  });

  it('sets and removes the accent roles on the root element', () => {
    applyAccent('#1F4FD1', 'light');
    expect(document.documentElement.style.getPropertyValue('--color-accent')).toBe('#1F4FD1');
    applyAccent(null, 'light');
    expect(document.documentElement.style.getPropertyValue('--color-accent')).toBe('');
  });
});
