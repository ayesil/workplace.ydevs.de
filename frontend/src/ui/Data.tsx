import type { LucideIcon } from 'lucide-react';
import { CircleAlert, CircleCheck, CircleDot, Clock } from 'lucide-react';
import type { HTMLAttributes, ReactNode } from 'react';
import { cx } from './cx';
import { Icon } from './Icon';
import { initials } from './initials';

interface CardProps extends HTMLAttributes<HTMLElement> {
  as?: 'div' | 'section' | 'article' | 'li';
  elevated?: boolean;
  children: ReactNode;
}

export function Card({
  as: Tag = 'div',
  elevated = false,
  className,
  children,
  ...rest
}: CardProps) {
  return (
    <Tag {...rest} className={cx('ui-card', className)} data-elevated={elevated ? '' : undefined}>
      {children}
    </Tag>
  );
}

export type BadgeTone = 'neutral' | 'accent' | 'ai' | 'success' | 'warning' | 'danger' | 'info';

export function Badge({
  tone = 'neutral',
  icon,
  children,
}: {
  tone?: BadgeTone;
  icon?: LucideIcon;
  children: ReactNode;
}) {
  return (
    <span className="ui-badge" data-tone={tone}>
      {icon === undefined ? null : <Icon icon={icon} size="s" />}
      {children}
    </span>
  );
}

export type Status = 'open' | 'pending' | 'done' | 'blocked';

const STATUS: Record<Status, { tone: BadgeTone; icon: LucideIcon }> = {
  open: { tone: 'info', icon: CircleDot },
  pending: { tone: 'warning', icon: Clock },
  done: { tone: 'success', icon: CircleCheck },
  blocked: { tone: 'danger', icon: CircleAlert },
};

/** Status with icon and text, never colour alone. The caller passes the translated label. */
export function StatusBadge({ status, label }: { status: Status; label: string }) {
  return (
    <Badge tone={STATUS[status].tone} icon={STATUS[status].icon}>
      {label}
    </Badge>
  );
}

interface AvatarProps {
  name: string;
  /** Same-origin image URL only (no external image hosts, S02-F10). */
  src?: string | undefined;
  size?: 's' | 'm';
  /** Decorative when the name is shown next to it. */
  decorative?: boolean;
}

export function Avatar({ name, src, size = 'm', decorative = false }: AvatarProps) {
  const safe = src !== undefined && src.startsWith('/') && !src.startsWith('//');

  return (
    <span className="ui-avatar" data-size={size}>
      {safe ? <img src={src} alt="" /> : <span aria-hidden>{initials(name)}</span>}
      {decorative ? null : <span className="ui-visually-hidden">{name}</span>}
    </span>
  );
}

export function AvatarGroup({
  names,
  max = 4,
  label,
}: {
  names: string[];
  max?: number;
  label: string;
}) {
  const shown = names.slice(0, max);
  const rest = names.length - shown.length;

  return (
    <span className="ui-avatar-group">
      <span className="ui-visually-hidden">{label}</span>
      {shown.map((name) => (
        <Avatar key={name} name={name} size="s" decorative />
      ))}
      {rest > 0 ? (
        <span className="ui-avatar" data-size="s" aria-hidden>
          +{rest}
        </span>
      ) : null}
    </span>
  );
}

export function List({ label, children }: { label?: string; children: ReactNode }) {
  return (
    <ul className="ui-list" aria-label={label}>
      {children}
    </ul>
  );
}
