import { useTranslation } from 'react-i18next';
import { MfaSection } from '../components/MfaSection';
import { PasswordSection } from '../components/PasswordSection';
import { SessionsSection } from '../components/SessionsSection';

/** `/me/security` (S01-F04). */
export function SecurityPage() {
  const { t } = useTranslation('identity');

  return (
    <main className="page">
      <h1>{t('security.title')}</h1>
      <SessionsSection />
      <PasswordSection />
      <MfaSection />
    </main>
  );
}
