import { QueryClient } from '@tanstack/react-query';
import { isNotFound } from '@tanstack/react-router';
import { can, safeReturnTo } from '@/lib/permissions';
import { meBody } from '@/test/api';
import { keys } from '../api/identity';
import { requirePermission } from './requirePermission';

describe('permission helpers', () => {
  it('checks display permissions', () => {
    expect(can(['identity.session.manage_own'], 'identity.session.manage_own')).toBe(true);
    expect(can(['identity.session.manage_own'], 'tenant.role.manage')).toBe(false);
    expect(can(undefined, 'tenant.role.manage')).toBe(false);
  });

  it('accepts only same-origin paths as return targets', () => {
    expect(safeReturnTo('/me/security?tab=1')).toBe('/me/security?tab=1');
    expect(safeReturnTo('//evil.test')).toBeUndefined();
    expect(safeReturnTo('/\\evil.test')).toBeUndefined();
    expect(safeReturnTo('https://evil.test')).toBeUndefined();
    expect(safeReturnTo(42)).toBeUndefined();
  });

  it('lets members with the permission pass and shows not found to others', async () => {
    const queryClient = new QueryClient();
    queryClient.setQueryData(keys.me, meBody);

    await expect(
      requirePermission(queryClient, 'identity.session.manage_own')(),
    ).resolves.toBeUndefined();
    const error: unknown = await requirePermission(queryClient, 'tenant.role.manage')().catch(
      (e: unknown) => e,
    );
    expect(isNotFound(error)).toBe(true);
  });
});
