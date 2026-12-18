import { useQuery } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { LoginForm } from '../components/LoginForm';
import { rememberedTenant, rememberTenant } from '../rememberedTenant';
import { useReturnTo, useRouteParam } from './routeValues';
import { tenantNameQuery } from './tenantNameQuery';
import { useAfterSignIn } from './useAfterSignIn';

/** `/login` and `/{tenantSlug}/login` (S01-F03). */
export function LoginPage() {
  const { t } = useTranslation('identity');
  const tenantSlug = useRouteParam('tenantSlug');
  const returnTo = useReturnTo();
  const tenantName = useQuery({
    ...tenantNameQuery(tenantSlug ?? ''),
    enabled: tenantSlug !== undefined,
  });
  const afterSignIn = useAfterSignIn();
  const logo = tenantName.data?.logoUrl ?? null;

  return (
    <div className="ui-stack" data-gap="5">
      {logo === null ? null : (
        <img
          className="shell__logo"
          src={logo}
          alt={t('login.logoAlt', { tenant: tenantName.data?.name ?? '' })}
        />
      )}
      <h1 className="ui-heading" data-size="2xl">
        {tenantSlug === undefined || tenantName.data === undefined
          ? t('login.title')
          : t('login.tenantTitle', { tenant: tenantName.data.name })}
      </h1>
      <LoginForm
        tenant={tenantSlug}
        fallbackTenant={rememberedTenant()}
        onSignedIn={(status) => {
          if (tenantSlug !== undefined) {
            rememberTenant(tenantSlug);
          }
          afterSignIn(status, returnTo);
        }}
      />
      <p>
        <Link to="/password/forgot">{t('login.forgot')}</Link>
      </p>
    </div>
  );
}
