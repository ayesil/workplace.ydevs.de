import createClient, { type Middleware } from 'openapi-fetch';
import { ApiProblem } from './problem';
import type { paths } from './schema';

const CSRF_HEADER = 'X-CSRF-Token';

/** Reads the CSRF token that the server renders into the page (Step 01). */
export function readCsrfToken(doc: Document = document): string | null {
  return doc.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? null;
}

const unsafeMethods = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);

export const csrfMiddleware: Middleware = {
  onRequest({ request }) {
    const token = readCsrfToken();
    if (token !== null && unsafeMethods.has(request.method)) {
      request.headers.set(CSRF_HEADER, token);
    }
    request.headers.set('Accept', 'application/json, application/problem+json');

    return request;
  },
};

export const problemMiddleware: Middleware = {
  async onResponse({ response }) {
    if (response.ok) {
      return response;
    }
    const body: unknown = await response
      .clone()
      .json()
      .catch(() => null);

    throw ApiProblem.fromResponse(response.status, body);
  },
};

export const api = createClient<paths>({ baseUrl: '/', credentials: 'same-origin' });
api.use(csrfMiddleware, problemMiddleware);
