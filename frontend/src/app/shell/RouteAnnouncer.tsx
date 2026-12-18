import { useRouter } from '@tanstack/react-router';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

/**
 * After a client-side navigation, moves focus to the page heading and
 * announces the new page (S02-F17). The first load keeps the browser default.
 */
export function RouteAnnouncer() {
  const { t } = useTranslation('shell');
  const router = useRouter();
  const [message, setMessage] = useState('');

  useEffect(
    () =>
      router.subscribe('onResolved', (event) => {
        if (
          event.fromLocation === undefined ||
          event.fromLocation.pathname === event.toLocation.pathname
        ) {
          return;
        }
        window.requestAnimationFrame(() => {
          const heading =
            document.getElementById('page-title') ?? document.getElementById('main-content');
          heading?.focus();
          setMessage(t('routeLoaded', { title: document.title.replace(/ · Workplace$/, '') }));
        });
      }),
    [router, t],
  );

  return (
    <p className="ui-visually-hidden" aria-live="polite" aria-atomic="true">
      {message}
    </p>
  );
}
