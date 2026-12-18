import { AxeBuilder } from '@axe-core/playwright';
import { expect, test as base, type Page } from '@playwright/test';

declare global {
  interface Window {
    workplaceCspViolations?: string[];
  }
}

/**
 * Every E2E test fails on a CSP violation (S02-S03). The browser reports a
 * blocked `eval` or inline style through `securitypolicyviolation` even when
 * the page catches the error, so the console alone is not enough.
 */
export const test = base.extend<{ cspGuard: undefined }>({
  cspGuard: [
    async ({ page }, use) => {
      await page.addInitScript(() => {
        window.workplaceCspViolations = [];
        document.addEventListener('securitypolicyviolation', (event) => {
          window.workplaceCspViolations?.push(
            `${event.violatedDirective} ${event.blockedURI} ${event.sourceFile}`,
          );
        });
      });
      await use(undefined);
      if (!page.isClosed() && page.url().startsWith('http')) {
        const violations = await page
          .evaluate(() => window.workplaceCspViolations ?? [])
          .catch(() => []);
        expect(violations, 'Content Security Policy violations').toEqual([]);
      }
    },
    { auto: true },
  ],
});

/**
 * axe on the current page after running animations have finished: a dialog
 * in its fade-in has blended colours that fail the contrast rule.
 */
export async function expectNoAxeViolations(page: Page) {
  await page.evaluate(async () => {
    await Promise.all(
      document.getAnimations().map(async (animation) => animation.finished.catch(() => undefined)),
    );
  });
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
    .analyze();
  expect(results.violations).toEqual([]);
}

export { expect };
export type { Page };
