import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { InlineAlert } from '@/ui/Feedback';
import { OtpField } from '@/ui/Field';
import { Text } from '@/ui/Typography';
import { useConfirmTotp, useStartTotp } from '../api/identity';
import { useProblemText } from './problemText';

interface MfaEnrolmentProps {
  /** The parent shows the codes: the MFA status reloads after confirmation and would unmount this form. */
  onConfirmed: (recoveryCodes: readonly string[]) => void;
}

/** QR code and manual key, confirmed with a first code (S01-F03). */
export function MfaEnrolment({ onConfirmed }: MfaEnrolmentProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const start = useStartTotp();
  const confirm = useConfirmTotp();
  const [code, setCode] = useState('');

  if (start.data === undefined) {
    return (
      <div className="ui-stack" data-gap="3" data-align="start">
        {start.error === null ? null : (
          <InlineAlert tone="danger">{problemText(start.error)}</InlineAlert>
        )}
        <Button
          loading={start.isPending}
          onClick={() => {
            start.mutate();
          }}
        >
          {t('security.mfa.enable')}
        </Button>
      </div>
    );
  }

  const submit = (event: FormEvent) => {
    event.preventDefault();
    confirm.mutate(code.trim(), {
      onSuccess: onConfirmed,
      onError: () => {
        setCode('');
      },
    });
  };

  return (
    <form className="ui-stack" data-gap="4" noValidate onSubmit={submit}>
      <Text>{t('security.mfa.scan')}</Text>
      <img
        className="mfa-qr"
        src={start.data.qrCode}
        alt={t('security.mfa.qrAlt')}
        width={200}
        height={200}
      />
      <Text tone="muted" size="sm">
        {t('security.mfa.manualKey')}: <code translate="no">{start.data.manualKey}</code>
      </Text>
      {confirm.error === null ? null : (
        <InlineAlert tone="danger">{problemText(confirm.error)}</InlineAlert>
      )}
      <OtpField label={t('security.mfa.code')} value={code} onChange={setCode} />
      <div>
        <Button
          type="submit"
          variant="primary"
          loading={confirm.isPending}
          disabled={code.length !== 6}
        >
          {t('security.mfa.confirm')}
        </Button>
      </div>
    </form>
  );
}
