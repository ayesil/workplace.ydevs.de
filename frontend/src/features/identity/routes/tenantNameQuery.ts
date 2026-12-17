import { queryOptions } from '@tanstack/react-query';
import { fetchTenantName } from '../api/identity';

export const tenantNameQuery = (slug: string) =>
  queryOptions({
    queryKey: ['identity', 'tenant', slug],
    queryFn: async () => fetchTenantName(slug),
    staleTime: Infinity,
  });
