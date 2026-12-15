import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { DocumentBrowser } from './DocumentBrowser';
import { docs, findDoc } from './docs';
import { MarkdownView } from './MarkdownView';
import { ProgressBar } from './ProgressBar';
import { ProjectCockpit } from './ProjectCockpit';

describe('MarkdownView', () => {
  it('rewrites document links, keeps external links and marks unknown targets', () => {
    render(
      <MarkdownView
        path="docs/04-steps/step-00-project-bootstrap.md"
        content={[
          '# Title here',
          '[rules](../01-rules/00-golden-rules.md#g1) [web](https://example.test) [mail](mailto:a@example.test)',
          '[missing](../05-modules/missing.md) [anchor](#title-here)',
          '',
          '```mermaid',
          'flowchart LR',
          '```',
          '',
          '| A | B |',
          '| --- | --- |',
          '| 1 | 2 |',
        ].join('\n')}
      />,
    );

    expect(screen.getByRole('heading', { level: 1 })).toHaveAttribute('id', 'title-here');
    expect(screen.getByRole('link', { name: 'rules' })).toHaveAttribute(
      'href',
      '/?path=/story/project-documents--document&args=doc:docs--01-rules--00-golden-rules#g1',
    );
    expect(screen.getByRole('link', { name: 'rules' })).toHaveAttribute('target', '_top');
    expect(screen.getByRole('link', { name: 'web' })).toHaveAttribute('target', '_blank');
    expect(screen.getByRole('link', { name: 'mail' })).toHaveAttribute(
      'href',
      'mailto:a@example.test',
    );
    expect(screen.queryByRole('link', { name: 'missing' })).toBeNull();
    expect(screen.getByText('missing')).toHaveAttribute(
      'title',
      expect.stringContaining('missing.md') as string,
    );
    expect(screen.getByRole('link', { name: 'anchor' })).toHaveAttribute('href', '#title-here');
    expect(screen.getByText('Mermaid diagram (source)')).toBeInTheDocument();
    expect(screen.getByRole('table')).toBeInTheDocument();
  });
});

describe('MarkdownView task lists', () => {
  it('renders checklist boxes as labelled status marks', () => {
    render(<MarkdownView path="docs/README.md" content={'- [x] done item\n- [ ] open item'} />);
    expect(screen.queryByRole('checkbox')).toBeNull();
    expect(screen.getByText('Done:')).toHaveClass('cockpit-visually-hidden');
    expect(screen.getByText('Open:')).toHaveClass('cockpit-visually-hidden');
  });
});

describe('ProgressBar', () => {
  it('exposes an accessible progress value', () => {
    render(<ProgressBar label="Checklist" done={3} total={4} />);
    expect(screen.getByRole('progressbar', { name: 'Checklist' })).toHaveAttribute('value', '75');
    expect(screen.getByText('3 / 4 · 75 %')).toBeInTheDocument();
  });

  it('handles empty totals', () => {
    render(<ProgressBar label="Empty" done={0} total={0} />);
    expect(screen.getByRole('progressbar', { name: 'Empty' })).toHaveAttribute('value', '0');
  });
});

describe('ProjectCockpit (real docs)', () => {
  it('shows the current step, the roadmap and every document', () => {
    const currentNumber = /\*\*Step (\d{2}) —/.exec(
      findDoc('docs/04-steps/PROGRESS.md')?.content ?? '',
    )?.[1];
    expect(currentNumber).toBeDefined();
    render(<ProjectCockpit />);

    const current = screen.getByRole('region', { name: 'Where we are now' });
    expect(
      within(current).getByRole('heading', {
        level: 3,
        name: new RegExp(`^Step ${currentNumber ?? ''} —`),
      }),
    ).toBeInTheDocument();
    expect(
      within(current).getByRole('progressbar', { name: 'Step checklist' }),
    ).toBeInTheDocument();

    const roadmap = screen.getByRole('region', { name: /Roadmap — 30 steps/ });
    expect(within(roadmap).getAllByRole('link')).toHaveLength(30);

    const documents = screen.getByRole('region', {
      name: `All documents (${String(docs.length)})`,
    });
    expect(within(documents).getAllByRole('link')).toHaveLength(docs.length);
  });
});

describe('DocumentBrowser (real docs)', () => {
  it('shows the selected document and filters the list', async () => {
    render(<DocumentBrowser doc="docs--01-rules--00-golden-rules" />);

    expect(screen.getByRole('heading', { level: 1, name: /Golden Rules/ })).toBeInTheDocument();
    const nav = screen.getByRole('navigation', { name: 'Project documents' });
    expect(within(nav).getByRole('link', { current: 'page' })).toHaveTextContent('Golden Rules');

    await userEvent.type(within(nav).getByRole('searchbox'), 'no-such-term-xyz');
    expect(within(nav).getByText(/No document matches/)).toBeInTheDocument();
  });

  it('falls back to the documentation hub for an unknown slug', () => {
    render(<DocumentBrowser doc="does-not-exist" />);
    expect(screen.getByText('docs/README.md')).toBeInTheDocument();
  });
});
