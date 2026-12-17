import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Alert } from '@/ui/Alert';
import { Field } from '@/ui/Field';
import { useLogin, type LoginStatus } from '../api/identity';
import { useProblemText } from './problemText';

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
 * (S01-F03). The error never tells whether an account exists.
 */
export function LoginForm({ tenant, fallbackTenant, onSignedIn }: LoginFormProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const login = useLogin();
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
    <form noValidate onSubmit={(event) => void submit(event)}>
      {login.error === null ? null : <Alert tone="error">{problemText(login.error)}</Alert>}
      <Field
        label={t('login.identifier')}
        autoComplete="username"
        autoCapitalize="none"
        spellCheck={false}
        required
        error={errors.identifier === undefined ? undefined : t('login.required')}
        {...form.register('identifier')}
      />
      <Field
        label={t('login.password')}
        type="password"
        autoComplete="current-password"
        required
        error={errors.password === undefined ? undefined : t('login.required')}
        {...form.register('password')}
      />
      <button type="submit" disabled={isSubmitting} aria-busy={isSubmitting}>
        {isSubmitting ? t('login.submitting') : t('login.submit')}
      </button>
    </form>
  );
}
