import {
  checklistItems,
  docs,
  findDoc,
  GROUP_LABELS,
  parseSteps,
  percent,
  sectionStartingWith,
  storyUrl,
  type ChecklistItem,
  type DocFile,
  type Step,
  type StepStatus,
} from './docs';
import type { ReactNode } from 'react';
import { MarkdownView } from './MarkdownView';
import { ProgressBar } from './ProgressBar';

const STATUS_LABEL: Record<StepStatus, string> = {
  'not-started': 'Not started',
  'in-progress': 'In progress',
  review: 'In gate review',
  done: 'Done',
  blocked: 'Blocked',
};

const AREA_LABEL: Record<string, string> = {
  P: 'Product & governance',
  B: 'Backend',
  F: 'Frontend & design',
  A: 'AI',
  S: 'Security & privacy',
  T: 'Tests & tooling',
  O: 'Ops & DevOps',
  D: 'Docs',
  R: 'Regression checks',
};

const LOCAL_LINKS = [
  { label: 'App (SPA through Symfony)', href: 'https://workplace.ddev.site' },
  { label: 'Health', href: 'https://workplace.ddev.site/health' },
  { label: 'API problem example', href: 'https://workplace.ddev.site/api/v1/does-not-exist' },
  { label: 'Symfony profiler', href: 'https://workplace.ddev.site/_profiler' },
  { label: 'Mailpit', href: 'https://workplace.ddev.site:8026' },
];

function DocLink({ doc, children }: { doc: DocFile | undefined; children?: ReactNode }) {
  if (doc === undefined) {
    return <span>{children}</span>;
  }
  return (
    <a href={storyUrl(doc.slug)} target="_top">
      {children ?? doc.title}
    </a>
  );
}

function StatusBadge({ status }: { status: StepStatus }) {
  return <span className={`cockpit-badge cockpit-badge--${status}`}>{STATUS_LABEL[status]}</span>;
}

function Kpi({ label, value, hint }: { label: string; value: string; hint: string }) {
  return (
    <div className="cockpit-kpi">
      <span className="cockpit-kpi__value">{value}</span>
      <span className="cockpit-kpi__label">{label}</span>
      <span className="cockpit-kpi__hint">{hint}</span>
    </div>
  );
}

function areaOf(item: ChecklistItem): string {
  return /^S\d{2}-([A-Z])/.exec(item.id)?.[1] ?? '?';
}

function CurrentStep({ step }: { step: Step }) {
  const items = checklistItems(step.doc?.content ?? '');
  const areas = Object.keys(AREA_LABEL)
    .map((area) => {
      const list = items.filter((item) => areaOf(item) === area);
      return { area, done: list.filter((item) => item.done).length, total: list.length };
    })
    .filter((area) => area.total > 0);
  const open = items.filter((item) => !item.done);
  const gateReport = findDoc(`docs/04-steps/gate-reports/step-${step.number}.md`);

  return (
    <section className="cockpit-section" aria-labelledby="where-we-are">
      <h2 id="where-we-are">Where we are now</h2>
      <article className="cockpit-card cockpit-card--current">
        <header className="cockpit-card__header">
          <div>
            <p className="cockpit-eyebrow">Current step · {step.phase}</p>
            <h3>
              Step {step.number} — {step.title}
            </h3>
            <p className="cockpit-muted">{step.outcome}</p>
          </div>
          <StatusBadge status={step.status} />
        </header>

        <ProgressBar
          label="Step checklist"
          done={step.checklist.done}
          total={step.checklist.total}
        />
        <ProgressBar
          label="Regression checks (carried into every master check)"
          done={step.regression.done}
          total={step.regression.total}
        />

        <div className="cockpit-areas">
          {areas.map(({ area, done, total }) => (
            <ProgressBar
              key={area}
              label={`${area} · ${AREA_LABEL[area] ?? area}`}
              done={done}
              total={total}
            />
          ))}
        </div>

        <p className="cockpit-links">
          <DocLink doc={step.doc}>Open the step file</DocLink>
          {gateReport !== undefined && <DocLink doc={gateReport}>Gate report</DocLink>}
          <DocLink doc={findDoc('docs/04-steps/master-check.md')}>Master check</DocLink>
          <DocLink doc={findDoc('docs/04-steps/PROGRESS.md')}>Progress tracker</DocLink>
        </p>

        <h4>Open items ({open.length})</h4>
        <ul className="cockpit-todo">
          {open.map((item) => (
            <li key={item.id}>
              <span className="cockpit-todo__id">{item.id}</span>
              <span>
                <MarkdownView path={step.doc?.path ?? ''} content={item.text} />
                {item.status !== null && (
                  <span className="cockpit-todo__status">
                    <MarkdownView path={step.doc?.path ?? ''} content={item.status} />
                  </span>
                )}
              </span>
            </li>
          ))}
        </ul>
      </article>
    </section>
  );
}

