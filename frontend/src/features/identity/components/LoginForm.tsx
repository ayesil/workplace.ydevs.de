import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { z } from '@/lib/validation';
import { Button } from '@/ui/Button';
import { InlineAlert } from '@/ui/Feedback';
import { PasswordField, TextField } from '@/ui/Field';
import { useLogin, type LoginStatus } from '../api/identity';
import { useProblemText } from './problemText';
import { useRetryCountdown } from './useRetryCountdown';

const schema = z.object({
  identifier: z.string().trim().min(1),
  password: z.string().min(1),
});

type Values = z.infer<typeof schema>;

interface LoginFormProps {
  /** Slug of the tenant login URL; personnel numbers work only with it. */
  tenant?: string | undefined;
  /** Tenant remembered on this device; sent only with a personnel number. */
  fallbackTenant?: string | undefined;
  onSignedIn: (status: LoginStatus) => void;
}

/**
 * One field for e-mail address or personnel number, plus the password
 * (S01-F03, S02-F18). The error never tells whether an account exists; a 429
 * shows a live countdown and blocks the button until it ends.
 */
export function LoginForm({ tenant, fallbackTenant, onSignedIn }: LoginFormProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const login = useLogin();
  const remaining = useRetryCountdown(login.error);
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onBlur',
    defaultValues: { identifier: '', password: '' },
  });
  const { errors, isSubmitting } = form.formState;

  const submit = form.handleSubmit(async (values) => {
    const slug = tenant ?? (values.identifier.includes('@') ? undefined : fallbackTenant);
    const status = await login
      .mutateAsync(slug === undefined ? values : { ...values, tenant: slug })
      .catch(() => null);
    if (status !== null) {
      onSignedIn(status);
    } else {
      form.resetField('password');
      form.setFocus('password');
    }
  });

  return (
    <form className="ui-stack" data-gap="4" noValidate onSubmit={(event) => void submit(event)}>
      {login.error === null ? null : (
        <InlineAlert tone="danger">{problemText(login.error, remaining)}</InlineAlert>
      )}
      <TextField
        label={t('login.identifier')}
        autoComplete="username"
        autoCapitalize="none"
        spellCheck={false}
        required
        error={errors.identifier === undefined ? undefined : t('login.required')}
        {...form.register('identifier')}
      />
      <PasswordField
        label={t('login.password')}
        autoComplete="current-password"
        required
        error={errors.password === undefined ? undefined : t('login.required')}
        {...form.register('password')}
      />
      <Button
        type="submit"
        variant="primary"
        fullWidth
        loading={isSubmitting}
        disabled={remaining > 0}
      >
        {isSubmitting ? t('login.submitting') : t('login.submit')}
      </Button>
    </form>
  );
}
