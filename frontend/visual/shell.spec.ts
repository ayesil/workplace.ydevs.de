import { execSync } from 'node:child_process';
import { expect, test, type Page } from '@playwright/test';

const WIDTHS = [360, 768, 1024, 1440] as const;
const THEMES = ['light', 'dark', 'high-contrast'] as const;

async function prepare(page: Page, width: number, theme: string) {
  await page.setViewportSize({ width, height: 900 });
  await page.addInitScript((value) => {
    localStorage.setItem('workplace.theme', value);
  }, theme);
}

async function settle(page: Page) {
  await page.getByRole('heading', { level: 1 }).waitFor();
  await page.evaluate(async () => document.fonts.ready);
}

for (const width of WIDTHS) {
  for (const theme of THEMES) {
    test(`login ${String(width)} ${theme}`, async ({ page }) => {
      await prepare(page, width, theme);
      await page.goto('/login');
      await settle(page);
      await expect(page).toHaveScreenshot(`login--${String(width)}--${theme}.png`);
    });

    test(`home ${String(width)} ${theme}`, async ({ page }) => {
      const user = JSON.parse(
        execSync('php ../bin/console app:e2e:account', { encoding: 'utf8' }),
      ) as { email: string; password: string };
      await prepare(page, width, theme);
      await page.goto('/login');
      await page.getByLabel('E-Mail-Adresse oder Personalnummer').fill(user.email);
      await page.getByLabel('Passwort', { exact: true }).fill(user.password);
      await page.getByRole('button', { name: 'Anmelden' }).click();
      await expect(page.getByRole('heading', { level: 1, name: /Willkommen/ })).toBeVisible();
      await settle(page);
      // The E2E company name has a random suffix that changes its width; a fixed
      // synthetic name keeps the screenshot stable.
      await page.evaluate(() => {
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        for (let node = walker.nextNode(); node !== null; node = walker.nextNode()) {
          node.textContent = (node.textContent ?? '').replace(/E2E Firma \w+/g, 'Muster GmbH');
        }
        for (const avatar of document.querySelectorAll('.shell__brand .ui-avatar')) {
          avatar.textContent = 'MG';
        }
      });
      await expect(page).toHaveScreenshot(`home--${String(width)}--${theme}.png`);
    });
  }
}
