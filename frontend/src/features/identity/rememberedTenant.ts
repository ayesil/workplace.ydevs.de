const KEY = 'workplace.tenant';

/**
 * The slug of the last tenant login URL, so personnel numbers also work on
 * `/login` (S01-B13). A slug is public, not a secret or token (S01-S05).
 */
export function rememberedTenant(): string | undefined {
  try {
    return window.localStorage.getItem(KEY) ?? undefined;
  } catch {
    return undefined;
  }
}

export function rememberTenant(slug: string): void {
  try {
    window.localStorage.setItem(KEY, slug);
  } catch {
    // Storage can be blocked; the tenant login URL still works.
  }
}
