export interface ProblemViolation {
  field: string;
  translationKey: string;
  message: string;
}

export interface ProblemDocument {
  type: string;
  title: string;
  status: number;
  detail?: string;
  instance?: string;
  requestId?: string;
  translationKey: string;
  violations?: ProblemViolation[];
}

/** RFC 9457 Problem Details returned by every API error. */
export class ApiProblem extends Error {
  readonly status: number;
  readonly translationKey: string;
  readonly requestId: string | undefined;
  readonly violations: readonly ProblemViolation[];

  constructor(problem: ProblemDocument) {
    super(problem.title);
    this.name = 'ApiProblem';
    this.status = problem.status;
    this.translationKey = problem.translationKey;
    this.requestId = problem.requestId;
    this.violations = problem.violations ?? [];
  }

  static isDocument(value: unknown): value is ProblemDocument {
    return (
      typeof value === 'object' &&
      value !== null &&
      'status' in value &&
      typeof value.status === 'number' &&
      'title' in value &&
      typeof value.title === 'string' &&
      'translationKey' in value &&
      typeof value.translationKey === 'string'
    );
  }

  static fromResponse(status: number, body: unknown): ApiProblem {
    if (ApiProblem.isDocument(body)) {
      return new ApiProblem(body);
    }

    return new ApiProblem({
      type: 'about:blank',
      title: 'Unexpected response',
      status,
      translationKey: status >= 500 ? 'problem.internal-error' : 'problem.error',
    });
  }
}
