import type { ResourceKey } from 'i18next';
import shellEn from '@/app/shell/i18n/en.json';
import homeEn from '@/features/home/i18n/en.json';
import identityEn from '@/features/identity/i18n/en.json';
import tenantEn from '@/features/tenant/i18n/en.json';
import problemsEn from '@/lib/problems/i18n/en.json';
import uiEn from '@/ui/i18n/en.json';
import commonEn from './en.json';
import { pseudoLocalise } from './pseudo';

/** English texts, loaded only when the UI language is English (see i18n.ts). */
export const englishResources: Record<string, ResourceKey> = {
  problems: problemsEn,
  translation: commonEn,
  home: homeEn,
  identity: identityEn,
  shell: shellEn,
  tenant: tenantEn,
  ui: uiEn,
};

export function pseudoResources(): Record<string, ResourceKey> {
  return pseudoLocalise(englishResources);
}
