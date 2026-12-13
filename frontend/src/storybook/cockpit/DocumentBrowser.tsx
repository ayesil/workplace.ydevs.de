import { useMemo, useState } from 'react';
import { docs, findDoc, GROUP_LABELS, percent, storyUrl, type DocFile } from './docs';
import { MarkdownView } from './MarkdownView';
import { ProgressBar } from './ProgressBar';

interface DocumentBrowserProps {
  /** Document slug, e.g. `docs--04-steps--PROGRESS`. */
  doc: string;
}

const GROUP_ORDER = Object.keys(GROUP_LABELS);

function groupDocs(list: readonly DocFile[]): [string, DocFile[]][] {
  const groups = new Map<string, DocFile[]>();
  for (const doc of list) {
    groups.set(doc.group, [...(groups.get(doc.group) ?? []), doc]);
  }
  return [...groups.entries()].toSorted(
    ([a], [b]) => GROUP_ORDER.indexOf(a) - GROUP_ORDER.indexOf(b),
  );
}

export function DocumentBrowser({ doc: slug }: DocumentBrowserProps) {
  const [query, setQuery] = useState('');
  const current = findDoc(slug) ?? findDoc('docs/README.md');

  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase();
    return needle === ''
      ? docs
      : docs.filter(
          (doc) =>
            doc.title.toLowerCase().includes(needle) ||
            doc.path.toLowerCase().includes(needle) ||
            doc.content.toLowerCase().includes(needle),
        );
  }, [query]);

  return (
    <div className="cockpit cockpit-browser">
      <nav className="cockpit-browser__nav" aria-label="Project documents">
        <a
          className="cockpit-browser__home"
          href="/?path=/docs/project-overview--docs"
          target="_top"
        >
          ← Project overview
        </a>
        <label className="cockpit-browser__search">
          <span>Search {docs.length} documents</span>
          <input
            type="search"
            value={query}
            onChange={(event) => {
              setQuery(event.target.value);
            }}
            placeholder="e.g. tenant, Unterweisung, ADR"
          />
        </label>
        {groupDocs(filtered).map(([group, list]) => (
          <section key={group} className="cockpit-browser__group">
            <h2>{GROUP_LABELS[group] ?? group}</h2>
            <ul>
              {list.map((doc) => (
                <li key={doc.path}>
                  <a
                    href={storyUrl(doc.slug)}
                    target="_top"
                    aria-current={doc.path === current?.path ? 'page' : undefined}
                  >
                    <span className="cockpit-browser__title">{doc.title}</span>
                    {doc.checklist.total > 0 && (
                      <span className="cockpit-browser__meta">
                        {doc.checklist.done}/{doc.checklist.total} · {percent(doc.checklist)} %
                      </span>
                    )}
                  </a>
                </li>
              ))}
            </ul>
          </section>
        ))}
        {filtered.length === 0 && <p className="cockpit-muted">No document matches “{query}”.</p>}
      </nav>

      <main className="cockpit-browser__content">
        {current === undefined ? (
          <p>Document not found.</p>
        ) : (
          <>
            <header className="cockpit-browser__header">
              <code>{current.path}</code>
              {current.checklist.total > 0 && (
                <ProgressBar
                  label="Checklist"
                  done={current.checklist.done}
                  total={current.checklist.total}
                />
              )}
              {current.decisions > 0 && (
                <span className="cockpit-badge cockpit-badge--warning">
                  {current.decisions} open decision{current.decisions === 1 ? '' : 's'}
                </span>
              )}
            </header>
            <MarkdownView path={current.path} content={current.content} />
          </>
        )}
      </main>
    </div>
  );
}
