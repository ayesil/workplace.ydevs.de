import { createInstance } from 'i18next';
import LanguageDetector from 'i18next-browser-languagedetector';
import { initReactI18next } from 'react-i18next';
import homeDe from '@/features/home/i18n/de.json';
import homeEn from '@/features/home/i18n/en.json';
import identityDe from '@/features/identity/i18n/de.json';
import identityEn from '@/features/identity/i18n/en.json';
import commonDe from './de.json';
import commonEn from './en.json';

export const supportedLanguages = ['de', 'en'] as const;
export type SupportedLanguage = (typeof supportedLanguages)[number];

export const resources = {
  de: { translation: commonDe, home: homeDe, identity: identityDe },
  en: { translation: commonEn, home: homeEn, identity: identityEn },
} as const;

export const i18n = createInstance();

void i18n
  .use(LanguageDetector)
  .use(initReactI18next)
  .init({
    resources,
    fallbackLng: 'de',
    supportedLngs: supportedLanguages,
    interpolation: { escapeValue: false },
    detection: { order: ['localStorage', 'navigator'], caches: ['localStorage'] },
    returnNull: false,
  });
