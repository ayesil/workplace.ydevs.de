import { useRouter } from '@tanstack/react-router';
import { Keyboard, LogOut, Palette, ShieldCheck } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { supportedLanguages } from '@/lib/i18n/i18n';
import { setAppearance, toThemeChoice } from '@/lib/theme/theme';
import { Avatar } from '@/ui/Data';
import { DropdownMenu } from '@/ui/Menu';
import { usePanel } from './panel';
import { useAppearance } from './useAppearance';

interface UserMenuProps {
  name: string;
  onLogout: () => void;
}

/** Avatar menu (S02-F13): profile pages, theme, language, sign-out. */
export function UserMenu({ name, onLogout }: UserMenuProps) {
  const { t, i18n } = useTranslation('shell');
  const router = useRouter();
  const { set: openPanel } = usePanel();
  const appearance = useAppearance();

  return (
    <DropdownMenu
      align="end"
      trigger={
        <button
          type="button"
          className="ui-button"
          data-variant="ghost"
          data-icon-only=""
          aria-label={t('top.userMenu', { name })}
        >
          <Avatar name={name} size="s" decorative />
        </button>
      }
      items={[
        { type: 'label', label: name },
        {
          label: t('top.appearance'),
          icon: Palette,
          onSelect: () => void router.navigate({ to: '/me/appearance' }),
        },
        {
          label: t('top.security'),
          icon: ShieldCheck,
          onSelect: () => void router.navigate({ to: '/me/security' }),
        },
        {
          label: t('top.shortcuts'),
          icon: Keyboard,
          onSelect: () => {
            openPanel('shortcuts');
          },
        },
        { type: 'separator' },
        {
          type: 'radio',
          label: t('top.theme'),
          value: appearance.theme,
          options: (['system', 'light', 'dark', 'high-contrast'] as const).map((value) => ({
            value,
            label: t(`theme.${value}`),
          })),
          onChange: (value) => {
            setAppearance({ theme: toThemeChoice(value) });
          },
        },
        {
          type: 'radio',
          label: t('top.language'),
          value: i18n.resolvedLanguage ?? 'de',
          options: supportedLanguages.map((value) => ({
            value,
            label: value === 'de' ? 'Deutsch' : 'English',
          })),
          onChange: (value) => {
            void i18n.changeLanguage(value);
          },
        },
        { type: 'separator' },
        { label: t('top.logout'), icon: LogOut, onSelect: onLogout },
      ]}
    />
  );
}
