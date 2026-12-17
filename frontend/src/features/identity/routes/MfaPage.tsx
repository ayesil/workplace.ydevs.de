import { useNavigate, useRouter } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { MfaChallengeForm } from '../components/MfaChallengeForm';
import { useReturnTo } from './routeValues';

/** Second step of the sign-in (S01-F03). */
export function MfaPage() {
  const { t } = useTranslation('identity');
  const returnTo = useReturnTo();
  const router = useRouter();
  const navigate = useNavigate();

  return (
    <main className="auth-page">
      <h1>{t('mfa.title')}</h1>
      <MfaChallengeForm
        onVerified={() => {
          router.history.push(returnTo ?? '/');
        }}
        onRestart={() => {
          void navigate({ to: '/login', search: { returnTo } });
        }}
      />
    </main>
  );
}
