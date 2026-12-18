import { useTranslation } from 'react-i18next';
import { supportedLanguages } from '@/lib/i18n/i18n';
import { isPreset, setAppearance, toThemeChoice } from '@/lib/theme/theme';
import { PRESETS } from '@/styles/tokens/presets';
import { RadioGroup } from '@/ui/Choice';
import { Card } from '@/ui/Data';
import { PageLayout } from '@/ui/PageLayout';
import { useAppearance } from './useAppearance';

/** Theme, design preset, density and language for this device (S02-F22, S02-F25). */
export function AppearancePage() {
  const { t, i18n } = useTranslation('shell');
  const appearance = useAppearance();

  return (
    <PageLayout title={t('appearance.title')} description={t('appearance.intro')} width="form">
      <Card>
        <RadioGroup
          legend={t('top.theme')}
          value={appearance.theme}
          onChange={(value) => {
            setAppearance({ theme: toThemeChoice(value) });
          }}
          options={(['system', 'light', 'dark', 'high-contrast'] as const).map((value) => ({
            value,
            label: t(`theme.${value}`),
          }))}
        />
      </Card>
      <Card>
        <RadioGroup
          legend={t('preset.label')}
          value={appearance.preset ?? 'tenant'}
          onChange={(value) => {
            setAppearance({ preset: isPreset(value) ? value : null });
          }}
          options={[
            {
              value: 'tenant',
              label: t('preset.tenant', { name: t(`preset.${appearance.tenant}`) }),
            },
            ...PRESETS.map((value) => ({ value, label: t(`preset.${value}`) })),
          ]}
        />
      </Card>
      <Card>
        <RadioGroup
          legend={t('density.label')}
          value={appearance.density}
          onChange={(value) => {
            setAppearance({ density: value === 'compact' ? 'compact' : 'comfortable' });
          }}
          options={[
            { value: 'comfortable', label: t('density.comfortable') },
            { value: 'compact', label: t('density.compact') },
          ]}
        />
      </Card>
      <Card>
        <RadioGroup
          legend={t('top.language')}
          value={i18n.resolvedLanguage}
          onChange={(value) => {
            void i18n.changeLanguage(value);
          }}
          options={supportedLanguages.map((value) => ({
            value,
            label: value === 'de' ? 'Deutsch' : 'English',
          }))}
        />
      </Card>
    </PageLayout>
  );
}
