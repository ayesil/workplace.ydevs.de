import { createRoute, type AnyRoute } from '@tanstack/react-router';
import { lazyPage } from '@/lib/router/lazyPage';

/** Pages of the shell itself, below the signed-in layout. */
export function shellRoutes(parent: AnyRoute) {
  return [
    createRoute({
      getParentRoute: () => parent,
      path: 'me/appearance',
      component: lazyPage(async () => import('./AppearancePage'), 'AppearancePage'),
    }),
  ];
}
