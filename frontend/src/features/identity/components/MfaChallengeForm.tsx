import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import { Button } from '@/ui/Button';
import { InlineAlert } from '@/ui/Feedback';
import { OtpField, TextField } from '@/ui/Field';
import { useVerifyMfa } from '../api/identity';
import { useProblemText } from './problemText';
import { useRetryCountdown } from './useRetryCountdown';

interface MfaChallengeFormProps {
  onVerified: () => void;
  /** The fifth wrong code ends the pending sign-in; the user starts again. */
  onRestart: () => void;
}

/** TOTP code in six boxes, or a recovery code instead (S01-F03, S02-F18). */
export function MfaChallengeForm({ onVerified, onRestart }: MfaChallengeFormProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const verify = useVerifyMfa();
  const remaining = useRetryCountdown(verify.error);
  const [recovery, setRecovery] = useState(false);
  const [code, setCode] = useState('');

  const send = (value: string) => {
    verify.mutate(value.trim(), {
      onSuccess: onVerified,
      onError: (error) => {
        setCode('');
        if (error instanceof ApiProblem && error.slug === 'mfa-attempts-exceeded') {
          onRestart();
        }
      },
    });
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();
    send(code);
  };

  return (
    <form className="ui-stack" data-gap="4" noValidate onSubmit={submit}>
      <p className="ui-text" data-tone="muted">
        {recovery ? t('mfa.recoveryIntro') : t('mfa.intro')}
      </p>
      {verify.error === null ? null : (
        <InlineAlert tone="danger">{problemText(verify.error, remaining)}</InlineAlert>
      )}
      {recovery ? (
        <TextField
          label={t('mfa.recoveryCode')}
          value={code}
          onChange={(event) => {
            setCode(event.target.value);
          }}
          autoComplete="one-time-code"
          autoCapitalize="none"
          spellCheck={false}
          maxLength={12}
          required
        />
      ) : (
        <OtpField
          label={t('mfa.code')}
          value={code}
          onChange={setCode}
          disabled={verify.isPending || remaining > 0}
        />
      )}
      <Button
        type="submit"
        variant="primary"
        fullWidth
        loading={verify.isPending}
        disabled={code.trim() === '' || remaining > 0}
      >
        {t('mfa.submit')}
      </Button>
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
