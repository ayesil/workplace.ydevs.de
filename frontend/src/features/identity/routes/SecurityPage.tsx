import { useTranslation } from 'react-i18next';
import { Card } from '@/ui/Data';
import { PageLayout } from '@/ui/PageLayout';
import { MfaSection } from '../components/MfaSection';
import { PasswordSection } from '../components/PasswordSection';
import { SessionsSection } from '../components/SessionsSection';

/** `/me/security` (S01-F04). */
export function SecurityPage() {
  const { t } = useTranslation('identity');

  return (
    <PageLayout title={t('security.title')} width="form">
      <Card>
        <SessionsSection />
      </Card>
      <Card>
        <PasswordSection />
      </Card>
      <Card>
        <MfaSection />
      </Card>
    </PageLayout>
  );
}
