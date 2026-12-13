import { csrfMiddleware, problemMiddleware, readCsrfToken } from './client';
import { ApiProblem } from './problem';

type OnRequest = NonNullable<typeof csrfMiddleware.onRequest>;
type OnResponse = NonNullable<typeof problemMiddleware.onResponse>;

const requestContext = (request: Request) => ({ request }) as unknown as Parameters<OnRequest>[0];
const responseContext = (response: Response) =>
  ({ response }) as unknown as Parameters<OnResponse>[0];

describe('api client middleware', () => {
  afterEach(() => {
    document.head.innerHTML = '';
  });

  it('adds the CSRF token to unsafe requests only', async () => {
    document.head.innerHTML = '<meta name="csrf-token" content="token-1">';
    expect(readCsrfToken()).toBe('token-1');

    const post = (await csrfMiddleware.onRequest?.(
      requestContext(new Request('https://x.test/api', { method: 'POST' })),
    )) as Request;
    const get = (await csrfMiddleware.onRequest?.(
      requestContext(new Request('https://x.test/api')),
    )) as Request;

    expect(post.headers.get('X-CSRF-Token')).toBe('token-1');
    expect(get.headers.get('X-CSRF-Token')).toBeNull();
  });

  it('throws ApiProblem for error responses and passes successful ones', async () => {
    const ok = new Response('{}', { status: 200 });
    await expect(problemMiddleware.onResponse?.(responseContext(ok))).resolves.toBe(ok);

    const problem = new Response(
      JSON.stringify({
        title: 'Forbidden',
        status: 403,
        translationKey: 'problem.forbidden',
        type: 'x',
      }),
      {
        status: 403,
        headers: { 'Content-Type': 'application/problem+json' },
      },
    );
    await expect(problemMiddleware.onResponse?.(responseContext(problem))).rejects.toBeInstanceOf(
      ApiProblem,
    );
  });
});
