import type { HTMLAttributes, ReactNode } from 'react';
import { cx } from './cx';

interface TextProps extends HTMLAttributes<HTMLElement> {
  as?: 'p' | 'span' | 'div' | 'strong';
  size?: 'xs' | 'sm' | 'base';
  tone?: 'default' | 'muted' | 'subtle';
  /** Tabular figures for times, amounts and tables. */
  numeric?: boolean;
  children: ReactNode;
}

export function Text({
  as: Tag = 'p',
  size = 'base',
  tone = 'default',
  numeric = false,
  className,
  children,
  ...rest
}: TextProps) {
  return (
    <Tag
      {...rest}
      className={cx('ui-text', className)}
      data-size={size}
      data-tone={tone}
      data-numeric={numeric ? '' : undefined}
    >
      {children}
    </Tag>
  );
}

type HeadingLevel = 1 | 2 | 3 | 4;
type HeadingSize = 'lg' | 'xl' | '2xl' | '3xl' | '4xl';

const DEFAULT_SIZE: Record<HeadingLevel, HeadingSize> = { 1: '3xl', 2: '2xl', 3: 'xl', 4: 'lg' };
const TAGS = { 1: 'h1', 2: 'h2', 3: 'h3', 4: 'h4' } as const;

interface HeadingProps extends HTMLAttributes<HTMLHeadingElement> {
  level: HeadingLevel;
  /** Visual size; the level stays correct for the document outline. */
  size?: HeadingSize;
  children: ReactNode;
}

export function Heading({ level, size, className, children, ...rest }: HeadingProps) {
  const Tag = TAGS[level];

  return (
    <Tag {...rest} className={cx('ui-heading', className)} data-size={size ?? DEFAULT_SIZE[level]}>
      {children}
    </Tag>
  );
}
