import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { z } from 'zod';
import { Alert } from '@/ui/Feedback';
import { PasswordField } from '@/ui/Field';
import { useChangePassword } from '../api/identity';
import { useProblemText, useViolationText } from './problemText';
import { needsReauth, useReauthGuard } from './useReauthGuard';

const schema = z
  .object({ password: z.string().min(12).max(128), confirm: z.string() })
  .refine((values) => values.password === values.confirm, { path: ['confirm'] });

type Values = z.infer<typeof schema>;

/** Change the own password; needs the password again first (S01-F04). */
export function PasswordSection() {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const violationText = useViolationText();
  const change = useChangePassword();
  const { run, dialog } = useReauthGuard();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onBlur',
    defaultValues: { password: '', confirm: '' },
  });
  const { errors } = form.formState;
  const serverError = violationText(change.error, 'password');

  const submit = form.handleSubmit((values) => {
    run(async () => {
      await change.mutateAsync(values.password);
      form.reset();
    });
  });

  return (
    <section aria-labelledby="password-title">
      <h2 id="password-title">{t('security.password.title')}</h2>
      {change.isSuccess ? <Alert tone="success">{t('security.password.done')}</Alert> : null}
      {change.error !== null && serverError === undefined && !needsReauth(change.error) ? (
        <Alert tone="error">{problemText(change.error)}</Alert>
      ) : null}
      <form noValidate onSubmit={(event) => void submit(event)}>
        <PasswordField
          label={t('security.password.new')}
          hint={t('reset.hint')}
          autoComplete="new-password"
          error={errors.password === undefined ? serverError : t('validation.password.too_short')}
          {...form.register('password')}
        />
        <PasswordField
          label={t('security.password.confirm')}
          autoComplete="new-password"
          error={errors.confirm === undefined ? undefined : t('reset.mismatch')}
          {...form.register('confirm')}
        />
        <Button type="submit" variant="primary" disabled={change.isPending}>
          {t('security.password.submit')}
        </Button>
      </form>
      {dialog}
    </section>
  );
}
