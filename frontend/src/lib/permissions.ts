/**
 * Display-only permission check (S01-F02). The server checks every action
 * again; hiding a button is not a security measure.
 */
export function can(
  granted: readonly string[] | undefined,
  permission: `${string}.${string}.${string}`,
): boolean {
  return granted?.includes(permission) ?? false;
}

/** Only same-origin paths are valid return targets (no open redirect). */
export function safeReturnTo(value: unknown): string | undefined {
  return typeof value === 'string' &&
    value.startsWith('/') &&
    !value.startsWith('//') &&
    !value.startsWith('/\\')
    ? value
    : undefined;
}
