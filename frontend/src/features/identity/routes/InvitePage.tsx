import { zodResolver } from '@hookform/resolvers/zod';
import { useQuery } from '@tanstack/react-query';
import { Link, useRouterState } from '@tanstack/react-router';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { z } from '@/lib/validation';
import { Button } from '@/ui/Button';
import { Checkbox } from '@/ui/Choice';
import { InlineAlert, Skeleton, SkeletonGroup } from '@/ui/Feedback';
import { PasswordField, TextField } from '@/ui/Field';
import { fetchInvitation, useAcceptInvitation } from '../api/identity';
import { useProblemText, useViolationText } from '../components/problemText';

const schema = z.object({
  displayName: z.string().trim().min(1).max(120),
  password: z.string().min(12).max(128),
});
type Values = z.infer<typeof schema>;

/**
 * `/invite#token` (S02-F19): the token stays in the fragment, so it reaches
 * neither server logs nor a Referer header. Unknown, used and expired
 * invitations get one generic message.
 */
export function InvitePage() {
  const { t } = useTranslation('identity');
  const token = useRouterState({ select: (state) => state.location.hash });
  const problemText = useProblemText();
  const violationText = useViolationText();
  const invitation = useQuery({
    queryKey: ['identity', 'invitation', token],
    queryFn: async () => fetchInvitation(token),
    enabled: /^[A-Za-z0-9_-]{16,128}$/.test(token),
    staleTime: Infinity,
  });
  const accept = useAcceptInvitation();
  const [terms, setTerms] = useState(false);
  const [termsError, setTermsError] = useState(false);
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onBlur',
    defaultValues: { displayName: '', password: '' },
  });
  const { errors } = form.formState;

  const submit = form.handleSubmit((values) => {
    if (!terms) {
      setTermsError(true);

      return;
    }
    accept.mutate({ token, ...values, acceptTerms: true });
  });

  if (invitation.isPending && invitation.fetchStatus !== 'idle') {
    return (
      <SkeletonGroup>
        <Skeleton shape="title" />
        <Skeleton />
        <Skeleton />
      </SkeletonGroup>
    );
  }

  if (invitation.data === undefined) {
    return (
      <div className="ui-stack" data-gap="5">
        <h1 className="ui-heading" data-size="2xl">
          {t('invite.title')}
        </h1>
        <InlineAlert tone="danger">{t('invite.invalid')}</InlineAlert>
      </div>
    );
  }

  const tenantLogin = `/${invitation.data.tenantSlug}/login`;

  if (accept.isSuccess) {
    return (
      <div className="ui-stack" data-gap="5">
        <h1 className="ui-heading" data-size="2xl">
          {t('invite.title')}
        </h1>
        <InlineAlert tone="success">{t('invite.done')}</InlineAlert>
        <a className="ui-button" data-variant="primary" href={tenantLogin}>
          {t('invite.toLogin')}
        </a>
      </div>
    );
  }

  return (
    <div className="ui-stack" data-gap="5">
      <h1 className="ui-heading" data-size="2xl">
        {t('invite.title')}
      </h1>
      <p className="ui-text" data-tone="muted">
        {t('invite.intro', {
          inviter: invitation.data.inviterName,
          tenant: invitation.data.tenantName,
        })}
      </p>
      {accept.error === null || violationText(accept.error, 'password') !== undefined ? null : (
        <InlineAlert tone="danger">{problemText(accept.error)}</InlineAlert>
      )}
      <form className="ui-stack" data-gap="4" noValidate onSubmit={(event) => void submit(event)}>
        <TextField
          label={t('invite.displayName')}
          autoComplete="name"
          required
          error={errors.displayName === undefined ? undefined : t('login.required')}
          {...form.register('displayName')}
        />
        <PasswordField
          label={t('invite.password')}
          hint={t('reset.hint')}
          autoComplete="new-password"
          required
          error={
            errors.password === undefined
              ? violationText(accept.error, 'password')
              : t('validation.password.too_short')
          }
          {...form.register('password')}
        />
        <Checkbox
          label={t('invite.terms')}
          checked={terms}
          required
          onChange={(checked) => {
            setTerms(checked);
            setTermsError(false);
          }}
        />
        <details>
          <summary className="ui-link">{t('invite.termsDetails')}</summary>
          <p className="ui-text" data-tone="muted">
            {t('invite.termsPlaceholder')}
          </p>
        </details>
        {termsError ? <InlineAlert tone="warning">{t('invite.termsRequired')}</InlineAlert> : null}
        <Button type="submit" variant="primary" fullWidth loading={accept.isPending}>
          {t('invite.submit')}
        </Button>
      </form>
      <p className="ui-text" data-size="sm">
        <Link to="/login" search={{ returnTo: undefined }}>
          {t('forgot.back')}
        </Link>
      </p>
    </div>
  );
}
