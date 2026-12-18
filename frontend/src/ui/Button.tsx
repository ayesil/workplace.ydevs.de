import type { LucideIcon } from 'lucide-react';
import { ChevronDown, LoaderCircle } from 'lucide-react';
import { forwardRef, type ButtonHTMLAttributes, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from './cx';
import { Icon } from './Icon';
import { DropdownMenu, type MenuItem } from './Menu';
import { Tooltip } from './Popover';

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'ai';
export type ButtonSize = 's' | 'm' | 'l';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  size?: ButtonSize;
  /** Keeps the width, blocks clicks and announces "busy". */
  loading?: boolean;
  icon?: LucideIcon;
  fullWidth?: boolean;
  children: ReactNode;
}

/** Buttons are verbs that name the outcome (design system §9). */
export const Button = forwardRef<HTMLButtonElement, ButtonProps>(function Button(
  {
    variant = 'secondary',
    size = 'm',
    loading = false,
    icon,
    fullWidth = false,
    type = 'button',
    className,
    children,
    onClick,
    ...rest
  },
  ref,
) {
  const { t } = useTranslation('ui');

  return (
    <button
      {...rest}
      ref={ref}
      type={type}
      className={cx('ui-button', className)}
      data-variant={variant}
      data-size={size}
      data-full-width={fullWidth ? '' : undefined}
      aria-busy={loading || undefined}
      aria-disabled={loading || undefined}
      onClick={
        loading
          ? (event) => {
              event.preventDefault();
            }
          : onClick
      }
    >
      <span
        className="ui-button__label ui-stack"
        data-direction="row"
        data-gap="2"
        data-align="center"
        data-hidden={loading ? '' : undefined}
      >
        {icon === undefined ? null : <Icon icon={icon} size={size === 'l' ? 'l' : 'm'} />}
        {children}
      </span>
      {loading ? (
        <span className="ui-button__busy">
          <Icon icon={LoaderCircle} label={t('busy')} />
        </span>
      ) : null}
    </button>
  );
});

interface IconButtonProps extends Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'children'> {
  icon: LucideIcon;
  /** Required: the accessible name and the tooltip. */
  label: string;
  variant?: ButtonVariant;
  size?: 's' | 'm';
}

export const IconButton = forwardRef<HTMLButtonElement, IconButtonProps>(function IconButton(
  { icon, label, variant = 'ghost', size = 'm', type = 'button', className, ...rest },
  ref,
) {
  return (
    <Tooltip content={label}>
      <button
        {...rest}
        ref={ref}
        type={type}
        aria-label={label}
        className={cx('ui-button', className)}
        data-variant={variant}
        data-size={size}
        data-icon-only=""
      >
        <Icon icon={icon} size={size === 's' ? 's' : 'm'} />
      </button>
    </Tooltip>
  );
});

interface SplitButtonProps {
  label: string;
  onClick: () => void;
  items: MenuItem[];
  variant?: 'primary' | 'secondary';
  icon?: LucideIcon;
}

/** One main action plus related actions in a menu. */
export function SplitButton({
  label,
  onClick,
  items,
  variant = 'primary',
  icon,
}: SplitButtonProps) {
  const { t } = useTranslation('ui');

  return (
    <div className="ui-split-button">
      <Button variant={variant} {...(icon === undefined ? {} : { icon })} onClick={onClick}>
        {label}
      </Button>
      <DropdownMenu
        items={items}
        trigger={
          <button
            type="button"
            className="ui-button"
            data-variant={variant}
            data-icon-only=""
            aria-label={t('moreActions')}
          >
            <Icon icon={ChevronDown} />
          </button>
        }
      />
    </div>
  );
}
