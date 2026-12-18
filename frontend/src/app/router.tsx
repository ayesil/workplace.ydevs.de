import type { QueryClient } from '@tanstack/react-query';
import { createRootRoute, createRouter, Outlet, type RouterHistory } from '@tanstack/react-router';
import { homeRoute } from '@/features/home';
import { identityRoutes } from '@/features/identity';
import { tenantRoutes } from '@/features/tenant';
import { queryClient as defaultQueryClient } from './queryClient';
import { AppRouteError, NotFoundPage } from './shell/ErrorPages';
import { shellRoutes } from './shell/shellRoutes';
import { lazyPage } from '@/lib/router/lazyPage';

// The shell is its own chunk: the login page does not load menus, toasts and tooltips.
const Shell = lazyPage(async () => import('./shell/Shell'), 'Shell');

export function createAppRouter(
  history?: RouterHistory,
  queryClient: QueryClient = defaultQueryClient,
) {
  const rootRoute = createRootRoute({ component: Outlet, notFoundComponent: NotFoundPage });
  const identity = identityRoutes(rootRoute, queryClient, Shell);
  const routeTree = rootRoute.addChildren([
    identity.public,
    identity.app.addChildren([
      homeRoute(identity.app),
      ...identity.appChildren,
      ...shellRoutes(identity.app),
      ...tenantRoutes(identity.app, queryClient),
    ]),
  ]);

  return createRouter({
    routeTree,
    defaultPreload: 'intent',
    // One error boundary per route (S02-F20): 403, 404, offline or 500 with request ID.
    defaultErrorComponent: AppRouteError,
    defaultNotFoundComponent: NotFoundPage,
    ...(history === undefined ? {} : { history }),
  });
}

export type AppRouter = ReturnType<typeof createAppRouter>;

declare module '@tanstack/react-router' {
  interface Register {
    router: AppRouter;
  }
}
