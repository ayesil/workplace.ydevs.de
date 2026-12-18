/**
 * Fails on hard-coded UI text in components (S02-F21, S02-R08): JSX text and
 * string literals in user-facing attributes must come from i18n. Text inside
 * an element with `translate="no"` (product name, codes) is allowed.
 * Run: npm run lint:strings
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseSync } from 'oxc-parser';

const root = fileURLToPath(new URL('../src/', import.meta.url));
const SKIP = [/\.test\.tsx?$/, /\.stories\.tsx$/, /^storybook\//, /^test\//];
const TEXT_ATTRIBUTES = new Set([
  'aria-label',
  'aria-description',
  'aria-roledescription',
  'aria-valuetext',
  'title',
  'placeholder',
  'alt',
  'label',
  'legend',
  'hint',
  'text',
]);
const LETTER = /\p{L}/u;

function files(dir: string): string[] {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);

    return statSync(path).isDirectory() ? files(path) : name.endsWith('.tsx') ? [path] : [];
  });
}

interface Node {
  type: string;
  start: number;
  [key: string]: unknown;
}

function isNode(value: unknown): value is Node {
  return (
    typeof value === 'object' &&
    value !== null &&
    'type' in value &&
    typeof value.type === 'string' &&
    'start' in value
  );
}

function children(node: Node): Node[] {
  return Object.values(node).flatMap((value) =>
    Array.isArray(value) ? value.filter(isNode) : isNode(value) ? [value] : [],
  );
}

function attributeName(attribute: Node): string {
  const name = attribute['name'];

  return isNode(name) && typeof name['name'] === 'string' ? name['name'] : '';
}

/** The literal text of `"x"` or `{'x'}`, if the attribute value is one. */
function literal(value: unknown): string | undefined {
  if (!isNode(value)) {
    return undefined;
  }
  if (value.type === 'Literal' && typeof value['value'] === 'string') {
    return value['value'];
  }
  if (value.type === 'JSXExpressionContainer') {
    return literal(value['expression']);
  }

  return undefined;
}

function translateNo(element: Node): boolean {
  const opening = element['openingElement'];
  const attributes =
    isNode(opening) && Array.isArray(opening['attributes']) ? opening['attributes'] : [];

  return attributes.some(
    (attribute: unknown) =>
      isNode(attribute) &&
      attribute.type === 'JSXAttribute' &&
      attributeName(attribute) === 'translate' &&
      literal(attribute['value']) === 'no',
  );
}

let problems = 0;

for (const path of files(root)) {
  const name = relative(root, path);
  if (SKIP.some((pattern) => pattern.test(name))) {
    continue;
  }
  const code = readFileSync(path, 'utf8');
  const lineOf = (offset: number) => code.slice(0, offset).split('\n').length;
  const report = (node: Node, text: string, message: string) => {
    process.stderr.write(
      `src/${name}:${String(lineOf(node.start + (/^\s*/.exec(text)?.[0].length ?? 0)))}: "${text.trim()}": ${message}\n`,
    );
    problems++;
  };
  const visit = (node: Node, untranslated: boolean): void => {
    if (node.type === 'JSXText' && typeof node['value'] === 'string') {
      if (!untranslated && LETTER.test(node['value'])) {
        report(node, node['value'], 'JSX text; use t()');
      }
    }
    if (node.type === 'JSXAttribute' && TEXT_ATTRIBUTES.has(attributeName(node))) {
      const text = literal(node['value']);
      if (text !== undefined && LETTER.test(text)) {
        report(node, text, `literal "${attributeName(node)}"; use t()`);
      }
    }
    const inner = untranslated || (node.type === 'JSXElement' && translateNo(node));
    for (const child of children(node)) {
      visit(child, inner);
    }
  };
  const program: unknown = parseSync(path, code).program;
  if (isNode(program)) {
    visit(program, false);
  }
}

if (problems > 0) {
  process.stderr.write(`${String(problems)} hard-coded string(s).\n`);
  process.exit(1);
}
process.stdout.write('String lint passed: no hard-coded UI text in components.\n');
