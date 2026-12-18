import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { formatDateTime } from '@/lib/format';
import { Button } from '@/ui/Button';
import { Badge, List } from '@/ui/Data';
import { ConfirmDialog } from '@/ui/Dialog';
import { ErrorState, InlineAlert, Skeleton, SkeletonGroup } from '@/ui/Feedback';
import { Stack } from '@/ui/Layout';
import { Heading, Text } from '@/ui/Typography';
import {
  useOwnSessions,
  useRevokeOtherSessions,
  useRevokeSession,
  type OwnSession,
} from '../api/identity';
import { useProblemText } from './problemText';

/** Own sessions, current one marked; sign out one or all others (S01-F04). */
export function SessionsSection() {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const sessions = useOwnSessions();
  const revoke = useRevokeSession();
  const revokeOthers = useRevokeOtherSessions();
  const [confirming, setConfirming] = useState<OwnSession | 'others' | null>(null);

  const content = () => {
    if (sessions.isPending) {
      return (
        <SkeletonGroup>
          <Skeleton />
          <Skeleton />
        </SkeletonGroup>
      );
    }

    if (sessions.isError) {
      return (
        <ErrorState
          headingLevel={3}
          text={t('security.loadError')}
          onRetry={() => void sessions.refetch()}
        />
      );
    }

    const others = sessions.data.filter((session) => !session.current);

    return (
      <>
        <List>
          {sessions.data.map((session) => (
            <li key={session.id}>
              <Stack gap="1">
                <Stack direction="row" gap="2" align="center">
                  <Text as="strong">{session.device}</Text>
                  {session.current ? (
                    <Badge tone="accent">{t('security.sessions.current')}</Badge>
                  ) : null}
                </Stack>
                <Text tone="muted" size="sm">
                  {t('security.sessions.lastSeen', {
                    time: formatDateTime(new Date(session.lastSeenAt)),
                  })}
                </Text>
                {session.network === null ? null : (
                  <Text tone="muted" size="sm">
                    {t('security.sessions.network', { network: session.network })}
                  </Text>
                )}
              </Stack>
              {session.current ? null : (
                <div className="ui-list__end">
                  <Button
                    size="s"
                    onClick={() => {
                      setConfirming(session);
                    }}
                  >
                    {t('security.sessions.revoke')}
                  </Button>
                </div>
              )}
            </li>
          ))}
        </List>
        {others.length === 0 ? (
          <Text tone="muted">{t('security.sessions.empty')}</Text>
        ) : (
          <div>
            <Button
              onClick={() => {
                setConfirming('others');
              }}
            >
              {t('security.sessions.revokeOthers')}
            </Button>
          </div>
        )}
      </>
    );
  };

  const confirmTitle =
    confirming === 'others'
      ? t('security.sessions.revokeOthersConfirm')
      : t('security.sessions.revokeConfirm', { device: confirming?.device ?? '' });

  return (
    <section aria-labelledby="sessions-title" className="ui-stack" data-gap="4">
      <Heading level={2} size="lg" id="sessions-title">
        {t('security.sessions.title')}
      </Heading>
      {revoke.isSuccess ? (
        <InlineAlert tone="success">{t('security.sessions.revoked')}</InlineAlert>
      ) : null}
      {revokeOthers.isSuccess ? (
        <InlineAlert tone="success">
          {t('security.sessions.revokedOthers', { count: revokeOthers.data })}
        </InlineAlert>
      ) : null}
      {revoke.error === null && revokeOthers.error === null ? null : (
        <InlineAlert tone="danger">{problemText(revoke.error ?? revokeOthers.error)}</InlineAlert>
      )}
      {content()}
      <ConfirmDialog
        open={confirming !== null}
        tone="danger"
        title={confirmTitle}
        description={t('security.sessions.revokeHint')}
        confirmLabel={
          confirming === 'others'
            ? t('security.sessions.revokeOthers')
            : t('security.sessions.revoke')
        }
        cancelLabel={t('security.cancel')}
        onConfirm={() => {
          if (confirming === 'others') {
            revokeOthers.mutate();
          } else if (confirming !== null) {
            revoke.mutate(confirming.id);
          }
          setConfirming(null);
        }}
        onCancel={() => {
          setConfirming(null);
        }}
      />
    </section>
  );
}
