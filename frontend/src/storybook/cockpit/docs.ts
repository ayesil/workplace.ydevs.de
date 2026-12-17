/**
 * Data layer of the project cockpit. It reads the Markdown files in `docs/`
 * and the root of the repository at build time, so the cockpit always shows
 * the state written in the documents (the single source of truth).
 */

export interface DocFile {
  /** Repository-relative path, e.g. `docs/04-steps/PROGRESS.md`. */
  path: string;
  /** URL-safe id used in Storybook args. */
  slug: string;
  title: string;
  group: string;
  content: string;
  checklist: ChecklistStats;
  decisions: number;
}

export interface ChecklistStats {
  done: number;
  open: number;
  total: number;
}

export interface ChecklistItem {
  id: string;
  done: boolean;
  text: string;
  status: string | null;
  section: string;
}

export type StepStatus = 'not-started' | 'in-progress' | 'review' | 'done' | 'blocked';

export interface Step {
  number: string;
  title: string;
  phase: string;
  outcome: string;
  status: StepStatus;
  doc: DocFile | undefined;
  checklist: ChecklistStats;
  regression: ChecklistStats;
}

export const GROUP_LABELS: Record<string, string> = {
  root: 'Repository',
  docs: 'Documentation hub',
  '00-product': '00 · Product',
  '01-rules': '01 · Rules',
  '02-architecture': '02 · Architecture',
  adr: '02 · Architecture decisions (ADR)',
  '03-design': '03 · Design',
  '04-steps': '04 · Delivery steps',
  'gate-reports': '04 · Gate reports',
  '05-modules': '05 · Module specs',
  '06-guides': '06 · Developer guides',
  templates: 'Templates',
};

const STATUS_BY_EMOJI: Record<string, StepStatus> = {
  '⬜': 'not-started',
  '🟡': 'in-progress',
  '🔍': 'review',
  '✅': 'done',
  '⛔': 'blocked',
};

export function slugForPath(path: string): string {
  return path.replace(/\.md$/, '').replaceAll('/', '--');
}

export function groupForPath(path: string): string {
  const parts = path.split('/');
  if (parts.length === 1) {
    return 'root';
  }
  if (parts.length === 2) {
    return 'docs';
  }
  return parts[parts.length - 2] ?? 'docs';
}

export function titleOf(content: string, fallback: string): string {
  const match = /^#\s+(.+)$/m.exec(content);
  return match?.[1]?.trim() ?? fallback;
}

export function checklistStats(content: string): ChecklistStats {
  const done = (content.match(/^\s*- \[x\]/gim) ?? []).length;
  const open = (content.match(/^\s*- \[ \]/gm) ?? []).length;
  return { done, open, total: done + open };
}

export function countDecisions(content: string): number {
  return (content.match(/TODO\(decision\)/g) ?? []).length;
}

export function percent(stats: ChecklistStats): number {
  return stats.total === 0 ? 0 : Math.round((stats.done / stats.total) * 100);
}

