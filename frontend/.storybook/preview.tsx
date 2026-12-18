import type { Decorator, Preview } from '@storybook/react-vite';
import '../src/styles/globals.css';
import { PRESETS } from '../src/styles/tokens/presets';
import { AppearanceRoot } from './AppearanceRoot';
import { LocaleRoot } from './LocaleRoot';

const withI18n: Decorator = (Story, context) => (
  <LocaleRoot locale={context.globals['locale'] === 'en' ? 'en' : 'de'}>
    <Story />
  </LocaleRoot>
);

const withAppearance: Decorator = (Story, context) => {
  const preset: unknown = context.globals['preset'];
  const theme: unknown = context.globals['theme'];

  return (
    <AppearanceRoot preset={preset} theme={theme}>
      <Story />
    </AppearanceRoot>
  );
};

const preview: Preview = {
  decorators: [withI18n, withAppearance],
  globalTypes: {
    preset: {
      description: 'Theme preset',
      toolbar: {
        title: 'Preset',
        icon: 'paintbrush',
        items: PRESETS.map((preset) => ({ value: preset, title: preset })),
        dynamicTitle: true,
      },
    },
    theme: {
      description: 'Theme',
      toolbar: {
        title: 'Theme',
        icon: 'contrast',
        items: [
          { value: 'light', title: 'Light' },
          { value: 'dark', title: 'Dark' },
          { value: 'high-contrast', title: 'High contrast' },
        ],
        dynamicTitle: true,
      },
    },
    locale: {
      description: 'UI language',
      toolbar: {
        title: 'Language',
        icon: 'globe',
        items: [
          { value: 'de', title: 'Deutsch' },
          { value: 'en', title: 'English' },
        ],
        dynamicTitle: true,
      },
    },
  },
  initialGlobals: { locale: 'de', preset: 'calm-teal', theme: 'light' },
  parameters: {
    layout: 'fullscreen',
    controls: { expanded: true },
    // Accessibility violations fail story tests (golden rule G42).
    a11y: { test: 'error' },
    options: {
      storySort: { order: ['Project', ['Overview', 'Documents'], 'App', 'UI'] },
    },
  },
};

export default preview;
