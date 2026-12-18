import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { Alert } from '@/ui/Feedback';
import { Dialog } from '@/ui/Dialog';
import {
  useOwnSessions,
  useRevokeOtherSessions,
  useRevokeSession,
  type OwnSession,
} from '../api/identity';
import { useProblemText } from './problemText';

/** Own sessions, current one marked; sign out one or all others (S01-F04). */
export function SessionsSection() {
  const { t, i18n } = useTranslation('identity');
  const problemText = useProblemText();
  const sessions = useOwnSessions();
  const revoke = useRevokeSession();
  const revokeOthers = useRevokeOtherSessions();
  const [confirming, setConfirming] = useState<OwnSession | 'others' | null>(null);
  const time = new Intl.DateTimeFormat(i18n.resolvedLanguage, {
    dateStyle: 'medium',
    timeStyle: 'short',
  });

  const content = () => {
    if (sessions.isPending) {
      return <p aria-busy="true">{t('security.loading')}</p>;
    }

    if (sessions.isError) {
      return (
        <Alert tone="error">
          {t('security.loadError')}{' '}
          <Button onClick={() => void sessions.refetch()}>{t('security.retry')}</Button>
        </Alert>
      );
    }

    const others = sessions.data.filter((session) => !session.current);

    return (
      <>
        <ul className="session-list">
          {sessions.data.map((session) => (
            <li key={session.id}>
              <p>
                <strong>{session.device}</strong>
                {session.current ? (
                  <span className="badge"> ({t('security.sessions.current')})</span>
                ) : null}
              </p>
              <p>
                {t('security.sessions.lastSeen', {
                  time: time.format(new Date(session.lastSeenAt)),
                })}
              </p>
              {session.network === null ? null : (
                <p>{t('security.sessions.network', { network: session.network })}</p>
              )}
              {session.current ? null : (
                <Button
                  onClick={() => {
                    setConfirming(session);
                  }}
                >
                  {t('security.sessions.revoke')}
                </Button>
              )}
            </li>
          ))}
        </ul>
        {others.length === 0 ? (
          <p>{t('security.sessions.empty')}</p>
        ) : (
          <Button
            onClick={() => {
              setConfirming('others');
            }}
          >
            {t('security.sessions.revokeOthers')}
          </Button>
        )}
      </>
    );
  };

  const confirmTitle =
    confirming === 'others'
      ? t('security.sessions.revokeOthersConfirm')
      : t('security.sessions.revokeConfirm', { device: confirming?.device ?? '' });

  return (
    <section aria-labelledby="sessions-title">
      <h2 id="sessions-title">{t('security.sessions.title')}</h2>
      {revoke.isSuccess ? <Alert tone="success">{t('security.sessions.revoked')}</Alert> : null}
      {revokeOthers.isSuccess ? (
        <Alert tone="success">
          {t('security.sessions.revokedOthers', { count: revokeOthers.data })}
        </Alert>
      ) : null}
      {revoke.error === null && revokeOthers.error === null ? null : (
        <Alert tone="error">{problemText(revoke.error ?? revokeOthers.error)}</Alert>
      )}
      {content()}
      <Dialog
        open={confirming !== null}
        title={confirmTitle}
        onClose={() => {
          setConfirming(null);
        }}
      >
        <Button
          onClick={() => {
            if (confirming === 'others') {
              revokeOthers.mutate();
            } else if (confirming !== null) {
              revoke.mutate(confirming.id);
            }
            setConfirming(null);
          }}
        >
          {confirming === 'others'
            ? t('security.sessions.revokeOthers')
            : t('security.sessions.revoke')}
        </Button>
        <Button
          onClick={() => {
            setConfirming(null);
          }}
        >
          {t('security.cancel')}
        </Button>
      </Dialog>
    </section>
  );
}
