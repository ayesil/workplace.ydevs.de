import { zodResolver } from '@hookform/resolvers/zod';
import { Link } from '@tanstack/react-router';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { z } from '@/lib/validation';
import { Alert } from '@/ui/Feedback';
import { Field } from '@/ui/Field';
import { useForgotPassword } from '../api/identity';
import { useProblemText } from '../components/problemText';

const schema = z.object({ email: z.email() });

type Values = z.infer<typeof schema>;

/** The answer is the same whether an account exists or not (S01-B17). */
export function ForgotPage() {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const forgot = useForgotPassword();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onBlur',
    defaultValues: { email: '' },
  });
  const { errors } = form.formState;

  const submit = form.handleSubmit((values) => {
    forgot.mutate(values.email);
  });

  return (
    <div className="ui-stack" data-gap="5">
      <h1 className="ui-heading" data-size="2xl">
        {t('forgot.title')}
      </h1>
      {forgot.isSuccess ? (
        <Alert tone="success">{t('forgot.sent')}</Alert>
      ) : (
        <form noValidate onSubmit={(event) => void submit(event)}>
          <p>{t('forgot.intro')}</p>
          {forgot.error === null ? null : <Alert tone="error">{problemText(forgot.error)}</Alert>}
          <Field
            label={t('forgot.email')}
            type="email"
            autoComplete="email"
            required
            error={errors.email === undefined ? undefined : t('forgot.invalidEmail')}
            {...form.register('email')}
          />
          <Button type="submit" variant="primary" disabled={forgot.isPending}>
            {t('forgot.submit')}
          </Button>
        </form>
      )}
      <p>
        <Link to="/login" search={{ returnTo: undefined }}>
          {t('forgot.back')}
        </Link>
      </p>
    </div>
  );
}
