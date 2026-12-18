import { useTranslation } from 'react-i18next';
import { initials } from '@/ui/initials';
import { useBranding } from '../api/branding';

/** Logo (or initials) and name of the active tenant in the shell. */
export function TenantBrand({ name }: { name: string }) {
  const { t } = useTranslation('tenant');
  const branding = useBranding();
  const logo = branding.data?.logoUrl ?? null;

  return (
    <div className="shell__brand">
      {logo === null ? (
        <span className="ui-avatar" aria-hidden>
          {initials(name)}
        </span>
      ) : (
        <img className="shell__logo" src={logo} alt={t('branding.logo.alt', { name })} />
      )}
      <span className="shell__brand-name">{name}</span>
    </div>
  );
}
