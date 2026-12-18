import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { Alert } from '@/ui/Feedback';
import { Field } from '@/ui/Field';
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
      <div>
        {start.error === null ? null : <Alert tone="error">{problemText(start.error)}</Alert>}
        <Button
          disabled={start.isPending}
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
    <form noValidate onSubmit={submit}>
      <p>{t('security.mfa.scan')}</p>
      <img src={start.data.qrCode} alt={t('security.mfa.qrAlt')} width={240} height={240} />
      <p>
        {t('security.mfa.manualKey')}: <code>{start.data.manualKey}</code>
      </p>
      {confirm.error === null ? null : <Alert tone="error">{problemText(confirm.error)}</Alert>}
      <Field
        label={t('security.mfa.code')}
        value={code}
        onChange={(event) => {
          setCode(event.target.value);
        }}
        autoComplete="one-time-code"
        inputMode="numeric"
        pattern="[0-9]*"
        maxLength={6}
        required
      />
      <Button
        type="submit"
        variant="primary"
        disabled={confirm.isPending || code.trim().length !== 6}
      >
        {t('security.mfa.confirm')}
      </Button>
    </form>
  );
}
