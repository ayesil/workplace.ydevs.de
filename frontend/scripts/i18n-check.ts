// Checks translation parity, missing keys and unused static translation keys.
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { basename, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parse, TYPE, type MessageFormatElement } from '@formatjs/icu-messageformat-parser';

const root = fileURLToPath(new URL('../src', import.meta.url));

function findFiles(dir: string, predicate: (path: string) => boolean): string[] {
  return readdirSync(dir).flatMap((entry) => {
    const path = join(dir, entry);
    if (statSync(path).isDirectory()) {
      return findFiles(path, predicate);
    }
    return predicate(path) ? [path] : [];
  });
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

function namespaceForResource(path: string): string {
  const parts = relative(root, path).split('/');
  const first = parts[0];
  const second = parts[1];
  if (first === undefined || second === undefined) {
    throw new Error(`Invalid translation path: ${relative(root, path)}`);
  }
  if (first === 'lib') {
    return second === 'i18n' ? 'translation' : basename(second);
  }
  return second === 'i18n' ? basename(first) : basename(second);
}

const resources = new Map<string, Set<string>>();
for (const file of findFiles(root, (path) => /\/i18n\/(de|en)\.json$/.test(path))) {
  const namespace = namespaceForResource(file);
  const locale = basename(file, '.json');
  const existing = resources.get(`${namespace}:${locale}`);
  const current = keys(file);
  if (existing) {
    for (const key of current) {
      existing.add(key);
    }
  } else {
    resources.set(`${namespace}:${locale}`, current);
  }
}

// ICU syntax and argument parity (S02-T05): every message parses, and de and en
// use the same arguments, so a translation cannot drop or invent a value.
const messages = new Map<string, string>();

function collect(value: unknown, file: string, prefix = ''): void {
  if (typeof value === 'string') {
    messages.set(`${file}#${prefix.slice(0, -1)}`, value);
  } else if (typeof value === 'object' && value !== null) {
    for (const [key, child] of Object.entries(value)) {
      collect(child, file, `${prefix}${key}.`);
    }
  }
}

function argumentsOf(elements: MessageFormatElement[], found = new Set<string>()): Set<string> {
  for (const element of elements) {
    if (
      element.type === TYPE.argument ||
      element.type === TYPE.number ||
      element.type === TYPE.date ||
      element.type === TYPE.time
    ) {
      found.add(element.value);
    } else if (element.type === TYPE.plural || element.type === TYPE.select) {
      found.add(element.value);
      for (const option of Object.values(element.options)) {
        argumentsOf(option.value, found);
      }
    } else if (element.type === TYPE.tag) {
      argumentsOf(element.children, found);
    }
  }

  return found;
}

const icuErrors: string[] = [];
const argumentSets = new Map<string, string>();
for (const file of findFiles(root, (path) => /\/i18n\/(de|en)\.json$/.test(path))) {
  const parsed: unknown = JSON.parse(readFileSync(file, 'utf8'));
  collect(parsed, relative(root, file));
}
for (const [id, message] of messages) {
  try {
    const args = [...argumentsOf(parse(message))].toSorted().join(',');
    const shared = id.replace(/\/(de|en)\.json#/, '/*.json#');
    const other = argumentSets.get(shared);
    if (other !== undefined && other !== args) {
      icuErrors.push(`${shared}: de and en use different arguments (${other} vs ${args}).`);
    }
    argumentSets.set(shared, args);
  } catch (error) {
    icuErrors.push(
      `${id}: invalid ICU message (${error instanceof Error ? error.message : 'parse error'}).`,
    );
  }
}

// Every server problem slug has a text, and no text exists without a slug (S02-B05).
const slugList: unknown = JSON.parse(readFileSync(join(root, 'lib/api/problems.json'), 'utf8'));
const slugs = new Set(
  Array.isArray(slugList)
    ? slugList.filter((slug): slug is string => typeof slug === 'string')
    : [],
);
const problemErrors: string[] = [];
for (const locale of ['de', 'en']) {
  const texts = resources.get(`problems:${locale}`) ?? new Set<string>();
  for (const slug of slugs) {
    if (!texts.has(slug)) {
      problemErrors.push(`problems: missing ${locale} text for server problem ${slug}.`);
    }
  }
  for (const key of texts) {
    if (!slugs.has(key)) {
      problemErrors.push(`problems: ${locale} text ${key} has no server problem (problems.json).`);
    }
  }
}

const namespaces = new Set<string>();
for (const resource of resources.keys()) {
  namespaces.add(resource.slice(0, resource.indexOf(':')));
}

let errors = icuErrors.length + problemErrors.length;
for (const message of [...icuErrors, ...problemErrors]) {
  process.stderr.write(`${message}\n`);
}
for (const namespace of namespaces) {
  const de = resources.get(`${namespace}:de`) ?? new Set<string>();
  const en = resources.get(`${namespace}:en`) ?? new Set<string>();
  for (const key of de) {
    if (!en.has(key)) {
      process.stderr.write(`${namespace}: missing in en: ${key}\n`);
      errors++;
    }
  }
  for (const key of en) {
    if (!de.has(key)) {
      process.stderr.write(`${namespace}: missing in de: ${key}\n`);
      errors++;
    }
  }
}

function escapeRegex(value: string): string {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function keyPattern(value: string): RegExp {
  const pattern = value
    .split(/\$\{[^}]+\}/g)
    .map(escapeRegex)
    .join('.*');
  return new RegExp(`^${pattern}$`);
}

const used = new Map<string, Set<string>>();
for (const namespace of namespaces) {
  used.set(namespace, new Set());
}

const sourceFiles = findFiles(
  root,
  (path) => /\.(ts|tsx)$/.test(path) && !/\.(test|stories)\.(ts|tsx)$/.test(path),
);
for (const path of sourceFiles) {
  const source = readFileSync(path, 'utf8');
  const translationHooks = [...source.matchAll(/\buseTranslation\s*\(([^)]*)\)/g)];
  const candidateNamespaces = new Set<string>();
  for (const [, argument] of translationHooks) {
    const namespace = argument?.trim() ?? '';
    if (namespace === '') {
      candidateNamespaces.add('translation');
    } else if (/^(['"])[^'"]+\1$/.test(namespace)) {
      candidateNamespaces.add(namespace.slice(1, -1));
    } else {
      process.stderr.write(
        `${relative(root, path)}: useTranslation namespace must be a string literal.\n`,
      );
      errors++;
    }
  }
  if (candidateNamespaces.size === 0) {
    candidateNamespaces.add('translation');
  }
  if (candidateNamespaces.size > 1) {
    process.stderr.write(
      `${relative(root, path)}: use one translation namespace per source file.\n`,
    );
    errors++;
  }

  const translationCalls = [...source.matchAll(/\bt\s*\(\s*(['"`])((?:\\.|[\s\S])*?)\1\s*[,)]/g)];
  const allTranslationCalls = [...source.matchAll(/\bt\s*\(/g)];
  if (translationCalls.length !== allTranslationCalls.length) {
    process.stderr.write(
      `${relative(root, path)}: translation keys must be string or template literals.\n`,
    );
    errors++;
  }

  for (const [, , value] of translationCalls) {
    if (value === undefined) {
      errors++;
      continue;
    }
    const pattern = keyPattern(value);
    let matched = false;
    for (const namespace of candidateNamespaces) {
      const known = resources.get(`${namespace}:de`);
      if (!known) {
        process.stderr.write(
          `${relative(root, path)}: unknown translation namespace: ${namespace}.\n`,
        );
        errors++;
        continue;
      }
      const matches = [...known].filter((key) => pattern.test(key));
      if (matches.length === 0) {
        process.stderr.write(
          `${relative(root, path)}: missing ${namespace} translation for ${value}.\n`,
        );
        errors++;
        continue;
      }
      matched = true;
      for (const key of matches) {
        used.get(namespace)?.add(key);
      }
    }
    if (!matched) {
      errors++;
    }
  }
}

for (const namespace of namespaces) {
  for (const key of resources.get(`${namespace}:de`) ?? []) {
    if (!used.get(namespace)?.has(key)) {
      process.stderr.write(`${namespace}: unused translation key: ${key}\n`);
      errors++;
    }
  }
}

if (errors > 0) {
  process.stderr.write(`i18n check failed: ${String(errors)} problem(s).\n`);
  process.exit(1);
}
process.stdout.write(
  'i18n check passed: locales match, ICU messages are valid and all translation keys are used.\n',
);
