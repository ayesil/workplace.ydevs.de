import type { ReactNode } from 'react';

interface AlertProps {
  tone: 'error' | 'success' | 'info';
  children: ReactNode;
}

/**
 * Feedback text. Errors use `role="alert"` so screen readers announce them at
 * once; success and info use a polite live region. The tone is written out,
 * not shown by colour only.
 */
export function Alert({ tone, children }: AlertProps) {
  return (
    <div className={`alert alert--${tone}`} role={tone === 'error' ? 'alert' : 'status'}>
      {children}
    </div>
  );
}
