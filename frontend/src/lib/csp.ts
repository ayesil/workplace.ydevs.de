import { setNonce } from 'get-nonce';

/**
 * The server puts a per-response style nonce into `<meta name="csp-nonce">`
 * (S02-S03). The UI primitives add `<style>` elements for the scroll lock and
 * need it, because the CSP allows no inline styles without it.
 */
export function applyCspNonce(): void {
  const nonce = document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')?.content;
  if (nonce !== undefined && nonce !== '') {
    setNonce(nonce);
  }
}
