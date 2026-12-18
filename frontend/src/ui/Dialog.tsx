import { X } from 'lucide-react';
import { AlertDialog as RadixAlert, Dialog as RadixDialog } from 'radix-ui';
import { useEffect, useId, useRef, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from './Button';
import { TextField } from './Field';
import { Icon } from './Icon';

/**
 * Radix returns focus only to its own Trigger. Our overlays open from any
 * button (controlled `open`), so they remember the focused element and
 * return to it on close.
 */
function useReturnFocus(open: boolean): (event: Event) => void {
  const opener = useRef<HTMLElement | null>(null);
  useEffect(() => {
    if (open && document.activeElement instanceof HTMLElement) {
      opener.current = document.activeElement;
    }
  }, [open]);

  return (event: Event) => {
    event.preventDefault();
    opener.current?.focus();
  };
}

interface DialogProps {
  open: boolean;
  title: string;
  description?: string;
  onClose: () => void;
  children: ReactNode;
  footer?: ReactNode;
}

/**
 * Modal dialog: focus is trapped, the page behind is inert, Escape closes it
 * and focus returns to the element that opened it.
 */
export function Dialog({ open, title, description, onClose, children, footer }: DialogProps) {
  const { t } = useTranslation('ui');
  const returnFocus = useReturnFocus(open);

  return (
    <RadixDialog.Root
      open={open}
      onOpenChange={(next) => {
        if (!next) {
          onClose();
        }
      }}
    >
      <RadixDialog.Portal>
        <RadixDialog.Overlay className="ui-overlay" />
        <RadixDialog.Content
          onCloseAutoFocus={returnFocus}
          className="ui-dialog"
          {...(description === undefined ? { 'aria-describedby': undefined } : {})}
        >
          <div className="ui-dialog__header">
            <RadixDialog.Title className="ui-heading" data-size="xl">
              {title}
            </RadixDialog.Title>
            <RadixDialog.Close
              className="ui-button"
              data-variant="ghost"
              data-size="s"
              data-icon-only=""
              aria-label={t('close')}
            >
              <Icon icon={X} size="s" />
            </RadixDialog.Close>
          </div>
          {description === undefined ? null : (
            <RadixDialog.Description className="ui-text" data-tone="muted">
              {description}
            </RadixDialog.Description>
          )}
          {children}
          {footer === undefined ? null : <div className="ui-dialog__footer">{footer}</div>}
        </RadixDialog.Content>
      </RadixDialog.Portal>
    </RadixDialog.Root>
  );
}

interface ConfirmDialogProps {
  open: boolean;
  title: string;
  description: string;
  confirmLabel: string;
  cancelLabel: string;
  onConfirm: () => void;
  onCancel: () => void;
  tone?: 'default' | 'danger';
  /** For destructive actions: the user must type this text first. */
  typedConfirmation?: string;
}

/** Asks before an action that cannot be undone. Prefer undo where it is safe. */
export function ConfirmDialog({
  open,
  title,
  description,
  confirmLabel,
  cancelLabel,
  onConfirm,
  onCancel,
  tone = 'default',
  typedConfirmation,
}: ConfirmDialogProps) {
  const { t } = useTranslation('ui');
  const [typed, setTyped] = useState('');
  const returnFocus = useReturnFocus(open);
  const blocked = typedConfirmation !== undefined && typed.trim() !== typedConfirmation;

  return (
    <RadixAlert.Root
      open={open}
      onOpenChange={(next) => {
        if (!next) {
          setTyped('');
          onCancel();
        }
      }}
    >
      <RadixAlert.Portal>
        <RadixAlert.Overlay className="ui-overlay" />
        <RadixAlert.Content className="ui-dialog" onCloseAutoFocus={returnFocus}>
          <RadixAlert.Title className="ui-heading" data-size="xl">
            {title}
          </RadixAlert.Title>
          <RadixAlert.Description className="ui-text" data-tone="muted">
            {description}
          </RadixAlert.Description>
          {typedConfirmation === undefined ? null : (
            <TextField
              label={t('confirm.typeToConfirm', { text: typedConfirmation })}
              value={typed}
              autoComplete="off"
              onChange={(event) => {
                setTyped(event.target.value);
              }}
            />
          )}
          <div className="ui-dialog__footer">
            <RadixAlert.Cancel asChild>
              <Button>{cancelLabel}</Button>
            </RadixAlert.Cancel>
            <RadixAlert.Action asChild>
              <Button
                variant={tone === 'danger' ? 'danger' : 'primary'}
                disabled={blocked}
                onClick={() => {
                  setTyped('');
                  onConfirm();
                }}
              >
                {confirmLabel}
              </Button>
            </RadixAlert.Action>
          </div>
        </RadixAlert.Content>
      </RadixAlert.Portal>
    </RadixAlert.Root>
  );
}

interface DrawerProps {
  open: boolean;
  title: string;
  onClose: () => void;
  side?: 'start' | 'end';
  children: ReactNode;
}

/** Side sheet for navigation and secondary tasks. Same focus rules as Dialog. */
export function Drawer({ open, title, onClose, side = 'end', children }: DrawerProps) {
  const { t } = useTranslation('ui');
  const titleId = useId();
  const returnFocus = useReturnFocus(open);

  return (
    <RadixDialog.Root
      open={open}
      onOpenChange={(next) => {
        if (!next) {
          onClose();
        }
      }}
    >
      <RadixDialog.Portal>
        <RadixDialog.Overlay className="ui-overlay" />
        <RadixDialog.Content
          onCloseAutoFocus={returnFocus}
          className="ui-drawer"
          data-side={side}
          aria-labelledby={titleId}
          aria-describedby={undefined}
        >
          <div className="ui-dialog__header">
            <RadixDialog.Title id={titleId} className="ui-heading" data-size="lg">
              {title}
            </RadixDialog.Title>
            <RadixDialog.Close
              className="ui-button"
              data-variant="ghost"
              data-size="s"
              data-icon-only=""
              aria-label={t('close')}
            >
              <Icon icon={X} size="s" />
            </RadixDialog.Close>
          </div>
          {children}
        </RadixDialog.Content>
      </RadixDialog.Portal>
    </RadixDialog.Root>
  );
}
