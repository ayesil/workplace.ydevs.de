import { useTranslation } from 'react-i18next';
import { supportedLanguages, type SupportedLanguage } from '@/lib/i18n/i18n';

export function LanguageSwitch() {
  const { t, i18n } = useTranslation();
  const current = i18n.resolvedLanguage;

  const change = (language: SupportedLanguage) => {
    void i18n.changeLanguage(language);
    document.documentElement.lang = language;
  };

  return (
    <nav aria-label={t('common.language.label')} className="language-switch">
      {supportedLanguages.map((language) => (
        <button
          key={language}
          type="button"
          aria-pressed={current === language}
          onClick={() => {
            change(language);
          }}
        >
          {t(`common.language.${language}`)}
        </button>
      ))}
    </nav>
  );
}
