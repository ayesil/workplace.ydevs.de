import { Link, Outlet, useRouterState } from '@tanstack/react-router';
import { House, Menu } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import {
  SessionExpiredDialog,
  TenantSwitcher,
  useLogoutAndLeave,
  useSession,
  useSessionState,
} from '@/features/identity';
import { TenantBrand, useApplyBranding } from '@/features/tenant';
import { Drawer } from '@/ui/Dialog';
import { Banner } from '@/ui/Feedback';
import { Icon } from '@/ui/Icon';
import { SkipLink } from '@/ui/Layout';
import { ToastProvider } from '@/ui/Toast';
import { ContextPanel } from './ContextPanel';
import { RouteAnnouncer } from './RouteAnnouncer';
import { NavLinks, Sidebar } from './Sidebar';
import { UserMenu } from './TopBar';
import './shell.css';

/**
 * Frame of every signed-in page (S02-F12 … F17): skip link, sidebar, top bar,
 * main, context panel and the mobile bottom bar. Slots for search, create,
 * notifications and the assistant are reserved here and filled in Steps 04
 * and 07.
 */
export function Shell() {
  const { t } = useTranslation('shell');
  const me = useSession();
  const state = useSessionState();
  const logout = useLogoutAndLeave();
  const path = useRouterState({ select: (routerState) => routerState.location.pathname });
  const [menuOpen, setMenuOpen] = useState(false);
  useApplyBranding();

  const access =
    me.data === undefined
      ? undefined
      : { permissions: me.data.permissions, modules: me.data.modules };
  const name = me.data?.user.displayName ?? '';
  const brand = <TenantBrand name={me.data?.tenant.name ?? ''} />;

  return (
    <ToastProvider>
      <SkipLink />
      <div className="shell">
        <Sidebar access={access} brand={brand} />
        <header className="shell__top">
          <span className="shell__tenant-name">{me.data?.tenant.name}</span>
          <span className="shell__top-spacer" />
          <TenantSwitcher />
          <UserMenu name={name} onLogout={logout} />
        </header>
        <main id="main-content" className="shell__main" tabIndex={-1}>
          {state.data === 'break_glass' ? (
            <Banner tone="warning">{t('top.breakGlass')}</Banner>
          ) : null}
          <Outlet />
        </main>
        <ContextPanel />
      </div>
      <nav className="shell__bottom" aria-label={t('nav.menu')}>
        <Link
          to="/"
          className="shell__bottom-item"
          aria-current={path === '/' ? 'page' : undefined}
        >
          <Icon icon={House} size="l" />
          {t('nav.home')}
        </Link>
        <button
          type="button"
          className="shell__bottom-item"
          aria-expanded={menuOpen}
          onClick={() => {
            setMenuOpen(true);
          }}
        >
          <Icon icon={Menu} size="l" />
          {t('nav.menu')}
        </button>
      </nav>
      <Drawer
        open={menuOpen}
        side="start"
        title={t('nav.menu')}
        onClose={() => {
          setMenuOpen(false);
        }}
      >
        {brand}
        <NavLinks
          access={access}
          onNavigate={() => {
            setMenuOpen(false);
          }}
        />
      </Drawer>
      <RouteAnnouncer />
      <SessionExpiredDialog />
    </ToastProvider>
  );
}
