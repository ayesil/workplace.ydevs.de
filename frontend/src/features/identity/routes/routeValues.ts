import { useParams, useSearch } from '@tanstack/react-router';
import { safeReturnTo } from '@/lib/permissions';

/**
 * The identity routes hang below an `AnyRoute` parent, so non-strict router
 * hooks return untyped values. These helpers narrow them.
 */
export function returnToOf(search: unknown): string | undefined {
  return typeof search === 'object' && search !== null
    ? safeReturnTo(Reflect.get(search, 'returnTo'))
    : undefined;
}

export function useReturnTo(): string | undefined {
  const search: unknown = useSearch({ strict: false });

  return returnToOf(search);
}

export function useRouteParam(name: 'tenantSlug'): string | undefined {
  const params: unknown = useParams({ strict: false });
  const value: unknown =
    typeof params === 'object' && params !== null ? Reflect.get(params, name) : undefined;

  return typeof value === 'string' ? value : undefined;
}
