import { lazyRouteComponent } from '@tanstack/react-router';

/** Thrown instead of the import error when a page chunk cannot load offline. */
export class OfflineImportError extends TypeError {
  constructor(cause: unknown) {
    super('Page could not load: no network connection', { cause });
    this.name = 'OfflineImportError';
  }
}

/**
 * `lazyRouteComponent` reloads the window once when a chunk is missing, to
 * pick up a new deployment. Offline, that reload replaces the app with the
 * browser error page, so an offline failure becomes a network error and the
 * route error boundary shows the offline page instead.
 */
export function lazyPage<Module extends Record<string, unknown>, Key extends keyof Module>(
  importer: () => Promise<Module>,
  exportName: Key,
) {
  return lazyRouteComponent(async () => {
    try {
      return await importer();
    } catch (error) {
      if (!navigator.onLine) {
        throw new OfflineImportError(error);
      }
      throw error;
    }
  }, exportName);
}
