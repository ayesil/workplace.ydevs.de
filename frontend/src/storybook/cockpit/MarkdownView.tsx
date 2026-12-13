import {
  createContext,
  isValidElement,
  useContext,
  type ComponentPropsWithoutRef,
  type ReactNode,
} from 'react';
import Markdown, { type Components } from 'react-markdown';
import remarkGfm from 'remark-gfm';
import { findDoc, headingAnchor, knownPaths, resolveDocLink, storyUrl } from './docs';

interface MarkdownViewProps {
  /** Repository-relative path of the document, used to resolve relative links. */
  path: string;
  content: string;
}

const DocumentPath = createContext('');

function textOf(node: ReactNode): string {
  if (typeof node === 'string' || typeof node === 'number') {
    return String(node);
  }
  if (Array.isArray(node)) {
    return node.map((child: ReactNode) => textOf(child)).join('');
  }
  if (isValidElement<{ children?: ReactNode }>(node)) {
    return textOf(node.props.children);
  }
  return '';
}

function H1({ children }: ComponentPropsWithoutRef<'h1'>) {
  return <h1 id={headingAnchor(textOf(children))}>{children}</h1>;
}
function H2({ children }: ComponentPropsWithoutRef<'h2'>) {
  return <h2 id={headingAnchor(textOf(children))}>{children}</h2>;
}
function H3({ children }: ComponentPropsWithoutRef<'h3'>) {
  return <h3 id={headingAnchor(textOf(children))}>{children}</h3>;
}
function H4({ children }: ComponentPropsWithoutRef<'h4'>) {
  return <h4 id={headingAnchor(textOf(children))}>{children}</h4>;
}

function Link({ href = '', children }: ComponentPropsWithoutRef<'a'>) {
  const path = useContext(DocumentPath);

  if (href.startsWith('#')) {
    return <a href={href}>{children}</a>;
  }
  if (/^https?:\/\//.test(href) || href.startsWith('mailto:')) {
    return (
      <a href={href} target="_blank" rel="noreferrer noopener">
        {children}
      </a>
    );
  }
  const target = resolveDocLink(path, href, knownPaths);
  const doc = target === null ? undefined : findDoc(target.path);
  if (target === null || doc === undefined) {
    return (
      <span
        className="cockpit-md__dead-link"
        title={`Not a document in this repository view: ${href}`}
      >
        {children}
      </span>
    );
  }
  return (
    <a href={storyUrl(doc.slug, target.anchor)} target="_top">
      {children}
    </a>
  );
}

function Code({ className, children }: ComponentPropsWithoutRef<'code'>) {
  if (className === 'language-mermaid') {
    return (
      <span className="cockpit-md__mermaid">
        <span className="cockpit-md__mermaid-label">Mermaid diagram (source)</span>
        <code>{children}</code>
      </span>
    );
  }
  return <code className={className}>{children}</code>;
}

/** GFM task-list checkboxes become a labelled status mark instead of an unlabelled input. */
function Input({ type, checked }: ComponentPropsWithoutRef<'input'>) {
  if (type !== 'checkbox') {
    return null;
  }
  return (
    <span className="cockpit-md__check">
      <span aria-hidden="true">{checked === true ? '☑' : '☐'}</span>
      <span className="cockpit-visually-hidden">{checked === true ? 'Done: ' : 'Open: '}</span>
    </span>
  );
}

function Table({ children }: ComponentPropsWithoutRef<'table'>) {
  return (
    <div className="cockpit-md__table">
      <table>{children}</table>
    </div>
  );
}

const components: Components = {
  h1: H1,
  h2: H2,
  h3: H3,
  h4: H4,
  a: Link,
  code: Code,
  table: Table,
  input: Input,
};

export function MarkdownView({ path, content }: MarkdownViewProps) {
  return (
    <DocumentPath value={path}>
      <div className="cockpit-md">
        <Markdown remarkPlugins={[remarkGfm]} components={components}>
          {content}
        </Markdown>
      </div>
    </DocumentPath>
  );
}
