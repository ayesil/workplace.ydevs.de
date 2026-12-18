import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import slugs from '@/lib/api/problems.json';

const KNOWN = new Set<string>(slugs);

/**
 * Turns an API problem into a sentence for the user (S02-B05). Every slug the
 * server can send has a German and English text; i18n-check compares the
 * texts with problems.json. Unknown slugs get a generic text, so a new server
 * error never shows a raw message.
 */
export function useProblemText() {
  const { t } = useTranslation('problems');

  /** `seconds` overrides the Retry-After value, for a live countdown. */
  return (error: unknown, seconds?: number): string => {
    if (!(error instanceof ApiProblem)) {
      return t('error');
    }
    const slug = KNOWN.has(error.slug) ? error.slug : error.status === 403 ? 'forbidden' : 'error';

    // i18n-check accepts only literal keys; a template literal marks a dynamic key on purpose.
    // oxlint-disable-next-line typescript/no-unnecessary-template-expression
    return t(`${slug}`, { seconds: seconds ?? error.retryAfter ?? 60 });
  };
}
