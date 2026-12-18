import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { ErrorState, InlineAlert, Skeleton, SkeletonGroup } from '@/ui/Feedback';
import { Stack } from '@/ui/Layout';
import { Heading, Text } from '@/ui/Typography';
import { useDisableTotp, useMfaStatus, useRegenerateRecoveryCodes } from '../api/identity';
import { MfaEnrolment } from './MfaEnrolment';
import { useProblemText } from './problemText';
import { RecoveryCodes } from './RecoveryCodes';
import { needsReauth, useReauthGuard } from './useReauthGuard';

/** Enable, disable and renew recovery codes (S01-F04). */
export function MfaSection() {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const status = useMfaStatus();
  const disable = useDisableTotp();
  const regenerate = useRegenerateRecoveryCodes();
  const { run, dialog } = useReauthGuard();
  const [codes, setCodes] = useState<readonly string[] | null>(null);

  const body = () => {
    if (status.isPending) {
      return (
        <SkeletonGroup>
          <Skeleton />
          <Skeleton />
        </SkeletonGroup>
      );
    }

    if (status.isError) {
      return (
        <ErrorState
          headingLevel={3}
          text={t('security.loadError')}
          onRetry={() => void status.refetch()}
        />
      );
    }

    if (codes !== null) {
      return (
        <RecoveryCodes
          codes={codes}
          onDone={() => {
            setCodes(null);
          }}
        />
      );
    }

    if (!status.data.enabled) {
      return (
        <>
          <Text tone="muted">{t('security.mfa.off')}</Text>
          {disable.isSuccess ? (
            <InlineAlert tone="success">{t('security.mfa.disabled')}</InlineAlert>
          ) : null}
          <MfaEnrolment onConfirmed={setCodes} />
        </>
      );
    }

    return (
      <>
        <Text>{t('security.mfa.on')}</Text>
        <Text tone="muted" size="sm">
          {t('security.mfa.codesLeft', { count: status.data.recoveryCodesLeft })}
        </Text>
        <Stack direction="row" gap="2">
          <Button
            onClick={() => {
              run(async () => {
                setCodes(await regenerate.mutateAsync());
              });
            }}
          >
            {t('security.mfa.regenerate')}
          </Button>
          <Button
            onClick={() => {
              run(async () => {
                await disable.mutateAsync();
              });
            }}
          >
            {t('security.mfa.disable')}
          </Button>
        </Stack>
      </>
    );
  };

  const error = disable.error ?? regenerate.error;

  return (
    <section aria-labelledby="mfa-title" className="ui-stack" data-gap="4">
      <Heading level={2} size="lg" id="mfa-title">
        {t('security.mfa.title')}
      </Heading>
      {error === null || needsReauth(error) ? null : (
        <InlineAlert tone="danger">{problemText(error)}</InlineAlert>
      )}
      {body()}
      {dialog}
    </section>
  );
}
