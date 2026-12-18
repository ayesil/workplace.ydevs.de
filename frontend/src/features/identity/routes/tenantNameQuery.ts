import { queryOptions } from '@tanstack/react-query';
import { fetchTenant } from '../api/identity';

export const tenantNameQuery = (slug: string) =>
  queryOptions({
    queryKey: ['identity', 'tenant', slug],
    queryFn: async () => fetchTenant(slug),
    staleTime: Infinity,
  });
