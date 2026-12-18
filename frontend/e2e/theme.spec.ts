import { expect, test } from '@playwright/test';

test.describe('@step-02 theme', () => {
  test('applies the system theme before the first paint without CSP violations', async ({
    browser,
  }) => {
    const context = await browser.newContext({ colorScheme: 'dark' });
    const page = await context.newPage();
    const violations: string[] = [];
    page.on('console', (message) => {
      if (message.type() === 'error') {
        violations.push(message.text());
      }
    });

    await page.goto('/login');
    const html = page.locator('html');
    await expect(html).toHaveAttribute('data-theme', 'dark');
    await expect(html).toHaveAttribute('data-preset', 'calm-teal');
    const background = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    expect(background).not.toBe('rgb(255, 255, 255)');
    expect(violations.filter((text) => text.includes('Content Security Policy'))).toEqual([]);
    await context.close();
  });

  test('keeps a stored preset and theme across reloads', async ({ page }) => {
    await page.goto('/login');
    await page.evaluate(() => {
      localStorage.setItem('workplace.preset', 'warm-sage');
      localStorage.setItem('workplace.theme', 'high-contrast');
    });
    await page.reload();

    await expect(page.locator('html')).toHaveAttribute('data-preset', 'warm-sage');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'high-contrast');
  });
});
