import { useSyncExternalStore } from 'react';
import {
  readAppearance,
  subscribeAppearance,
  tenantPreset,
  type Appearance,
} from '@/lib/theme/theme';
import type { Preset } from '@/styles/tokens/presets';

let cache: { key: string; value: Appearance & { tenant: Preset } } | undefined;

function snapshot(): Appearance & { tenant: Preset } {
  const value = { ...readAppearance(), tenant: tenantPreset() };
  const key = JSON.stringify(value);
  if (cache?.key !== key) {
    cache = { key, value };
  }

  return cache.value;
}

/** The current appearance; re-renders when it changes. */
export function useAppearance(): Appearance & { tenant: Preset } {
  return useSyncExternalStore(subscribeAppearance, snapshot);
}
