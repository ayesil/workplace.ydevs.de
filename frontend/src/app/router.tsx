import { createRootRoute, createRouter, Outlet, type RouterHistory } from '@tanstack/react-router';
import { homeRoute } from '@/features/home';
import { NotFoundPage } from './NotFoundPage';

export function createAppRouter(history?: RouterHistory) {
  const rootRoute = createRootRoute({ component: Outlet, notFoundComponent: NotFoundPage });
  const routeTree = rootRoute.addChildren([homeRoute(rootRoute)]);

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
