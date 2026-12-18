import { useRouter, type ErrorComponentProps } from '@tanstack/react-router';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import { ErrorState, EmptyState } from '@/ui/Feedback';
import { Illustration } from '@/ui/Illustration';
import { Heading, Text } from '@/ui/Typography';
import { useOnline } from './useOnline';

function HomeLink() {
  const { t } = useTranslation('shell');

  return (
    <a className="ui-button" data-variant="primary" href="/">
      {t('errors.home')}
    </a>
  );
}

/** 404 for unknown pages and for IDs of other tenants: the same page (S02-F20, S02-P05). */
export function NotFoundPage() {
  const { t } = useTranslation('shell');
  useEffect(() => {
    document.title = `${t('errors.notFound.title')} · Workplace`;
  }, [t]);

  return (
    <main id="main-content" className="page-layout" data-width="form">
      <EmptyState
        headingLevel={1}
        illustration="not-found"
        title={t('errors.notFound.title')}
        text={t('errors.notFound.text')}
        action={<HomeLink />}
      />
    </main>
  );
}

export function ForbiddenPage() {
  const { t } = useTranslation('shell');

  return (
    <div className="page-layout" data-width="form">
      <div className="ui-state">
        <Illustration name="no-permission" />
        <Heading level={1} size="xl" id="page-title" tabIndex={-1}>
          {t('errors.forbidden.title')}
        </Heading>
        <Text tone="muted">{t('errors.forbidden.text')}</Text>
        <HomeLink />
      </div>
    </div>
  );
}

/** Shown while offline; reloads the failed route when the connection returns. */
export function OfflinePage({ onRetry }: { onRetry: () => void }) {
  const { t } = useTranslation('shell');
  useEffect(() => {
    window.addEventListener('online', onRetry);

    return () => {
      window.removeEventListener('online', onRetry);
    };
  }, [onRetry]);

  return (
    <div className="page-layout" data-width="form">
      <EmptyState
        headingLevel={1}
        illustration="offline"
        title={t('errors.offline.title')}
        text={t('errors.offline.text')}
      />
    </div>
  );
}

function isNetworkError(error: unknown): boolean {
  return error instanceof TypeError && /fetch|network/i.test(error.message);
}

/**
 * Route error boundary (S02-F20): 403 → no permission, 404 → not found,
 * offline → offline page with automatic retry, anything else → 500 with the
 * request ID for support and a retry button.
 */
export function RouteError({ error, reset }: { error: unknown; reset: () => void }) {
  const { t } = useTranslation('shell');
  const online = useOnline();
  const offline = !online || isNetworkError(error);

  if (error instanceof ApiProblem && error.status === 404) {
    return <NotFoundPage />;
  }
  if (error instanceof ApiProblem && error.status === 403) {
    return <ForbiddenPage />;
  }
  if (offline) {
    return <OfflinePage onRetry={reset} />;
  }

  return (
    <div className="page-layout" data-width="form">
      <ErrorState
        headingLevel={1}
        title={t('errors.server.title')}
        text={t('errors.server.text')}
        requestId={error instanceof ApiProblem ? error.requestId : undefined}
        onRetry={reset}
      />
    </div>
  );
}

/** A retry loads the route again; `reset` alone renders the same failed match. */
export function AppRouteError({ error, reset }: ErrorComponentProps) {
  const router = useRouter();

  return (
    <RouteError
      error={error}
      reset={() => {
        reset();
        void router.invalidate();
      }}
    />
  );
}
