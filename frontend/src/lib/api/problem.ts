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

const TYPE_BASE = 'https://workplace.ydevs.de/problems/';

/** RFC 9457 Problem Details returned by every API error. */
export class ApiProblem extends Error {
  readonly status: number;
  /** Stable machine name, for example `csrf-token-invalid` or `invalid-credentials`. */
  readonly slug: string;
  readonly translationKey: string;
  readonly requestId: string | undefined;
  readonly violations: readonly ProblemViolation[];
  /** Seconds from the `Retry-After` header of a 429 answer. */
  readonly retryAfter: number | undefined;
  /** RFC 9457 extension members, for example `suggestion`. */
  private readonly extensions: Record<string, unknown>;

  constructor(problem: ProblemDocument, retryAfter?: number) {
    super(problem.title);
    this.name = 'ApiProblem';
    this.status = problem.status;
    this.slug = problem.type.startsWith(TYPE_BASE) ? problem.type.slice(TYPE_BASE.length) : 'error';
    this.translationKey = problem.translationKey;
    this.requestId = problem.requestId;
    this.violations = problem.violations ?? [];
    this.retryAfter = retryAfter;
    this.extensions = { ...problem };
  }

  /** A string extension member of the problem, if present. */
  extension(name: string): string | undefined {
    const value = this.extensions[name];

    return typeof value === 'string' ? value : undefined;
  }

  static isDocument(value: unknown): value is ProblemDocument {
    return (
      typeof value === 'object' &&
      value !== null &&
      'status' in value &&
      typeof value.status === 'number' &&
      'title' in value &&
      typeof value.title === 'string' &&
      'type' in value &&
      typeof value.type === 'string' &&
      'translationKey' in value &&
      typeof value.translationKey === 'string'
    );
  }

  static fromResponse(status: number, body: unknown, retryAfterHeader?: string | null): ApiProblem {
    const seconds = Number.parseInt(retryAfterHeader ?? '', 10);
    const retryAfter = Number.isFinite(seconds) ? seconds : undefined;
    if (ApiProblem.isDocument(body)) {
      return new ApiProblem(body, retryAfter);
    }

    return new ApiProblem(
      {
        type: 'about:blank',
        title: 'Unexpected response',
        status,
        translationKey: status >= 500 ? 'problem.internal-error' : 'problem.error',
      },
      retryAfter,
    );
  }

  /** The violation of one field, for form errors. */
  violation(field: string): ProblemViolation | undefined {
    return this.violations.find((violation) => violation.field === field);
  }
}