function Roadmap({ steps }: { steps: readonly Step[] }) {
  const phases = [...new Set(steps.map((step) => step.phase))];

  return (
    <section className="cockpit-section" aria-labelledby="roadmap">
      <h2 id="roadmap">Roadmap — {steps.length} steps</h2>
      <p className="cockpit-muted">
        A step starts only after the previous step and the full master check have passed (golden
        rule G1). Numbers come from the checkboxes in each step file.
      </p>
      {phases.map((phase) => (
        <div key={phase} className="cockpit-phase">
          <h3>{phase}</h3>
          <div className="cockpit-grid">
            {steps
              .filter((step) => step.phase === phase)
              .map((step) => (
                <a
                  key={step.number}
                  className="cockpit-step"
                  data-status={step.status}
                  href={step.doc === undefined ? undefined : storyUrl(step.doc.slug)}
                  target="_top"
                >
                  <span className="cockpit-step__head">
                    <span className="cockpit-step__number">{step.number}</span>
                    <StatusBadge status={step.status} />
                  </span>
                  <span className="cockpit-step__title">{step.title}</span>
                  <span className="cockpit-step__outcome">{step.outcome}</span>
                  <ProgressBar
                    label="Checklist"
                    done={step.checklist.done}
                    total={step.checklist.total}
                  />
                </a>
              ))}
          </div>
        </div>
      ))}
    </section>
  );
}

