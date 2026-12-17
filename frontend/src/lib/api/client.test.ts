import { onSessionExpired } from '@/lib/session/sessionEvents';
import { json, mockApi, problem } from '@/test/api';
import { api } from './client';
import { ApiProblem } from './problem';

describe('api client', () => {
  it('sends the CSRF token on unsafe requests only and fetches it once', async () => {
    const mock = mockApi({
      'GET /api/v1/auth/session': json({ state: 'anonymous' }),
      'POST /api/v1/auth/logout': new Response(null, { status: 204 }),
    });

    await api.GET('/api/v1/auth/session');
    await api.POST('/api/v1/auth/logout');
    await api.POST('/api/v1/auth/logout');

    expect(mock.sent('GET /api/v1/auth/session')[0]?.headers.get('X-CSRF-Token')).toBeNull();
    expect(mock.sent('POST /api/v1/auth/logout').map((r) => r.headers.get('X-CSRF-Token'))).toEqual(
      ['csrf-1', 'csrf-1'],
    );
    expect(mock.sent('GET /api/v1/auth/csrf')).toHaveLength(1);
  });

  it('fetches a new CSRF token and retries once after a CSRF error', async () => {
    const mock = mockApi({
      'GET /api/v1/auth/csrf': [json({ token: 'old' }), json({ token: 'new' })],
      'POST /api/v1/auth/logout': [
        problem(403, 'csrf-token-invalid'),
        new Response(null, { status: 204 }),
      ],
    });

    const result = await api.POST('/api/v1/auth/logout');

    expect(result.response.status).toBe(204);
    expect(mock.sent('POST /api/v1/auth/logout').map((r) => r.headers.get('X-CSRF-Token'))).toEqual(
      ['old', 'new'],
    );
  });

  it('throws the problem when the retry fails as well', async () => {
    mockApi({ 'POST /api/v1/auth/logout': () => problem(403, 'csrf-token-invalid') });

    await expect(api.POST('/api/v1/auth/logout')).rejects.toMatchObject({
      slug: 'csrf-token-invalid',
    });
  });

  it('throws typed problems with Retry-After and reports a 401 outside the sign-in flow', async () => {
    const expired = vi.fn<() => void>();
    const stop = onSessionExpired(expired);
    mockApi({
      'POST /api/v1/auth/login': () => {
        const response = problem(429, 'too-many-requests');
        response.headers.set('Retry-After', '42');
        return response;
      },
      'GET /api/v1/me': problem(401, 'unauthorized'),
      'GET /api/v1/me/sessions': problem(401, 'unauthorized'),
    });

    const error: unknown = await api
      .POST('/api/v1/auth/login', { body: { identifier: 'a@b.test', password: 'x' } })
      .catch((e: unknown) => e);
    expect(error).toBeInstanceOf(ApiProblem);
    expect(error).toMatchObject({ status: 429, slug: 'too-many-requests', retryAfter: 42 });

    await api.GET('/api/v1/me').catch(() => null);
    expect(expired).not.toHaveBeenCalled();

    await api.GET('/api/v1/me/sessions').catch(() => null);
    expect(expired).toHaveBeenCalledTimes(1);
    stop();
  });

  it('turns a CSRF endpoint failure into a problem and tries again on the next request', async () => {
    const mock = mockApi({
      'GET /api/v1/auth/csrf': [new Response('oops', { status: 500 }), json({ token: 'later' })],
      'POST /api/v1/auth/logout': new Response(null, { status: 204 }),
    });

    await expect(api.POST('/api/v1/auth/logout')).rejects.toBeInstanceOf(Error);
    await api.POST('/api/v1/auth/logout');

    expect(mock.sent('POST /api/v1/auth/logout')[0]?.headers.get('X-CSRF-Token')).toBe('later');
  });
});
