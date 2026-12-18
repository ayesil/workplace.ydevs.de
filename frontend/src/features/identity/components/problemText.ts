import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';

const KNOWN_PROBLEMS = new Set([
  'invalid-credentials',
  'too-many-requests',
  'mfa-invalid-code',
  'mfa-attempts-exceeded',
  'mfa-already-enabled',
  'reauthentication-required',
  'forbidden',
  'not-found',
  'validation-failed',
]);

/** Turns an API problem into a sentence for the user; unknown problems get a generic text. */
export function useProblemText() {
  const { t } = useTranslation('identity');

  /** `seconds` overrides the Retry-After value, for a live countdown. */
  return (error: unknown, seconds?: number): string => {
    if (!(error instanceof ApiProblem)) {
      return t('problem.error');
    }

    const slug = KNOWN_PROBLEMS.has(error.slug)
      ? error.slug
      : error.status === 403
        ? 'forbidden'
        : 'error';

    return t(`problem.${slug}`, { seconds: seconds ?? error.retryAfter ?? 60 });
  };
}

/** The text of a server-side field violation, for example a password policy failure. */
export function useViolationText() {
  const { t, i18n } = useTranslation('identity');

  return (error: unknown, field: string): string | undefined => {
    const key = error instanceof ApiProblem ? error.violation(field)?.translationKey : undefined;
    if (key === undefined) {
      return undefined;
    }

    const name = key.replace(/^validation\./, '');

    return i18n.exists(`validation.${name}`, { ns: 'identity' })
      ? t(`validation.${name}`)
      : t('problem.validation-failed');
  };
}
