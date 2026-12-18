import { Outlet } from '@tanstack/react-router';
import { LanguageSwitch } from '@/ui/LanguageSwitch';
import { SkipLink } from '@/ui/Layout';

/**
 * Frame of the sign-in pages (S02-F18): one centred card, the product name
 * and the language switch before sign-in.
 */
export function PublicLayout() {
  return (
    <div className="auth-layout">
      <SkipLink />
      <div className="auth-layout__column">
        <main id="main-content" className="auth-card" tabIndex={-1}>
          <p className="auth-card__brand" translate="no">
            Workplace
          </p>
          <Outlet />
        </main>
        <footer className="auth-footer">
          <LanguageSwitch />
        </footer>
      </div>
    </div>
  );
}
