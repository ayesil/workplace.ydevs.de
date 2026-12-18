import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { z } from '@/lib/validation';
import { InlineAlert } from '@/ui/Feedback';
import { PasswordField } from '@/ui/Field';
import { Heading } from '@/ui/Typography';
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
    <section aria-labelledby="password-title" className="ui-stack" data-gap="4">
      <Heading level={2} size="lg" id="password-title">
        {t('security.password.title')}
      </Heading>
      {change.isSuccess ? (
        <InlineAlert tone="success">{t('security.password.done')}</InlineAlert>
      ) : null}
      {change.error !== null && serverError === undefined && !needsReauth(change.error) ? (
        <InlineAlert tone="danger">{problemText(change.error)}</InlineAlert>
      ) : null}
      <form className="ui-stack" data-gap="4" noValidate onSubmit={(event) => void submit(event)}>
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
        <div>
          <Button type="submit" variant="primary" loading={change.isPending}>
            {t('security.password.submit')}
          </Button>
        </div>
      </form>
      {dialog}
    </section>
  );
}
