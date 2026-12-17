/**
 * A full page load. Used after sign-out and tenant switch, so that no data of
 * the previous session stays in memory. Kept in its own module so tests can
 * replace it (jsdom does not navigate).
 */
export function reloadTo(path: string): void {
  window.location.assign(path);
}
