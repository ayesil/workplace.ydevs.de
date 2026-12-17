import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import { Alert } from '@/ui/Alert';
import { Field } from '@/ui/Field';
import { useVerifyMfa } from '../api/identity';
import { useProblemText } from './problemText';

interface MfaChallengeFormProps {
  onVerified: () => void;
  /** The fifth wrong code ends the pending sign-in; the user starts again. */
  onRestart: () => void;
}

/** TOTP code, or a recovery code instead (S01-F03). */
export function MfaChallengeForm({ onVerified, onRestart }: MfaChallengeFormProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const verify = useVerifyMfa();
  const [recovery, setRecovery] = useState(false);
  const [code, setCode] = useState('');

  const submit = (event: FormEvent) => {
    event.preventDefault();
    verify.mutate(code.trim(), {
      onSuccess: onVerified,
      onError: (error) => {
        setCode('');
        if (error instanceof ApiProblem && error.slug === 'mfa-attempts-exceeded') {
          onRestart();
        }
      },
    });
  };

  return (
    <form noValidate onSubmit={submit}>
      <p>{recovery ? t('mfa.recoveryIntro') : t('mfa.intro')}</p>
      {verify.error === null ? null : <Alert tone="error">{problemText(verify.error)}</Alert>}
      <Field
        key={recovery ? 'recovery' : 'app'}
        label={recovery ? t('mfa.recoveryCode') : t('mfa.code')}
        value={code}
        onChange={(event) => {
          setCode(event.target.value);
        }}
        autoComplete="one-time-code"
        inputMode={recovery ? 'text' : 'numeric'}
        pattern={recovery ? undefined : '[0-9]*'}
        maxLength={recovery ? 12 : 6}
        required
      />
      <button type="submit" disabled={verify.isPending || code.trim() === ''}>
        {t('mfa.submit')}
      </button>
      <button
        type="button"
        className="link-button"
        onClick={() => {
          setRecovery(!recovery);
          setCode('');
          verify.reset();
        }}
      >
        {recovery ? t('mfa.useApp') : t('mfa.useRecovery')}
      </button>
    </form>
  );
}
