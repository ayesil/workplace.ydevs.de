import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { reloadTo } from '@/lib/navigation';
import { Alert } from '@/ui/Feedback';
import { MfaEnrolment } from '../components/MfaEnrolment';
import { RecoveryCodes } from '../components/RecoveryCodes';

/** Administrators without MFA must enrol before they can work (S01-B23). */
export function MfaSetupPage() {
  const { t } = useTranslation('identity');
  const [codes, setCodes] = useState<readonly string[] | null>(null);

  return (
    <div className="ui-stack" data-gap="5">
      <h1 className="ui-heading" data-size="2xl">
        {t('security.mfa.title')}
      </h1>
      {codes === null ? (
        <>
          <Alert tone="info">{t('security.mfa.required')}</Alert>
          <MfaEnrolment onConfirmed={setCodes} />
        </>
      ) : (
        <RecoveryCodes
          codes={codes}
          onDone={() => {
            reloadTo('/');
          }}
        />
      )}
    </div>
  );
}
