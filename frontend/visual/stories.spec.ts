import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';

interface Entry {
  id: string;
  type: string;
}

const THEMES = ['light', 'dark', 'high-contrast'] as const;
const index = JSON.parse(readFileSync('storybook-static/index.json', 'utf8')) as {
  entries: Record<string, Entry>;
};
const stories = Object.values(index.entries).filter((entry) => entry.type === 'story');

for (const story of stories) {
  for (const theme of THEMES) {
    test(`${story.id} ${theme}`, async ({ page }) => {
      await page.goto(`/iframe.html?id=${story.id}&viewMode=story&globals=theme:${theme}`);
      await page.locator('#storybook-root > *').first().waitFor();
      await page.evaluate(async () => document.fonts.ready);
      await expect(page).toHaveScreenshot(`${story.id}--${theme}.png`, { fullPage: true });
    });
  }
}
