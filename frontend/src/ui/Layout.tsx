import type { HTMLAttributes, ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from './cx';

type Gap = '1' | '2' | '3' | '4' | '6' | '8';

interface StackProps extends HTMLAttributes<HTMLElement> {
  as?: 'div' | 'section' | 'ul' | 'ol' | 'form' | 'footer' | 'header';
  direction?: 'column' | 'row';
  gap?: Gap;
  align?: 'start' | 'center' | 'end';
  justify?: 'start' | 'between' | 'end';
  children: ReactNode;
}

/** One-dimensional layout with token gaps. */
export function Stack({
  as: Tag = 'div',
  direction = 'column',
  gap = '4',
  align,
  justify,
  className,
  children,
  ...rest
}: StackProps) {
  return (
    <Tag
      {...rest}
      className={cx('ui-stack', className)}
      data-direction={direction}
      data-gap={gap}
      data-align={align}
      data-justify={justify}
    >
      {children}
    </Tag>
  );
}

/** Responsive grid: as many columns as fit, each at least the panel width. */
export function Grid({ className, children, ...rest }: HTMLAttributes<HTMLDivElement>) {
  return (
    <div {...rest} className={cx('ui-grid', className)}>
      {children}
    </div>
  );
}

export function Divider({
  orientation = 'horizontal',
}: {
  orientation?: 'horizontal' | 'vertical';
}) {
  return (
    <hr aria-orientation={orientation} className="ui-divider" data-orientation={orientation} />
  );
}

/** Text for screen readers only. */
export function VisuallyHidden({ children }: { children: ReactNode }) {
  return <span className="ui-visually-hidden">{children}</span>;
}

/** First focus stop of every page (WCAG 2.4.1); the target must be focusable. */
export function SkipLink({ target = 'main-content' }: { target?: string }) {
  const { t } = useTranslation('ui');

  return (
    <a className="ui-skip-link" href={`#${target}`}>
      {t('skipLink')}
    </a>
  );
}
