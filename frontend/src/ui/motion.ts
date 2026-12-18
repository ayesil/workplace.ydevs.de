/**
 * Motion helper (S02-F24): components animate only through these classes and
 * the duration/easing tokens. `prefers-reduced-motion` reduces every
 * animation to an opacity fade (globals.css). No looping animation.
 */
export const motion = {
  /** Enter: fade and rise by one space step. */
  fadeIn: 'ui-motion-fade-in',
  /** Dialogs, drawers and toasts use --duration-base / --ease-out in ui.css. */
  durationBase: 'var(--duration-base)',
} as const;

export function prefersReducedMotion(): boolean {
  return (
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  );
}
