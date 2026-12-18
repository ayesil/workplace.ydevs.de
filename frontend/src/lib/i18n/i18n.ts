import { createInstance, type Resource } from 'i18next';
import LanguageDetector from 'i18next-browser-languagedetector';
import ICU from 'i18next-icu';
import { initReactI18next } from 'react-i18next';
import shellDe from '@/app/shell/i18n/de.json';
import shellEn from '@/app/shell/i18n/en.json';
import homeDe from '@/features/home/i18n/de.json';
import homeEn from '@/features/home/i18n/en.json';
import identityDe from '@/features/identity/i18n/de.json';
import identityEn from '@/features/identity/i18n/en.json';
import tenantDe from '@/features/tenant/i18n/de.json';
import tenantEn from '@/features/tenant/i18n/en.json';
import uiDe from '@/ui/i18n/de.json';
import uiEn from '@/ui/i18n/en.json';
import commonDe from './de.json';
import commonEn from './en.json';
import problemsDe from '@/lib/problems/i18n/de.json';
import problemsEn from '@/lib/problems/i18n/en.json';
import { pseudoLocalise } from './pseudo';

export const supportedLanguages = ['de', 'en'] as const;
export type SupportedLanguage = (typeof supportedLanguages)[number];

/** BCP 47 tags for `Intl` and the `lang` attribute (S02-F21). */
export const LOCALE_TAGS: Record<SupportedLanguage, string> = { de: 'de-DE', en: 'en' };

const en = {
  problems: problemsEn,
  translation: commonEn,
  home: homeEn,
  identity: identityEn,
  shell: shellEn,
  tenant: tenantEn,
  ui: uiEn,
};

export const resources = {
  de: {
    problems: problemsDe,
    translation: commonDe,
    home: homeDe,
    identity: identityDe,
    shell: shellDe,
    tenant: tenantDe,
    ui: uiDe,
  },
  en,
} as const;

/**
 * Pseudo-locale for layout tests (S02-T05): `localStorage['workplace.pseudo'] = '1'`
 * switches to `en-XA`, which is English with accents and 40 % more length.
 */
function pseudoEnabled(): boolean {
  try {
    return window.localStorage.getItem('workplace.pseudo') === '1';
  } catch {
    return false;
  }
}

function buildResources(): Resource {
  if (!pseudoEnabled()) {
    return resources;
  }

  return { ...resources, 'en-XA': pseudoLocalise(en) };
}

export const i18n = createInstance();

void i18n
  .use(ICU)
  .use(LanguageDetector)
  .use(initReactI18next)
  .init({
    resources: buildResources(),
    ...(pseudoEnabled() ? { lng: 'en-XA' } : {}),
    fallbackLng: 'de',
    supportedLngs: pseudoEnabled() ? [...supportedLanguages, 'en-XA'] : supportedLanguages,
    interpolation: { escapeValue: false },
    detection: { order: ['localStorage', 'navigator'], caches: ['localStorage'] },
    returnNull: false,
  });

/** Keeps `<html lang>` in line with the UI language (S02-F21). */
function syncLang(language: string): void {
  const base = language.split('-')[0];
  document.documentElement.lang = base === 'en' || base === 'de' ? base : 'de';
}

i18n.on('languageChanged', syncLang);
if (i18n.resolvedLanguage !== undefined) {
  syncLang(i18n.resolvedLanguage);
}

export function currentLocaleTag(): string {
  const language = i18n.resolvedLanguage;

  return language === 'en' || language === 'en-XA' ? LOCALE_TAGS.en : LOCALE_TAGS.de;
}
