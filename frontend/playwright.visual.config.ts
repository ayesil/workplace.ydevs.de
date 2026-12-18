import { defineConfig, devices } from '@playwright/test';

/**
 * Visual regression (S02-T03): Storybook stories and the shell, Chromium in
 * the DDEV container only, so fonts and rendering match the baselines.
 * Update baselines on purpose: npm run test:visual -- --update-snapshots
 */
export default defineConfig({
  testDir: './visual',
  snapshotPathTemplate: '{testDir}/__screenshots__/{testFileName}/{arg}{ext}',
  fullyParallel: true,
  reporter: process.env['CI'] !== undefined ? [['github'], ['html', { open: 'never' }]] : 'list',
  expect: {
    toHaveScreenshot: { animations: 'disabled', caret: 'hide', maxDiffPixelRatio: 0.002 },
  },
  use: {
    ...devices['Desktop Chrome'],
    ignoreHTTPSErrors: true,
    locale: 'de-DE',
    timezoneId: 'Europe/Berlin',
    reducedMotion: 'reduce',
  },
  projects: [
    {
      name: 'storybook',
      testMatch: 'stories.spec.ts',
      use: { baseURL: 'http://127.0.0.1:6007' },
    },
    {
      name: 'shell',
      testMatch: 'shell.spec.ts',
      use: { baseURL: process.env['E2E_BASE_URL'] ?? 'https://workplace.ddev.site' },
    },
  ],
  webServer: {
    command: 'python3 -m http.server 6007 --bind 127.0.0.1 --directory storybook-static',
    url: 'http://127.0.0.1:6007/index.json',
    reuseExistingServer: false,
  },
});
