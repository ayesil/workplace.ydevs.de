import createClient, { type Middleware } from 'openapi-fetch';
import { SESSION_EXPIRED, sessionEvents } from '@/lib/session/sessionEvents';
import { ApiProblem } from './problem';
import type { paths } from './schema';

const CSRF_HEADER = 'X-CSRF-Token';
const CSRF_URL = '/api/v1/auth/csrf';
const unsafeMethods = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);

/**
 * Requests that answer 401 as part of their normal flow (sign-in steps and
 * the session check). Any other 401 means the session expired while the user
 * was working.
 */
const isAuthFlow = (path: string): boolean =>
  path.startsWith('/api/v1/auth/') || path === '/api/v1/me';

let csrfToken: Promise<string> | null = null;

function tokenOf(body: unknown): string | null {
  return typeof body === 'object' &&
    body !== null &&
    'token' in body &&
    typeof body.token === 'string'
    ? body.token
    : null;
}

/**
 * The CSRF token lives in the server session. It is fetched once and kept in
 * memory only, never in storage (S01-S05). Sign-in, sign-out and tenant
 * switch rotate it, so they call resetCsrfToken().
 */
export function getCsrfToken(): Promise<string> {
  csrfToken ??= fetch(CSRF_URL, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  })
    .then(async (response) => {
      const body: unknown = await response.json();
      const token = tokenOf(body);
      if (!response.ok || token === null) {
        throw ApiProblem.fromResponse(response.status, body);
      }

      return token;
    })
    .catch((error: unknown) => {
      csrfToken = null;
      throw error;
    });

  return csrfToken;
}

export function resetCsrfToken(): void {
  csrfToken = null;
}

const retries = new WeakMap<Request, Request>();

export const csrfMiddleware: Middleware = {
  async onRequest({ request }) {
    request.headers.set('Accept', 'application/json, application/problem+json');
    if (unsafeMethods.has(request.method)) {
      request.headers.set(CSRF_HEADER, await getCsrfToken());
      retries.set(request, request.clone());
    }

    return request;
  },
};

export const problemMiddleware: Middleware = {
  async onResponse({ request, response }) {
    if (response.ok) {
      return response;
    }

    const body: unknown = await response
      .clone()
      .json()
      .catch(() => null);
    const problem = ApiProblem.fromResponse(
      response.status,
      body,
      response.headers.get('Retry-After'),
    );

    // A stale CSRF token (for example after the session rotated) is fetched
    // again and the request is sent once more (S01-F01).
    const retry = retries.get(request);
    if (problem.slug === 'csrf-token-invalid' && retry !== undefined) {
      retries.delete(request);
      resetCsrfToken();
      retry.headers.set(CSRF_HEADER, await getCsrfToken());
      const second = await fetch(retry);
      if (second.ok) {
        return second;
      }
    }

    const path = new URL(request.url, 'http://localhost').pathname;
    if (problem.status === 401 && !isAuthFlow(path)) {
      sessionEvents.dispatchEvent(new Event(SESSION_EXPIRED));
    }

    throw problem;
  },
};

export const api = createClient<paths>({
  // An absolute base URL: `Request` outside the browser (tests) rejects relative URLs.
  baseUrl: window.location.origin,
  credentials: 'same-origin',
  // Looked up per call, so tests can stub the global fetch.
  fetch: async (request) => globalThis.fetch(request),
});
api.use(csrfMiddleware, problemMiddleware);
