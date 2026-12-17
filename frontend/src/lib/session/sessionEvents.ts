/**
 * The API client reports an expired session here (401 during use). The app
 * shows a sign-in dialog without leaving the page, so unsaved input stays
 * (S01-F06).
 */
export const sessionEvents = new EventTarget();

export const SESSION_EXPIRED = 'session-expired';

export function onSessionExpired(listener: () => void): () => void {
  sessionEvents.addEventListener(SESSION_EXPIRED, listener);

  return () => {
    sessionEvents.removeEventListener(SESSION_EXPIRED, listener);
  };
}
