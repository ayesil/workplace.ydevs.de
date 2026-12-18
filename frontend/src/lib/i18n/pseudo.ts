import type { ResourceKey } from 'i18next';

/**
 * Pseudo-localisation (S02-T05): accents every letter outside ICU arguments
 * and adds about 40 % length, so truncation and hard-coded strings show up.
 */
const ACCENTS: Record<string, string> = {
  a: 'á',
  e: 'é',
  i: 'í',
  o: 'ö',
  u: 'ü',
  A: 'Á',
  E: 'É',
  I: 'Í',
  O: 'Ö',
  U: 'Ü',
  c: 'ç',
  n: 'ñ',
  s: 'š',
  y: 'ý',
};

export function pseudoMessage(message: string): string {
  let depth = 0;
  let letters = 0;
  let output = '';
  for (const char of message) {
    if (char === '{') {
      depth++;
    } else if (char === '}') {
      depth--;
    }
    if (depth === 0 && char !== '}') {
      output += ACCENTS[char] ?? char;
      letters += /\p{L}/u.test(char) ? 1 : 0;
    } else {
      output += char;
    }
  }

  return `[${output}${'~'.repeat(Math.ceil(letters * 0.4))}]`;
}

type Tree = Record<string, unknown>;

function isTree(value: unknown): value is Tree {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

export function pseudoLocalise(tree: Tree): Record<string, ResourceKey> {
  return Object.fromEntries(
    Object.entries(tree).map(([key, value]): [string, ResourceKey] => [
      key,
      typeof value === 'string'
        ? pseudoMessage(value)
        : isTree(value)
          ? pseudoLocalise(value)
          : String(value),
    ]),
  );
}
