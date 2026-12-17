import type { QueryClient } from '@tanstack/react-query';
import { createRootRoute, createRouter, Outlet, type RouterHistory } from '@tanstack/react-router';
import { homeRoute } from '@/features/home';
import { identityRoutes } from '@/features/identity';
import { NotFoundPage } from './NotFoundPage';
import { queryClient as defaultQueryClient } from './queryClient';

export function createAppRouter(
  history?: RouterHistory,
  queryClient: QueryClient = defaultQueryClient,
) {
  const rootRoute = createRootRoute({ component: Outlet, notFoundComponent: NotFoundPage });
  const identity = identityRoutes(rootRoute, queryClient);
  const routeTree = rootRoute.addChildren([
    identity.public,
    identity.app.addChildren([homeRoute(identity.app), ...identity.appChildren]),
  ]);

  return createRouter({
    routeTree,
    defaultPreload: 'intent',
    ...(history === undefined ? {} : { history }),
  });
}

export type AppRouter = ReturnType<typeof createAppRouter>;

declare module '@tanstack/react-router' {
  interface Register {
    router: AppRouter;
  }
}
