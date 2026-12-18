import { useTranslation } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import { useProblemText } from '@/lib/problems/useProblemText';

export { useProblemText } from '@/lib/problems/useProblemText';

/** The text of a server-side field violation, for example a password policy failure. */
export function useViolationText() {
  const { t, i18n } = useTranslation('identity');
  const problemText = useProblemText();

  return (error: unknown, field: string): string | undefined => {
    const key = error instanceof ApiProblem ? error.violation(field)?.translationKey : undefined;
    if (key === undefined) {
      return undefined;
    }

    const name = key.replace(/^validation\./, '');

    return i18n.exists(`validation.${name}`, { ns: 'identity' })
      ? t(`validation.${name}`)
      : problemText(error);
  };
}
