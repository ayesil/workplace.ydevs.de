import { useRouter } from '@tanstack/react-router';
import type { LoginStatus } from '../api/identity';

/** Where a sign-in step leads: MFA challenge, forced enrolment or the original page. */
export function useAfterSignIn() {
  const router = useRouter();

  return (status: LoginStatus, returnTo: string | undefined) => {
    if (status === 'mfa_required') {
      void router.navigate({ to: '/login/mfa', search: { returnTo } });
    } else if (status === 'mfa_enrolment_required') {
      void router.navigate({ to: '/mfa/setup' });
    } else {
      router.history.push(returnTo ?? '/');
    }
  };
}
