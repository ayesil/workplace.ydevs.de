import { ApiProblem } from './problem';

describe('ApiProblem', () => {
  it('maps an RFC 9457 document including violations', () => {
    const problem = ApiProblem.fromResponse(422, {
      type: 'https://workplace.ydevs.de/problems/validation-failed',
      title: 'Validation failed',
      status: 422,
      requestId: 'abc-123',
      translationKey: 'problem.validation-failed',
      violations: [{ field: 'email', translationKey: 'validation.email', message: 'Invalid' }],
    });

    expect(problem.status).toBe(422);
    expect(problem.translationKey).toBe('problem.validation-failed');
    expect(problem.requestId).toBe('abc-123');
    expect(problem.violations).toHaveLength(1);
  });

  it('falls back to a generic problem for non-problem bodies', () => {
    expect(ApiProblem.fromResponse(502, '<html>').translationKey).toBe('problem.internal-error');
    expect(ApiProblem.fromResponse(400, null).translationKey).toBe('problem.error');
  });
});
