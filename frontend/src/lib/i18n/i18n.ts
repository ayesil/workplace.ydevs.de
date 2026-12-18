import { createInstance, type BackendModule, type ResourceKey } from 'i18next';
import LanguageDetector from 'i18next-browser-languagedetector';
import ICU from 'i18next-icu';
import { initReactI18next } from 'react-i18next';
import shellDe from '@/app/shell/i18n/de.json';
import homeDe from '@/features/home/i18n/de.json';
import identityDe from '@/features/identity/i18n/de.json';
import tenantDe from '@/features/tenant/i18n/de.json';
import uiDe from '@/ui/i18n/de.json';
import commonDe from './de.json';
import problemsDe from '@/lib/problems/i18n/de.json';

export const supportedLanguages = ['de', 'en'] as const;
export type SupportedLanguage = (typeof supportedLanguages)[number];

/** BCP 47 tags for `Intl` and the `lang` attribute (S02-F21). */
export const LOCALE_TAGS: Record<SupportedLanguage, string> = { de: 'de-DE', en: 'en' };

/**
 * German is bundled (default language). English and the pseudo-locale load on
 * demand, so the initial bundle does not grow with every English text.
 */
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
} as const;

const lazyLanguages: BackendModule = {
  type: 'backend',
  init: () => undefined,
  read: (language, namespace, callback) => {
    if (language !== 'en' && language !== 'en-XA') {
      callback(null, {});

      return;
    }
    void import('./en-resources')
      .then(({ englishResources, pseudoResources }) => {
        const bundle: Record<string, ResourceKey> =
          language === 'en' ? englishResources : pseudoResources();
        callback(null, bundle[namespace] ?? {});
      })
      .catch((error: unknown) => {
        callback(error instanceof Error ? error : new Error(String(error)), null);
      });
  },
};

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

export const i18n = createInstance();

/** Resolves when the detected language is loaded; `main.tsx` renders after it. */
export const i18nReady = i18n
  .use(ICU)
  .use(lazyLanguages)
  .use(LanguageDetector)
  .use(initReactI18next)
  .init({
    resources,
    partialBundledLanguages: true,
    ns: Object.keys(resources.de),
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
