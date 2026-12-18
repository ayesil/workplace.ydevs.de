import type { QueryClient } from '@tanstack/react-query';
import {
  createRoute,
  notFound,
  redirect,
  type AnyRoute,
  type RouteComponent,
} from '@tanstack/react-router';
import { safeReturnTo } from '@/lib/permissions';
import { ApiProblem } from '@/lib/api/problem';
import { sessionStateQuery, type SessionState } from '../api/identity';
import { PublicLayout } from '../components/PublicLayout';
import { returnToOf } from './routeValues';
import { tenantNameQuery } from './tenantNameQuery';
import { lazyPage } from '@/lib/router/lazyPage';

const returnToSearch = (search: Record<string, unknown>): { returnTo: string | undefined } => ({
  returnTo: safeReturnTo(search['returnTo']),
});

const signedIn = (state: SessionState) => state === 'active' || state === 'break_glass';

/**
 * Public sign-in routes and the guarded layout for signed-in pages
 * (S01-F02, S01-F03). The route guard is for navigation only; the API checks
 * every request again.
 */
const LoginPage = lazyPage(async () => import('./LoginPage'), 'LoginPage');
const MfaPage = lazyPage(async () => import('./MfaPage'), 'MfaPage');
const MfaSetupPage = lazyPage(async () => import('./MfaSetupPage'), 'MfaSetupPage');
const ForgotPage = lazyPage(async () => import('./ForgotPage'), 'ForgotPage');
const ResetPage = lazyPage(async () => import('./ResetPage'), 'ResetPage');
const SecurityPage = lazyPage(async () => import('./SecurityPage'), 'SecurityPage');
const InvitePage = lazyPage(async () => import('./InvitePage'), 'InvitePage');

/** `shell` frames every signed-in page; it comes from the app layer. */
export function identityRoutes(parent: AnyRoute, queryClient: QueryClient, shell: RouteComponent) {
  const sessionState = async () => queryClient.fetchQuery(sessionStateQuery);

  const publicPages = createRoute({
    getParentRoute: () => parent,
    id: 'public',
    component: PublicLayout,
  });

  const login = createRoute({
    getParentRoute: () => publicPages,
    path: 'login',
    validateSearch: returnToSearch,
    beforeLoad: async ({ location }) => {
      if (signedIn(await sessionState())) {
        throw redirect({ href: returnToOf(location.search) ?? '/' });
      }
    },
    component: LoginPage,
  });

  const tenantLogin = createRoute({
    getParentRoute: () => publicPages,
    path: '$tenantSlug/login',
    validateSearch: returnToSearch,
    loader: async ({ params }) => {
      try {
        await queryClient.ensureQueryData(tenantNameQuery(params.tenantSlug));
      } catch (error) {
        if (error instanceof ApiProblem && error.status === 404) {
          throw notFound();
        }
        throw error;
      }
    },
    component: LoginPage,
  });

  const mfa = createRoute({
    getParentRoute: () => publicPages,
    path: 'login/mfa',
    validateSearch: returnToSearch,
    beforeLoad: async () => {
      if ((await sessionState()) !== 'mfa_pending') {
        throw redirect({ to: '/login', search: { returnTo: undefined } });
      }
    },
    component: MfaPage,
  });

  const mfaSetup = createRoute({
    getParentRoute: () => publicPages,
    path: 'mfa/setup',
    beforeLoad: async () => {
      if ((await sessionState()) === 'anonymous') {
        throw redirect({ to: '/login', search: { returnTo: undefined } });
      }
    },
    component: MfaSetupPage,
  });

  const forgot = createRoute({
    getParentRoute: () => publicPages,
    path: 'password/forgot',
    component: ForgotPage,
  });

  const reset = createRoute({
    getParentRoute: () => publicPages,
    path: 'password/reset',
    component: ResetPage,
  });

  const invite = createRoute({
    getParentRoute: () => publicPages,
    path: 'invite',
    component: InvitePage,
  });

  const app = createRoute({
    getParentRoute: () => parent,
    id: 'app',
    beforeLoad: async ({ location }) => {
      const state = await sessionState();
      if (state === 'anonymous') {
        throw redirect({ to: '/login', search: { returnTo: safeReturnTo(location.href) } });
      }
      if (state === 'mfa_pending') {
        throw redirect({ to: '/login/mfa', search: { returnTo: safeReturnTo(location.href) } });
      }
      if (state === 'mfa_enrolment_required') {
        throw redirect({ to: '/mfa/setup' });
      }
    },
    component: shell,
  });

  const security = createRoute({
    getParentRoute: () => app,
    path: 'me/security',
    component: SecurityPage,
  });

  return {
    public: publicPages.addChildren([login, tenantLogin, mfa, mfaSetup, forgot, reset, invite]),
    app,
    appChildren: [security],
  };
}
