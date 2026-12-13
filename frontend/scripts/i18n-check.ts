// Fails when de and en translation files differ in keys (golden rule G43).
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';

const root = new URL('../src', import.meta.url).pathname;

function findI18nDirs(dir: string): string[] {
  const result: string[] = [];
  for (const entry of readdirSync(dir)) {
    const path = join(dir, entry);
    if (statSync(path).isDirectory()) {
      if (entry === 'i18n') {
        result.push(path);
      }
      result.push(...findI18nDirs(path));
    }
  }
  return result;
}

function flatten(value: unknown, prefix = ''): string[] {
  if (typeof value !== 'object' || value === null) {
    return [prefix.slice(0, -1)];
  }
  return Object.entries(value).flatMap(([key, child]) => flatten(child, `${prefix}${key}.`));
}

function keys(file: string): Set<string> {
  const parsed: unknown = JSON.parse(readFileSync(file, 'utf8'));
  return new Set(flatten(parsed));
}

let errors = 0;
for (const dir of findI18nDirs(root)) {
  const de = keys(join(dir, 'de.json'));
  const en = keys(join(dir, 'en.json'));
  for (const key of de) {
    if (!en.has(key)) {
      process.stderr.write(`${relative(root, dir)}: missing in en: ${key}\n`);
      errors++;
    }
  }
  for (const key of en) {
    if (!de.has(key)) {
      process.stderr.write(`${relative(root, dir)}: missing in de: ${key}\n`);
      errors++;
    }
  }
}

if (errors > 0) {
  process.stderr.write(`i18n check failed: ${String(errors)} problem(s).\n`);
  process.exit(1);
}
process.stdout.write('i18n check passed: de and en have identical keys.\n');
