import { useTranslation } from 'react-i18next';
import { LanguageSwitch } from '@/ui/LanguageSwitch';

export function HomePage() {
  const { t } = useTranslation('home');

  return (
    <main className="placeholder">
      <p className="placeholder__eyebrow">{t('eyebrow')}</p>
      <h1>{t('title')}</h1>
      <p>{t('text')}</p>
      <LanguageSwitch />
    </main>
  );
}
