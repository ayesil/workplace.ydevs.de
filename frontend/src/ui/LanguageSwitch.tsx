import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { supportedLanguages, type SupportedLanguage } from '@/lib/i18n/i18n';

export function LanguageSwitch() {
  const { t, i18n } = useTranslation();
  // English loads on demand: show the choice at once, the texts follow.
  const [requested, setRequested] = useState<SupportedLanguage | null>(null);
  const current = requested ?? i18n.resolvedLanguage;

  const change = (language: SupportedLanguage) => {
    setRequested(language);
    document.documentElement.lang = language;
    void i18n.changeLanguage(language).finally(() => {
      setRequested((pending) => (pending === language ? null : pending));
    });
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
