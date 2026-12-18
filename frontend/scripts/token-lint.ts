/**
 * Fails on Tailwind arbitrary values, raw palette utilities and inline style
 * objects in components (G40, S02-F02, S02-R01). CSS files are checked by
 * stylelint. Run: npm run lint:tokens
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../src/', import.meta.url));
// lib/theme/accent.ts holds the constants of the contrast algorithm; they mirror AccentColour.php.
const SKIP = [
  /\.test\.tsx?$/,
  /^storybook\//,
  /^lib\/api\/schema\.d\.ts$/,
  /^styles\/tokens\//,
  /^lib\/theme\/accent\.ts$/,
];

const RULES: [RegExp, string][] = [
  [/\b[\w:-]+-\[[^\]\s]+\]/g, 'arbitrary Tailwind value; add or use a token'],
  [
    /\b(?:bg|text|border|ring|fill|stroke|outline|from|to|via)-(?:red|green|blue|yellow|gray|grey|slate|zinc|neutral|stone|orange|amber|lime|emerald|teal|cyan|sky|indigo|violet|purple|fuchsia|pink|rose|black|white)(?:-\d{2,3})?\b/g,
    'raw palette utility; use a colour role token',
  ],
  [
    /\bstyle=\{\{/g,
    'inline style object; use a class with tokens (the CSP also blocks style attributes)',
  ],
  [/#[0-9a-fA-F]{3,8}\b(?=['"`])/g, 'literal colour'],
];

function files(dir: string): string[] {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);

    return statSync(path).isDirectory() ? files(path) : /\.(tsx?|mdx)$/.test(name) ? [path] : [];
  });
}

let problems = 0;
for (const path of files(root)) {
  const name = relative(root, path);
  if (SKIP.some((pattern) => pattern.test(name))) {
    continue;
  }
  const lines = readFileSync(path, 'utf8').split('\n');
  lines.forEach((line, index) => {
    for (const [pattern, message] of RULES) {
      for (const match of line.matchAll(pattern)) {
        process.stderr.write(`src/${name}:${String(index + 1)}: ${match[0]}: ${message}\n`);
        problems++;
      }
    }
  });
}

if (problems > 0) {
  process.stderr.write(`${String(problems)} token problem(s).\n`);
  process.exit(1);
}
process.stdout.write('Token lint passed: no raw values in components.\n');
