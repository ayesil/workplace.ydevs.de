import { CircleAlert, CircleCheck, Info, X } from 'lucide-react';
import { Toast as RadixToast } from 'radix-ui';
import { useSyncExternalStore, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Icon } from './Icon';
import { currentToasts, dismissToast, subscribeToasts } from './toastStore';

const ICONS = { info: Info, success: CircleCheck, danger: CircleAlert } as const;

/**
 * Toast region (F6 jumps to it). Toasts are polite live regions; the timer
 * pauses on hover and focus. Errors that need action belong in an InlineAlert.
 */
export function ToastProvider({ children }: { children: ReactNode }) {
  const { t } = useTranslation('ui');
  const messages = useSyncExternalStore(subscribeToasts, currentToasts);

  return (
    <RadixToast.Provider duration={6000} label={t('toast.region', { hotkey: 'F6' })}>
      {children}
      {messages.map((message) => (
        <RadixToast.Root
          key={message.id}
          className="ui-toast"
          type={message.tone === 'danger' ? 'foreground' : 'background'}
          onOpenChange={(open) => {
            if (!open) {
              dismissToast(message.id);
            }
          }}
        >
          <Icon icon={ICONS[message.tone]} />
          <div className="ui-alert__body">
            <RadixToast.Title className="ui-alert__title">{message.title}</RadixToast.Title>
            {message.description === undefined ? null : (
              <RadixToast.Description>{message.description}</RadixToast.Description>
            )}
          </div>
          <RadixToast.Close
            className="ui-button"
            data-variant="ghost"
            data-size="s"
            data-icon-only=""
            aria-label={t('dismiss')}
          >
            <Icon icon={X} size="s" />
          </RadixToast.Close>
        </RadixToast.Root>
      ))}
      <RadixToast.Viewport className="ui-toast-viewport" hotkey={['F6']} />
    </RadixToast.Provider>
  );
}
