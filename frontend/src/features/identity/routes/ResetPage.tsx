import { zodResolver } from '@hookform/resolvers/zod';
import { Link, useRouterState } from '@tanstack/react-router';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { z } from '@/lib/validation';
import { Alert } from '@/ui/Feedback';
import { PasswordField } from '@/ui/Field';
import { useResetPassword } from '../api/identity';
import { useProblemText, useViolationText } from '../components/problemText';

const schema = z
  .object({ password: z.string().min(12).max(128), confirm: z.string() })
  .refine((values) => values.password === values.confirm, { path: ['confirm'] });

type Values = z.infer<typeof schema>;

/** Link from the e-mail: `/password/reset#{token}` (S01-F03, S01-S05). */
export function ResetPage() {
  const { t } = useTranslation('identity');
  const token = useRouterState({ select: (state) => state.location.hash });
  const problemText = useProblemText();
  const violationText = useViolationText();
  const reset = useResetPassword();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onBlur',
    defaultValues: { password: '', confirm: '' },
  });
  const { errors } = form.formState;
  const tokenError = violationText(reset.error, 'token');
  const passwordError = violationText(reset.error, 'password');

  const submit = form.handleSubmit((values) => {
    reset.mutate({ token, password: values.password });
  });

  if (reset.isSuccess) {
    return (
      <div className="ui-stack" data-gap="5">
        <h1 className="ui-heading" data-size="2xl">
          {t('reset.title')}
        </h1>
        <Alert tone="success">{t('reset.done')}</Alert>
        <p>
          <Link to="/login" search={{ returnTo: undefined }}>
            {t('forgot.back')}
          </Link>
        </p>
      </div>
    );
  }

  return (
    <div className="ui-stack" data-gap="5">
      <h1 className="ui-heading" data-size="2xl">
        {t('reset.title')}
      </h1>
      {tokenError === undefined ? null : (
        <Alert tone="error">
          {tokenError} <Link to="/password/forgot">{t('reset.requestNew')}</Link>
        </Alert>
      )}
      {reset.error !== null && tokenError === undefined && passwordError === undefined ? (
        <Alert tone="error">{problemText(reset.error)}</Alert>
      ) : null}
      <form noValidate onSubmit={(event) => void submit(event)}>
        <PasswordField
          label={t('reset.password')}
          hint={t('reset.hint')}
          autoComplete="new-password"
          required
          error={errors.password === undefined ? passwordError : t('validation.password.too_short')}
          {...form.register('password')}
        />
        <PasswordField
          label={t('reset.confirm')}
          autoComplete="new-password"
          required
          error={errors.confirm === undefined ? undefined : t('reset.mismatch')}
          {...form.register('confirm')}
        />
        <Button type="submit" variant="primary" disabled={reset.isPending}>
          {t('reset.submit')}
        </Button>
      </form>
    </div>
  );
}
