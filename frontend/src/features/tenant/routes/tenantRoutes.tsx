import type { QueryClient } from '@tanstack/react-query';
import { createRoute, type AnyRoute } from '@tanstack/react-router';
import { requirePermission } from '@/features/identity';
import { brandingQuery } from '../api/branding';
import { lazyPage } from '@/lib/router/lazyPage';

/** Tenant administration pages below the signed-in layout. */
export function tenantRoutes(parent: AnyRoute, queryClient: QueryClient) {
  return [
    createRoute({
      getParentRoute: () => parent,
      path: 'admin/branding',
      beforeLoad: requirePermission(queryClient, 'tenant.branding.manage'),
      loader: async () => queryClient.ensureQueryData(brandingQuery),
      component: lazyPage(async () => import('./BrandingRoute'), 'BrandingRoute'),
    }),
  ];
}
