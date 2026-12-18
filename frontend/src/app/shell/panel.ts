import { useRouter, useRouterState } from '@tanstack/react-router';
import { useCallback } from 'react';

/** Panels that can open in the right context panel (S02-F15); the assistant joins in Step 07. */
export const PANELS = ['shortcuts'] as const;
export type PanelKey = (typeof PANELS)[number];

function isPanel(value: unknown): value is PanelKey {
  return typeof value === 'string' && (PANELS as readonly string[]).includes(value);
}

function withPanel(pathname: string, searchStr: string, panel: PanelKey | undefined): string {
  const params = new URLSearchParams(searchStr);
  if (panel === undefined) {
    params.delete('panel');
  } else {
    params.set('panel', panel);
  }
  const query = params.toString();

  return `${pathname}${query === '' ? '' : `?${query}`}`;
}

/**
 * The open panel lives in the URL (`?panel=shortcuts`), so it is linkable and
 * survives a reload. `set` is stable: it reads the location when called.
 */
export function usePanel(): {
  panel: PanelKey | undefined;
  set: (panel: PanelKey | undefined) => void;
} {
  const router = useRouter();
  const searchStr = useRouterState({ select: (state) => state.location.searchStr });
  const value = new URLSearchParams(searchStr).get('panel');

  const set = useCallback(
    (panel: PanelKey | undefined) => {
      const { pathname, searchStr: current } = router.state.location;
      router.history.push(withPanel(pathname, current, panel));
    },
    [router],
  );

  return { panel: isPanel(value) ? value : undefined, set };
}
