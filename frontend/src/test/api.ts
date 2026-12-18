import { vi } from 'vitest';

type Reply = Response | ((request: Request) => Response | Promise<Response>);

const PROBLEM_BASE = 'https://workplace.ydevs.de/problems/';

export const json = (body: unknown, status = 200): Response =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

export const noContent = (): Response => new Response(null, { status: 204 });

export const problem = (
  status: number,
  slug: string,
  extra: Record<string, unknown> = {},
): Response =>
  new Response(
    JSON.stringify({
      type: `${PROBLEM_BASE}${slug}`,
      title: slug,
      status,
      translationKey: `problem.${slug}`,
      ...extra,
    }),
    { status, headers: { 'Content-Type': 'application/problem+json' } },
  );

/**
 * Replaces the global fetch with a table of `"METHOD /path"` replies. A reply
 * is used for every matching call; a list is used one entry per call. The
 * CSRF token endpoint answers by default.
 */
export function mockApi(routes: Record<string, Reply | Reply[]>) {
  const calls: Request[] = [];
  const table: Record<string, Reply | Reply[]> = {
    'GET /api/v1/auth/csrf': () => json({ token: 'csrf-1' }),
    ...routes,
  };

  vi.stubGlobal(
    'fetch',
    vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const request =
        input instanceof Request
          ? input
          : new Request(new URL(String(input), window.location.origin), init);
      calls.push(request);
      const key = `${request.method} ${new URL(request.url).pathname}`;
      const entry = table[key];
      const reply = Array.isArray(entry) ? entry.shift() : entry;
      if (reply === undefined) {
        return problem(404, 'not-found');
      }

      return typeof reply === 'function' ? reply(request) : reply.clone();
    }),
  );

  return {
    calls,
    /** Requests sent to one route, for example `"POST /api/v1/auth/login"`. */
    sent: (route: string) =>
      calls.filter((request) => `${request.method} ${new URL(request.url).pathname}` === route),
  };
}

export const meBody = {
  user: {
    id: '00000000-0000-7000-8000-000000000001',
    displayName: 'Anna Schmidt',
    email: 'anna@example.test',
    locale: 'de',
  },
  membership: { id: '00000000-0000-7000-8000-000000000002' },
  tenant: { id: '00000000-0000-7000-8000-000000000003', slug: 'muster', name: 'Muster GmbH' },
  permissions: ['identity.session.manage_own'],
  modules: [],
};

/** Replies for a signed-in member with one membership. */
export const signedIn = {
  'GET /api/v1/auth/session': () => json({ state: 'active' }),
  'GET /api/v1/tenant/branding': () =>
    json({ preset: 'calm-teal', accentColour: null, logoUrl: null }),
  'GET /api/v1/me': () => json(meBody),
  'GET /api/v1/me/memberships': () =>
    json({
      items: [
        {
          membershipId: meBody.membership.id,
          tenantId: meBody.tenant.id,
          slug: 'muster',
          name: 'Muster GmbH',
          current: true,
        },
      ],
    }),
};
