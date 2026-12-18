import type { LucideIcon } from 'lucide-react';
import { cx } from './cx';

export type IconSize = 's' | 'm' | 'l';

interface IconProps {
  icon: LucideIcon;
  size?: IconSize;
  /** Text for a meaningful icon; omit for a decorative icon next to text. */
  label?: string;
  className?: string;
}

/** Lucide icon, 1.5 px stroke, 16/20/24 px (design system §7). */
export function Icon({ icon: Glyph, size = 'm', label, className }: IconProps) {
  const glyph = (
    <Glyph className={cx('ui-icon', className)} data-size={size} aria-hidden focusable={false} />
  );

  return label === undefined ? (
    glyph
  ) : (
    <>
      {glyph}
      <span className="ui-visually-hidden">{label}</span>
    </>
  );
}
