import { useEffect, type ReactNode } from 'react';
import { applyAppearance, isPreset, toThemeChoice } from '../src/lib/theme/theme';

/** Applies the toolbar's preset and theme to the story (S02-F11). */
export function AppearanceRoot({
  preset,
  theme,
  children,
}: {
  preset: unknown;
  theme: unknown;
  children: ReactNode;
}) {
  useEffect(() => {
    applyAppearance({
      preset: isPreset(preset) ? preset : null,
      theme: toThemeChoice(theme),
      density: 'comfortable',
    });
  }, [preset, theme]);

  return <>{children}</>;
}
