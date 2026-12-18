import type { LucideIcon } from 'lucide-react';
import { House, Palette } from 'lucide-react';
import { can } from '@/lib/permissions';
import type { ModuleColour } from '@/styles/tokens/presets';

/**
 * Navigation registry (S02-P03). Groups come in a fixed order; items keep
 * registry order inside a group. An item is hidden when the member lacks its
 * permission or the tenant has its module switched off. Hiding is for
 * display only; the API checks again.
 */
export const NAV_GROUPS = ['start', 'work', 'knowledge', 'organisation', 'admin'] as const;
export type NavGroup = (typeof NAV_GROUPS)[number];

export interface NavItem {
  key: string;
  to: string;
  /** Key in the `shell` namespace, below `nav.`. */
  label: 'home' | 'branding';
  icon: LucideIcon;
  group: NavGroup;
  module: ModuleColour;
  permission?: Parameters<typeof can>[1];
  /** Module key in `/api/v1/me` → `modules`; kernel items have none. */
  entitlement?: string;
}

export const NAV_ITEMS: NavItem[] = [
  { key: 'home', to: '/', label: 'home', icon: House, group: 'start', module: 'home' },
  {
    key: 'branding',
    to: '/admin/branding',
    label: 'branding',
    icon: Palette,
    group: 'admin',
    module: 'admin',
    permission: 'tenant.branding.manage',
  },
];

export interface MemberAccess {
  permissions: readonly string[];
  modules: readonly string[];
}

export function visibleGroups(
  access: MemberAccess | undefined,
  items: NavItem[] = NAV_ITEMS,
): [NavGroup, NavItem[]][] {
  const visible = items.filter(
    (item) =>
      (item.permission === undefined || can(access?.permissions, item.permission)) &&
      (item.entitlement === undefined || (access?.modules.includes(item.entitlement) ?? false)),
  );

  return NAV_GROUPS.map((group): [NavGroup, NavItem[]] => [
    group,
    visible.filter((item) => item.group === group),
  ]).filter(([, groupItems]) => groupItems.length > 0);
}
