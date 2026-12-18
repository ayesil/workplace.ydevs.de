import { useEffect } from 'react';
import { applyAccent } from '@/lib/theme/accent';
import {
  isPreset,
  readAppearance,
  resolvedTheme,
  setTenantPreset,
  subscribeAppearance,
} from '@/lib/theme/theme';
import { useBranding } from '../api/branding';

/**
 * Applies the tenant default preset and accent colour (S02-F03, S02-F25).
 * The preset is cached locally so the next page load starts with it.
 */
export function useApplyBranding(): void {
  const branding = useBranding();
  const preset = branding.data?.preset;
  const accent = branding.data?.accentColour ?? null;

  useEffect(() => {
    if (isPreset(preset)) {
      setTenantPreset(preset);
    }
  }, [preset]);

  useEffect(() => {
    const apply = () => {
      applyAccent(accent, resolvedTheme(readAppearance().theme));
    };
    apply();
    const stop = subscribeAppearance(apply);

    return () => {
      stop();
      applyAccent(null, 'light');
    };
  }, [accent]);
}
