import { useTranslation } from 'react-i18next';

interface HomePageProps {
  name: string;
  tenant: string;
}

/** Start page after sign-in; the dashboard follows in a later step. */
export function HomePage({ name, tenant }: HomePageProps) {
  const { t } = useTranslation('home');

  return (
    <main className="page">
      <p className="page__eyebrow">{t('eyebrow')}</p>
      <h1>{t('title', { name })}</h1>
      <p>{t('text', { tenant })}</p>
    </main>
  );
}
