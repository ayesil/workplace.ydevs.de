import { expect, test as base } from '@playwright/test';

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

export { expect };
export type { Page } from '@playwright/test';
