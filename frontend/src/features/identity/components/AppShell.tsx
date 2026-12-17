import { useQuery } from '@tanstack/react-query';
import { Link, Outlet } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { reloadTo } from '@/lib/navigation';
import { LanguageSwitch } from '@/ui/LanguageSwitch';
import { sessionStateQuery, useLogout, useSession } from '../api/identity';
import { SessionExpiredDialog } from './SessionExpiredDialog';
import { TenantSwitcher } from './TenantSwitcher';

/** Frame of every signed-in page (Step 01, unstyled; the design-system shell follows in Step 02). */
export function AppShell() {
  const { t } = useTranslation('identity');
  const state = useQuery(sessionStateQuery);
  const me = useSession();
  const logout = useLogout();

  return (
    <>
      <header className="app-header">
        <nav aria-label={t('shell.nav')}>
          <Link to="/">{t('shell.home')}</Link>
          <Link to="/me/security">{t('shell.security')}</Link>
        </nav>
        {state.data === 'break_glass' ? <p className="badge">{t('shell.breakGlass')}</p> : null}
        {me.data === undefined ? null : (
          <p>
            {me.data.user.displayName} · {me.data.tenant.name}
          </p>
        )}
        <TenantSwitcher />
        <LanguageSwitch />
        <button
          type="button"
          disabled={logout.isPending}
          onClick={() => {
            logout.mutate(undefined, {
              onSettled: () => {
                reloadTo('/login');
              },
            });
          }}
        >
          {t('shell.logout')}
        </button>
      </header>
      <Outlet />
      <SessionExpiredDialog />
    </>
  );
}
