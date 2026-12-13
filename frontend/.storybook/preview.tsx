import type { Decorator, Preview } from '@storybook/react-vite';
import '../src/styles/globals.css';
import { LocaleRoot } from './LocaleRoot';

const withI18n: Decorator = (Story, context) => (
  <LocaleRoot locale={context.globals['locale'] === 'en' ? 'en' : 'de'}>
    <Story />
  </LocaleRoot>
);

const preview: Preview = {
  decorators: [withI18n],
  globalTypes: {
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
  initialGlobals: { locale: 'de' },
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
