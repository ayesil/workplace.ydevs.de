import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Alert } from '@/ui/Alert';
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
      return <p aria-busy="true">{t('security.loading')}</p>;
    }

    if (status.isError) {
      return <Alert tone="error">{t('security.loadError')}</Alert>;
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
          <p>{t('security.mfa.off')}</p>
          {disable.isSuccess ? <Alert tone="success">{t('security.mfa.disabled')}</Alert> : null}
          <MfaEnrolment onConfirmed={setCodes} />
        </>
      );
    }

    return (
      <>
        <p>{t('security.mfa.on')}</p>
        <p>{t('security.mfa.codesLeft', { count: status.data.recoveryCodesLeft })}</p>
        <button
          type="button"
          onClick={() => {
            run(async () => {
              setCodes(await regenerate.mutateAsync());
            });
          }}
        >
          {t('security.mfa.regenerate')}
        </button>
        <button
          type="button"
          onClick={() => {
            run(async () => {
              await disable.mutateAsync();
            });
          }}
        >
          {t('security.mfa.disable')}
        </button>
      </>
    );
  };

  const error = disable.error ?? regenerate.error;

  return (
    <section aria-labelledby="mfa-title">
      <h2 id="mfa-title">{t('security.mfa.title')}</h2>
      {error === null || needsReauth(error) ? null : (
        <Alert tone="error">{problemText(error)}</Alert>
      )}
      {body()}
      {dialog}
    </section>
  );
}
