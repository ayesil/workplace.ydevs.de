import { ApiProblem } from '@/lib/api/problem';
import { queryClient } from './queryClient';

const retry = queryClient.getDefaultOptions().queries?.retry;

describe('queryClient retry policy', () => {
  it('never retries client errors and retries other errors twice', () => {
    if (typeof retry !== 'function') {
      throw new Error('retry must be a function');
    }
    const clientError = ApiProblem.fromResponse(403, null);
    const serverError = ApiProblem.fromResponse(503, null);

    expect(retry(0, clientError)).toBe(false);
    expect(retry(0, serverError)).toBe(true);
    expect(retry(1, new TypeError('network'))).toBe(true);
    expect(retry(2, serverError)).toBe(false);
  });
});
