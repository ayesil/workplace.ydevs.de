import { useState, type ReactNode } from 'react';
import { ApiProblem } from '@/lib/api/problem';
import { ReauthDialog } from './ReauthDialog';

/** The dialog handles this answer; no error text is needed. */
export function needsReauth(error: unknown): boolean {
  return error instanceof ApiProblem && error.slug === 'reauthentication-required';
}

/**
 * Runs a sensitive action; when the server asks for re-authentication, shows
 * the password dialog and runs the action again afterwards.
 */
export function useReauthGuard(): {
  run: (action: () => Promise<unknown>) => void;
  dialog: ReactNode;
} {
  const [pending, setPending] = useState<(() => Promise<unknown>) | null>(null);

  const run = (action: () => Promise<unknown>) => {
    action().catch((error: unknown) => {
      if (needsReauth(error)) {
        setPending(() => action);
      }
    });
  };

  const dialog = (
    <ReauthDialog
      open={pending !== null}
      onCancel={() => {
        setPending(null);
      }}
      onConfirmed={() => {
        const action = pending;
        setPending(null);
        if (action !== null) {
          void action().catch(() => null);
        }
      }}
    />
  );

  return { run, dialog };
}
