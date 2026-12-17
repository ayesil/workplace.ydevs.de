import { Outlet } from '@tanstack/react-router';
import { LanguageSwitch } from '@/ui/LanguageSwitch';

/** Frame of the sign-in pages: the language can be chosen before sign-in. */
export function PublicLayout() {
  return (
    <>
      <Outlet />
      <footer className="auth-footer">
        <LanguageSwitch />
      </footer>
    </>
  );
}
