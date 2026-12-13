import { fileURLToPath } from 'node:url';
import type { StorybookConfig } from '@storybook/react-vite';
import { mergeConfig } from 'vite';

const repoRoot = fileURLToPath(new URL('../..', import.meta.url));

const config: StorybookConfig = {
  framework: '@storybook/react-vite',
  stories: ['../src/**/*.mdx', '../src/**/*.stories.@(ts|tsx)'],
  addons: ['@storybook/addon-docs', '@storybook/addon-a11y'],
  core: { disableTelemetry: true, disableWhatsNewNotifications: true },
  docs: { defaultName: 'Docs' },
  typescript: { reactDocgen: 'react-docgen-typescript' },
  // The app build (base /app/, outDir ../public/app, API proxy) must not leak into Storybook.
  viteFinal: (viteConfig) =>
    mergeConfig(viteConfig, {
      base: '/',
      server: {
        proxy: {},
        // The project cockpit reads ../docs and the root Markdown files.
        fs: { allow: [repoRoot] },
        allowedHosts: ['workplace.ddev.site', 'localhost'],
        origin: undefined,
        cors: true,
      },
    }),
};

export default config;
