import type { QueryClient } from '@tanstack/react-query';
import { notFound } from '@tanstack/react-router';
import { can } from '@/lib/permissions';
import { meQuery } from '../api/identity';

type Permission = Parameters<typeof can>[1];

/**
 * `beforeLoad` guard for a permission-limited route (S01-F02). Without the
 * permission the route shows the not-found page, so it does not reveal that
 * the page exists. The API checks the permission again on every request.
 */
export const requirePermission = (queryClient: QueryClient, permission: Permission) => async () => {
  const me = await queryClient.ensureQueryData(meQuery);
  if (!can(me.permissions, permission)) {
    throw notFound();
  }
};