function DocumentMap() {
  const groups = Object.keys(GROUP_LABELS)
    .map((group) => ({ group, list: docs.filter((doc) => doc.group === group) }))
    .filter(({ list }) => list.length > 0);

  return (
    <section className="cockpit-section" aria-labelledby="documents">
      <h2 id="documents">All documents ({docs.length})</h2>
      <p className="cockpit-muted">
        Every link opens the document inside Storybook. Links between documents work there as well.
      </p>
      <div className="cockpit-grid cockpit-grid--wide">
        {groups.map(({ group, list }) => (
          <div key={group} className="cockpit-card">
            <h3>{GROUP_LABELS[group]}</h3>
            <ul className="cockpit-doclist">
              {list.map((doc) => (
                <li key={doc.path}>
                  <DocLink doc={doc} />
                  <span className="cockpit-doclist__meta">
                    {doc.checklist.total > 0 &&
                      `${String(percent(doc.checklist))} % of ${String(doc.checklist.total)}`}
                    {doc.decisions > 0 &&
                      ` · ${String(doc.decisions)} decision${doc.decisions === 1 ? '' : 's'}`}
                  </span>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
    </section>
  );
}

export function ProjectCockpit() {
  const readme = findDoc('docs/04-steps/README.md');
  const progress = findDoc('docs/04-steps/PROGRESS.md');
  const changelog = findDoc('CHANGELOG.md');
  const steps = parseSteps(readme?.content ?? '', progress?.content ?? '', docs);
  const current =
    steps.find((step) => step.status === 'in-progress' || step.status === 'review') ??
    steps.find((step) => step.status !== 'done');
  const doneSteps = steps.filter((step) => step.status === 'done').length;
  const allItems = steps.reduce(
    (sum, step) => ({
      done: sum.done + step.checklist.done,
      total: sum.total + step.checklist.total,
    }),
    { done: 0, total: 0 },
  );
  const decisions = docs.reduce((sum, doc) => sum + doc.decisions, 0);
  const adrs = docs.filter((doc) => doc.group === 'adr' && /\d{4}-/.test(doc.path)).length;
  const gateReport =
    current === undefined
      ? undefined
      : findDoc(`docs/04-steps/gate-reports/step-${current.number}.md`);
  const evidence = sectionStartingWith(gateReport?.content ?? '', '3. Evidence');
  const notRun = sectionStartingWith(
    gateReport?.content ?? '',
    '4. Commands that could not be run',
  );
  const decisionLog = sectionStartingWith(progress?.content ?? '', 'Decision log');
  const openDecisions = sectionStartingWith(progress?.content ?? '', 'Open decisions');
  const unreleased = sectionStartingWith(changelog?.content ?? '', 'Unreleased');

  return (
    <div className="cockpit">
      <header className="cockpit-hero">
        <p className="cockpit-eyebrow">Workplace · development cockpit</p>
        <h1>What we built and where we stand</h1>
        <p className="cockpit-lead">
          This page is generated from the Markdown files in <code>docs/</code>. Tick a checkbox or
          change a status there, and this page follows. Start with the{' '}
          <DocLink doc={findDoc('docs/01-rules/00-golden-rules.md')}>golden rules</DocLink> and the{' '}
          <DocLink doc={findDoc('docs/README.md')}>documentation hub</DocLink>.
        </p>
      </header>

      <div className="cockpit-kpis">
        <Kpi
          label="Steps completed"
          value={`${String(doneSteps)} / ${String(steps.length)}`}
          hint="gate passed + tag"
        />
        <Kpi
          label={`Step ${current?.number ?? '—'} progress`}
          value={`${String(current === undefined ? 0 : percent(current.checklist))} %`}
          hint={
            current === undefined
              ? ''
              : `${String(current.checklist.done)} of ${String(current.checklist.total)} items`
          }
        />
        <Kpi
          label="All step items"
          value={`${String(allItems.done)} / ${String(allItems.total)}`}
          hint={`${String(percent({ ...allItems, open: allItems.total - allItems.done }))} % of the whole plan`}
        />
        <Kpi label="Open decisions" value={String(decisions)} hint="TODO(decision) in all docs" />
        <Kpi label="Architecture decisions" value={String(adrs)} hint="accepted ADRs" />
        <Kpi label="Documents" value={String(docs.length)} hint="readable in this Storybook" />
      </div>

      {current !== undefined && <CurrentStep step={current} />}

      <section className="cockpit-section" aria-labelledby="done">
        <h2 id="done">What we have done</h2>
        <div className="cockpit-grid cockpit-grid--wide">
          {unreleased !== undefined && changelog !== undefined && (
            <article className="cockpit-card">
              <h3>Delivered (CHANGELOG)</h3>
              <MarkdownView path={changelog.path} content={unreleased} />
            </article>
          )}
          {decisionLog !== undefined && progress !== undefined && (
            <article className="cockpit-card">
              <h3>Decision log</h3>
              <MarkdownView path={progress.path} content={decisionLog} />
            </article>
          )}
        </div>
        {evidence !== undefined && gateReport !== undefined && (
          <article className="cockpit-card">
            <h3>Verified quality gates (evidence from the gate report)</h3>
            <MarkdownView path={gateReport.path} content={evidence} />
          </article>
        )}
        {notRun !== undefined && gateReport !== undefined && (
          <article className="cockpit-card">
            <h3>Not run yet (golden rule G51)</h3>
            <MarkdownView path={gateReport.path} content={notRun} />
          </article>
        )}
      </section>

      {openDecisions !== undefined && progress !== undefined && (
        <section className="cockpit-section" aria-labelledby="decisions">
          <h2 id="decisions">Open decisions for the product owner</h2>
          <article className="cockpit-card">
            <MarkdownView path={progress.path} content={openDecisions} />
          </article>
        </section>
      )}

      <Roadmap steps={steps} />
      <DocumentMap />

      <section className="cockpit-section" aria-labelledby="local">
        <h2 id="local">Local development</h2>
        <div className="cockpit-grid">
          <article className="cockpit-card">
            <h3>Running services</h3>
            <ul className="cockpit-doclist">
              {LOCAL_LINKS.map((link) => (
                <li key={link.href}>
                  <a href={link.href} target="_blank" rel="noreferrer noopener">
                    {link.label}
                  </a>
                </li>
              ))}
            </ul>
          </article>
          <article className="cockpit-card">
            <h3>Commands</h3>
            <MarkdownView
              path="README.md"
              content={
                sectionStartingWith(findDoc('README.md')?.content ?? '', 'Everyday commands') ?? ''
              }
            />
          </article>
        </div>
      </section>
    </div>
  );
}
