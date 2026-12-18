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
      // Wait for the play function, which may load the English texts first.
      await page.waitForFunction(() => {
        // Storybook's global; Reflect.get keeps the name a plain string.
        const preview: unknown = Reflect.get(window, '__STORYBOOK_PREVIEW__');
        const render: unknown =
          typeof preview === 'object' && preview !== null
            ? Reflect.get(preview, 'currentRender')
            : null;
        const phase: unknown =
          typeof render === 'object' && render !== null ? Reflect.get(render, 'phase') : null;
        return (
          typeof phase === 'string' &&
          ['finished', 'completed', 'errored', 'aborted'].includes(phase)
        );
      });
      await page.evaluate(async () => {
        await Promise.all(
          document
            .getAnimations()
            .map(async (animation) => animation.finished.catch(() => undefined)),
        );
      });
      await page.evaluate(async () => document.fonts.ready);
      await expect(page).toHaveScreenshot(`${story.id}--${theme}.png`, { fullPage: true });
    });
  }
}
