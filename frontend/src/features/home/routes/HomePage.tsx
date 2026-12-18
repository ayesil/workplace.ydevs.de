import { useTranslation } from 'react-i18next';
import { PageLayout } from '@/ui/PageLayout';
import { Text } from '@/ui/Typography';

interface HomePageProps {
  name: string;
  tenant: string;
}

/** Start page after sign-in; "Mein Tag" replaces it in Step 04. */
export function HomePage({ name, tenant }: HomePageProps) {
  const { t } = useTranslation('home');

  return (
    <PageLayout title={t('title', { name })} module="home" width="reading">
      <Text tone="muted">{t('text', { tenant })}</Text>
    </PageLayout>
  );
}