/** Splits a Markdown document into its `## ` sections. */
export function sections(content: string): Map<string, string> {
  const result = new Map<string, string>();
  const parts = content.split(/^## /m).slice(1);
  for (const part of parts) {
    const newline = part.indexOf('\n');
    const heading = (newline === -1 ? part : part.slice(0, newline)).trim();
    result.set(heading, newline === -1 ? '' : part.slice(newline + 1).trim());
  }
  return result;
}

export function sectionStartingWith(content: string, prefix: string): string | undefined {
  for (const [heading, body] of sections(content)) {
    if (heading.startsWith(prefix)) {
      return body;
    }
  }
  return undefined;
}

/** Checklist items with IDs such as `S00-B05`, including `_Status:_` notes. */
export function checklistItems(content: string): ChecklistItem[] {
  const items: ChecklistItem[] = [];
  let section = '';
  for (const line of content.split('\n')) {
    const heading = /^#{2,3}\s+(.+)$/.exec(line);
    if (heading?.[1] !== undefined) {
      section = heading[1].trim();
      continue;
    }
    const item = /^- \[( |x)\] (S\d{2}-[A-Z]\d{2}[a-z]?) (.*)$/i.exec(line);
    if (item?.[2] === undefined || item[3] === undefined) {
      continue;
    }
    const statusMatch = /\s_(?:Status|Done|Automated):\s(.*)_$/.exec(item[3]);
    items.push({
      id: item[2],
      done: item[1]?.toLowerCase() === 'x',
      text: statusMatch === null ? item[3] : item[3].slice(0, statusMatch.index),
      status: statusMatch?.[1] ?? null,
      section,
    });
  }
  return items;
}

/**
 * Resolves a link inside a document. Returns the target document path (and
 * anchor) when it points to a known Markdown file, otherwise `null`.
 */
export function resolveDocLink(
  fromPath: string,
  href: string,
  known: ReadonlySet<string>,
): { path: string; anchor: string | null } | null {
  if (/^[a-z][a-z0-9+.-]*:/i.test(href) || href.startsWith('#') || href.startsWith('/')) {
    return null;
  }
  const [target = '', anchor] = href.split('#');
  const segments = fromPath.split('/').slice(0, -1);
  for (const part of target.split('/')) {
    if (part === '..') {
      segments.pop();
    } else if (part !== '.' && part !== '') {
      segments.push(part);
    }
  }
  let path = segments.join('/');
  if (!path.endsWith('.md') && known.has(`${path}/README.md`)) {
    path = `${path}/README.md`;
  }
  return known.has(path) ? { path, anchor: anchor ?? null } : null;
}

/** GitHub-style heading anchor, so links like `#9-voice-tone` work. */
export function headingAnchor(text: string): string {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^\p{L}\p{N}\s-]/gu, '')
    .replace(/\s/g, '-');
}

export function storyUrl(slug: string, anchor: string | null = null): string {
  const base = `/?path=/story/project-documents--document&args=doc:${slug}`;
  return anchor === null ? base : `${base}#${anchor}`;
}

export function parseSteps(readme: string, progress: string, docs: readonly DocFile[]): Step[] {
  const statusByNumber = new Map<string, StepStatus>();
  for (const match of progress.matchAll(/^\|\s*(\d{2})\s*\|[^|]*\|\s*(\S+)\s*\|/gm)) {
    const status = STATUS_BY_EMOJI[match[2] ?? ''];
    if (match[1] !== undefined && status !== undefined) {
      statusByNumber.set(match[1], status);
    }
  }

  const steps: Step[] = [];
  let phase = '';
  const overview = sectionStartingWith(readme, '3. Step overview') ?? '';
  for (const match of overview.matchAll(
    /^\|\s*([^|]*?)\s*\|\s*\[(\d{2})\]\(\.\/([^)]+)\)\s*\|\s*([^|]+?)\s*\|\s*([^|]+?)\s*\|$/gm,
  )) {
    const [, phaseCell = '', number = '', file = '', title = '', outcome = ''] = match;
    if (phaseCell !== '') {
      phase = phaseCell.replaceAll('*', '');
    }
    const doc = docs.find((candidate) => candidate.path === `docs/04-steps/${file}`);
    const content = doc?.content ?? '';
    const regression = sectionStartingWith(content, 'R —') ?? '';
    const all = checklistStats(content);
    const reg = checklistStats(regression);
    steps.push({
      number,
      title,
      phase,
      outcome,
      status: statusByNumber.get(number) ?? 'not-started',
      doc,
      checklist: {
        done: all.done - reg.done,
        open: all.open - reg.open,
        total: all.total - reg.total,
      },
      regression: reg,
    });
  }
  return steps;
}

function buildDocs(raw: Record<string, string>): DocFile[] {
  return Object.entries(raw)
    .map(([importPath, content]) => {
      const path = importPath.replace(/^(\.\.\/)+/, '');
      return {
        path,
        slug: slugForPath(path),
        title: titleOf(content, path),
        group: groupForPath(path),
        content,
        checklist: checklistStats(content),
        decisions: countDecisions(content),
      };
    })
    .toSorted((a, b) => a.path.localeCompare(b.path));
}

const rawDocs = import.meta.glob<string>(
  ['../../../../docs/**/*.md', '../../../../{README,AGENTS,CHANGELOG,SECURITY}.md'],
  { query: '?raw', import: 'default', eager: true },
);

export const docs: readonly DocFile[] = buildDocs(rawDocs);
export const knownPaths: ReadonlySet<string> = new Set(docs.map((doc) => doc.path));

export function findDoc(pathOrSlug: string): DocFile | undefined {
  return docs.find((doc) => doc.path === pathOrSlug || doc.slug === pathOrSlug);
}
