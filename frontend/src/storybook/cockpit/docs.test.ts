import {
  checklistItems,
  checklistStats,
  countDecisions,
  docs,
  findDoc,
  groupForPath,
  headingAnchor,
  knownPaths,
  parseSteps,
  resolveDocLink,
  sectionStartingWith,
  slugForPath,
  storyUrl,
  type DocFile,
} from './docs';

const known = new Set([
  'README.md',
  'docs/README.md',
  'docs/01-rules/00-golden-rules.md',
  'docs/02-architecture/adr/0002-hosting-allinkl-first.md',
  'docs/04-steps/README.md',
  'docs/04-steps/step-00-project-bootstrap.md',
]);

describe('cockpit document helpers', () => {
  it('builds URL-safe slugs and groups from repository paths', () => {
    expect(slugForPath('docs/02-architecture/adr/0001-modular-monolith.md')).toBe(
      'docs--02-architecture--adr--0001-modular-monolith',
    );
    expect(groupForPath('CHANGELOG.md')).toBe('root');
    expect(groupForPath('docs/README.md')).toBe('docs');
    expect(groupForPath('docs/04-steps/gate-reports/step-00.md')).toBe('gate-reports');
    expect(storyUrl('docs--README', 'x')).toBe(
      '/?path=/story/project-documents--document&args=doc:docs--README#x',
    );
  });

  it('counts checklist items and decisions', () => {
    const content =
      '- [x] a\n- [X] b\n- [ ] c\n  - [ ] nested\ntext - [ ] inline\nTODO(decision) and TODO(decision)';
    expect(checklistStats(content)).toEqual({ done: 2, open: 2, total: 4 });
    expect(countDecisions(content)).toBe(2);
  });

  it('parses checklist items with sections and status notes', () => {
    const items = checklistItems(
      '### B — Backend\n- [x] S00-B01 Symfony. _Done: 8.2.1._\n### O — Ops\n- [ ] S00-O05b Key setup. _Status: Open: owner._\n- [ ] not an item',
    );
    expect(items).toEqual([
      { id: 'S00-B01', done: true, text: 'Symfony.', status: '8.2.1.', section: 'B — Backend' },
      {
        id: 'S00-O05b',
        done: false,
        text: 'Key setup.',
        status: 'Open: owner.',
        section: 'O — Ops',
      },
    ]);
  });

  it('resolves relative links between documents', () => {
    const from = 'docs/04-steps/step-00-project-bootstrap.md';
    expect(resolveDocLink(from, '../01-rules/00-golden-rules.md#g1', known)).toEqual({
      path: 'docs/01-rules/00-golden-rules.md',
      anchor: 'g1',
    });
    expect(resolveDocLink(from, './README.md', known)?.path).toBe('docs/04-steps/README.md');
    expect(resolveDocLink('docs/README.md', './04-steps/', known)?.path).toBe(
      'docs/04-steps/README.md',
    );
    expect(resolveDocLink('docs/00-product/x.md', '../../README.md', known)?.path).toBe(
      'README.md',
    );
    expect(resolveDocLink(from, '../05-modules/missing.md', known)).toBeNull();
    expect(resolveDocLink(from, 'https://example.test', known)).toBeNull();
    expect(resolveDocLink(from, '#anchor', known)).toBeNull();
  });

  it('creates GitHub-style heading anchors', () => {
    expect(headingAnchor('9. Voice, tone and micro-copy')).toBe('9-voice-tone-and-micro-copy');
    expect(headingAnchor('R — Regression checks')).toBe('r--regression-checks');
    expect(headingAnchor('Verification checklist (Step 00)')).toBe(
      'verification-checklist-step-00',
    );
  });

  it('extracts sections by heading prefix', () => {
    const content = '# T\n## 1. Intro\nhello\n## 2. Next\nworld';
    expect(sectionStartingWith(content, '2.')).toBe('world');
    expect(sectionStartingWith(content, '3.')).toBeUndefined();
  });

  it('parses steps with phase, status and checklist without regression items', () => {
    const readme = [
      '## 3. Step overview',
      '| Phase | Step | Title | Main outcome |',
      '| --- | --- | --- | --- |',
      '| **A. Foundation** | [00](./step-00-project-bootstrap.md) | Bootstrap | Repo |',
      '| | [01](./step-01-platform-kernel.md) | Kernel | Tenancy |',
    ].join('\n');
    const progress = '| 00 | Bootstrap | 🟡 | | | | |\n| 01 | Kernel | ⬜ | | | | |';
    const step00: DocFile = {
      path: 'docs/04-steps/step-00-project-bootstrap.md',
      slug: 'x',
      title: 'Step 00',
      group: '04-steps',
      content:
        '## Checklist\n- [x] a\n- [ ] b\n## R — Regression checks\n- [x] r1\n- [ ] r2\n## Demo',
      checklist: { done: 2, open: 2, total: 4 },
      decisions: 0,
    };

    const steps = parseSteps(readme, progress, [step00]);

    expect(steps.map((step) => [step.number, step.phase, step.status])).toEqual([
      ['00', 'A. Foundation', 'in-progress'],
      ['01', 'A. Foundation', 'not-started'],
    ]);
    expect(steps[0]?.checklist).toEqual({ done: 1, open: 1, total: 2 });
    expect(steps[0]?.regression).toEqual({ done: 1, open: 1, total: 2 });
    expect(steps[1]?.doc).toBeUndefined();
  });
});

describe('real documentation', () => {
  it('loads every Markdown file of docs/ and the repository root', () => {
    expect(findDoc('docs/01-rules/00-golden-rules.md')?.title).toContain('Golden Rules');
    expect(findDoc('README.md')).toBeDefined();
    expect(knownPaths.size).toBe(docs.length);
    expect(docs.length).toBeGreaterThan(50);
  });

  it('lists all 30 steps of the plan, each with a step file', () => {
    const steps = parseSteps(
      findDoc('docs/04-steps/README.md')?.content ?? '',
      findDoc('docs/04-steps/PROGRESS.md')?.content ?? '',
      docs,
    );
    expect(steps).toHaveLength(30);
    expect(steps.filter((step) => step.doc === undefined)).toEqual([]);
    expect(steps.every((step) => step.checklist.total > 0 && step.regression.total > 0)).toBe(true);
  });
});
