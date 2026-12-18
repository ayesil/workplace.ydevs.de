import type { Theme } from '../../styles/tokens/presets';

/**
 * Tenant accent colour (S02-F03). Same algorithm as the backend
 * (src/Tenant/Domain/Branding/AccentColour.php); both read the vectors in
 * tests/Fixtures/Branding/accent-colours.json (S02-T09). The accent only
 * replaces `--color-accent*`; AI and semantic colours stay.
 */

export const WHITE = '#FFFFFF';
/** The calm-teal accent: the starting value of the tenant colour picker. */
export const DEFAULT_ACCENT = '#0F6E8C';
const LIGHT_BACKGROUND = '#F9FBFF';
const DARK_BACKGROUND = '#0C0F11';
const DARK_ON_ACCENT = '#07090C';
const DARK_LIGHTNESS = 0.74;
const DARK_MAX_CHROMA = 0.15;

type Oklch = [lightness: number, chroma: number, hue: number];

const linear = (value: number): number =>
  value <= 0.040_45 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
const encode = (value: number): number => {
  const clamped = Math.max(0, Math.min(1, value));

  return clamped <= 0.003_130_8 ? 12.92 * clamped : 1.055 * clamped ** (1 / 2.4) - 0.055;
};
const cbrt = (value: number): number => (value < 0 ? -((-value) ** (1 / 3)) : value ** (1 / 3));

function channels(hex: string): [number, number, number] {
  return [
    Number.parseInt(hex.slice(1, 3), 16) / 255,
    Number.parseInt(hex.slice(3, 5), 16) / 255,
    Number.parseInt(hex.slice(5, 7), 16) / 255,
  ];
}

export function isHex(value: string): boolean {
  return /^#[0-9a-fA-F]{6}$/.test(value);
}

function linearChannels(hex: string): [number, number, number] {
  const [red, green, blue] = channels(hex);

  return [linear(red), linear(green), linear(blue)];
}

function luminance(hex: string): number {
  const [red, green, blue] = linearChannels(hex);

  return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

export function contrast(first: string, second: string): number {
  const a = luminance(first);
  const b = luminance(second);

  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}

export function toOklch(hex: string): Oklch {
  const [red, green, blue] = linearChannels(hex);
  const l = cbrt(0.412_221_470_8 * red + 0.536_332_536_3 * green + 0.051_445_992_9 * blue);
  const m = cbrt(0.211_903_498_2 * red + 0.680_699_545_1 * green + 0.107_396_956_6 * blue);
  const s = cbrt(0.088_302_461_9 * red + 0.281_718_837_6 * green + 0.629_978_700_5 * blue);
  const lightness = 0.210_454_255_3 * l + 0.793_617_785 * m - 0.004_072_046_8 * s;
  const a = 1.977_998_495_1 * l - 2.428_592_205 * m + 0.450_593_709_9 * s;
  const b = 0.025_904_037_1 * l + 0.782_771_766_2 * m - 0.808_675_766 * s;
  const hue = (Math.atan2(b, a) * 180) / Math.PI;

  return [lightness, Math.sqrt(a * a + b * b), hue < 0 ? hue + 360 : hue];
}

export function fromOklch(lightness: number, chroma: number, hue: number): string {
  const a = chroma * Math.cos((hue * Math.PI) / 180);
  const b = chroma * Math.sin((hue * Math.PI) / 180);
  const l = (lightness + 0.396_337_777_4 * a + 0.215_803_757_3 * b) ** 3;
  const m = (lightness - 0.105_561_345_8 * a - 0.063_854_172_8 * b) ** 3;
  const s = (lightness - 0.089_484_177_5 * a - 1.291_485_548 * b) ** 3;
  const rgb = [
    4.076_741_662_1 * l - 3.307_711_591_3 * m + 0.230_969_929_2 * s,
    -1.268_438_004_6 * l + 2.609_757_401_1 * m - 0.341_319_396_5 * s,
    -0.004_196_086_3 * l - 0.703_418_614_7 * m + 1.707_614_701 * s,
  ];

  return `#${rgb
    .map((value) =>
      Math.round(encode(value) * 255)
        .toString(16)
        .toUpperCase()
        .padStart(2, '0'),
    )
    .join('')}`;
}

export function darkVariant(hex: string): string {
  const [, chroma, hue] = toOklch(hex);

  return fromOklch(DARK_LIGHTNESS, Math.min(chroma, DARK_MAX_CHROMA), hue);
}

export function isAccessible(hex: string): boolean {
  const dark = darkVariant(hex);

  return (
    contrast(WHITE, hex) >= 4.5 &&
    contrast(hex, LIGHT_BACKGROUND) >= 3 &&
    contrast(dark, DARK_BACKGROUND) >= 3 &&
    contrast(DARK_ON_ACCENT, dark) >= 4.5
  );
}

/** The nearest accessible colour of the same hue: darker in steps of 0.01 lightness. */
export function suggestion(hex: string): string {
  const [lightness, chroma, hue] = toOklch(hex);
  for (let step = lightness; step >= 0.2; step -= 0.01) {
    const candidate = fromOklch(step, chroma, hue);
    if (isAccessible(candidate)) {
      return candidate;
    }
  }

  return fromOklch(0.4, chroma, hue);
}

export type AccentScale = Record<
  'accent' | 'accent-hover' | 'accent-subtle' | 'accent-text' | 'on-accent' | 'focus',
  string
>;

/** The accent roles for one theme, generated from the tenant colour. */
export function accentScale(hex: string, theme: Theme): AccentScale {
  const [lightness, chroma, hue] = toOklch(hex);
  if (theme === 'dark') {
    const dark = darkVariant(hex);
    const darkChroma = Math.min(chroma, DARK_MAX_CHROMA);

    return {
      accent: dark,
      'accent-hover': fromOklch(0.82, darkChroma, hue),
      'accent-subtle': fromOklch(0.26, Math.min(chroma, 0.05), hue),
      'accent-text': fromOklch(0.82, darkChroma, hue),
      'on-accent': DARK_ON_ACCENT,
      focus: fromOklch(0.82, darkChroma, hue),
    };
  }
  if (theme === 'high-contrast') {
    const strong = fromOklch(0.4, Math.min(chroma, 0.12), hue);

    return {
      accent: strong,
      'accent-hover': fromOklch(0.33, Math.min(chroma, 0.12), hue),
      'accent-subtle': fromOklch(0.97, Math.min(chroma, 0.02), hue),
      'accent-text': strong,
      'on-accent': WHITE,
      focus: DARK_ON_ACCENT,
    };
  }
  const hover = fromOklch(Math.max(lightness - 0.08, 0.2), chroma, hue);

  return {
    accent: hex.toUpperCase(),
    'accent-hover': hover,
    'accent-subtle': fromOklch(0.97, Math.min(chroma, 0.03), hue),
    'accent-text': hover,
    'on-accent': WHITE,
    focus: hex.toUpperCase(),
  };
}

const ROLES = [
  'accent',
  'accent-hover',
  'accent-subtle',
  'accent-text',
  'on-accent',
  'focus',
] as const;

/**
 * Sets the accent roles on <html> through the CSSOM (allowed by the CSP,
 * unlike style attributes). `null` returns to the preset accent.
 */
export function applyAccent(hex: string | null, theme: Theme): void {
  const style = document.documentElement.style;
  if (hex === null || !isHex(hex)) {
    for (const role of ROLES) {
      style.removeProperty(`--color-${role}`);
    }

    return;
  }
  const scale = accentScale(hex, theme);
  for (const role of ROLES) {
    style.setProperty(`--color-${role}`, scale[role]);
  }
}
