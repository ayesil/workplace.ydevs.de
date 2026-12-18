import { execSync } from 'node:child_process';
import { AxeBuilder } from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

interface Account {
  email: string;
  password: string;
  tenantSlug: string;
  tenantName: string;
}

function account(): Account {
  return JSON.parse(
    execSync('php ../bin/console app:e2e:account', { encoding: 'utf8' }),
  ) as Account;
}

async function signIn(page: Page, user: Account) {
  await page.goto('/login');
  await page.getByLabel('E-Mail-Adresse oder Personalnummer').fill(user.email);
  await page.getByLabel('Passwort', { exact: true }).fill(user.password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
  await expect(
    page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
  ).toBeVisible();
}

async function expectNoAxeViolations(page: Page) {
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
    .analyze();
  expect(results.violations).toEqual([]);
}

/** CSP violations (console errors) and requests to other origins (S02-R10). */
function watch(page: Page): { csp: string[]; foreign: string[] } {
  const seen = { csp: [] as string[], foreign: [] as string[] };
  page.on('console', (message) => {
    if (message.type() === 'error' && message.text().includes('Content Security Policy')) {
      seen.csp.push(message.text());
    }
  });
  page.on('request', (request) => {
    const url = new URL(request.url());
    if (!['https:', 'http:'].includes(url.protocol)) {
      return;
    }
    if (url.origin !== new URL(page.url() === 'about:blank' ? request.url() : page.url()).origin) {
      seen.foreign.push(url.origin);
    }
  });

  return seen;
}

async function openUserMenu(page: Page) {
  await page.getByRole('button', { name: 'Benutzermenü von E2E Nutzer' }).click();
}

test.describe('@step-02 shell', () => {
  test('sign in, use the panel, theme and language, sign out', async ({ page, isMobile }) => {
    const seen = watch(page);
    const user = account();
    await signIn(page, user);
    await expectNoAxeViolations(page);

    if (!isMobile) {
      const navigation = page.getByRole('navigation', { name: 'Hauptnavigation' });
      await expect(navigation.getByRole('link', { name: 'Start' })).toHaveAttribute(
        'aria-current',
        'page',
      );
      await page.locator('body').press('[');
      await expect(page.getByRole('button', { name: 'Seitenleiste ausklappen' })).toBeVisible();
      await page.locator('body').press('[');
      await expect(page.getByRole('button', { name: 'Seitenleiste einklappen' })).toBeVisible();
    }

    await openUserMenu(page);
    await page.getByRole('menuitem', { name: 'Tastenkürzel' }).click();
    await expect(page).toHaveURL(/[?&]panel=shortcuts/);
    const panel = page.getByRole('complementary', { name: 'Tastenkürzel' });
    await expect(panel).toBeVisible();
    await page.reload();
    await expect(panel).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    await expect(page).not.toHaveURL(/panel=/);

    await openUserMenu(page);
    await page.getByRole('menuitemradio', { name: 'Dunkel' }).click();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await expectNoAxeViolations(page);

    await openUserMenu(page);
    await page.getByRole('menuitemradio', { name: 'English' }).click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(
      page.getByRole('heading', { level: 1, name: 'Welcome, E2E Nutzer' }),
    ).toBeVisible();

    await page.getByRole('button', { name: 'User menu of E2E Nutzer' }).click();
    await page.getByRole('menuitem', { name: 'Sign out' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Sign in' })).toBeVisible();

    expect(seen.csp).toEqual([]);
    expect(seen.foreign).toEqual([]);
  });

  test('the tenant default preset applies until a member chooses another', async ({ page }) => {
    const user = account();
    await signIn(page, user);
    await expect(page.locator('html')).toHaveAttribute('data-preset', 'calm-teal');

    await page.goto('/admin/branding');
    await expect(page.getByRole('heading', { level: 1, name: 'Erscheinungsbild' })).toBeVisible();
    await expectNoAxeViolations(page);
    await page.getByRole('radio', { name: 'Graphit Indigo' }).check();
    await page.getByRole('button', { name: 'Erscheinungsbild speichern' }).click();
    await expect(page.getByText('Erscheinungsbild gespeichert.', { exact: true })).toBeVisible();
    await expect(page.locator('html')).toHaveAttribute('data-preset', 'graphite-indigo');

    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-preset', 'graphite-indigo');

    await page.goto('/me/appearance');
    await expect(page.getByRole('heading', { level: 1, name: 'Darstellung' })).toBeVisible();
    await page.getByRole('radio', { name: 'Warmes Salbei' }).check();
    await expect(page.locator('html')).toHaveAttribute('data-preset', 'warm-sage');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-preset', 'warm-sage');
    await expectNoAxeViolations(page);
  });

  test('unknown pages, missing permissions and lost connections have their own pages', async ({
    page,
    context,
  }) => {
    const user = account();
    await signIn(page, user);

    await page.goto('/nowhere');
    await expect(
      page.getByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeVisible();
    await expectNoAxeViolations(page);

    // No Step 02 endpoint answers 403 to an owner yet; the branding loader stands in.
    await page.route('**/api/v1/tenant/branding', async (route) =>
      route.fulfill({
        status: 403,
        contentType: 'application/problem+json',
        body: JSON.stringify({
          type: 'https://workplace.ydevs.de/problems/forbidden',
          title: 'Forbidden',
          status: 403,
        }),
      }),
    );
    await page.goto('/admin/branding');
    await expect(page.getByRole('heading', { level: 1, name: 'Kein Zugriff' })).toBeVisible();
    await expectNoAxeViolations(page);
    await page.unroute('**/api/v1/tenant/branding');

    await page.goto('/');
    await expect(
      page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();
    await context.setOffline(true);
    await openUserMenu(page);
    await page.getByRole('menuitem', { name: 'Sicherheit' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Keine Verbindung' })).toBeVisible();
    await context.setOffline(false);
    await expect(page.getByRole('heading', { level: 1, name: 'Sicherheit' })).toBeVisible({
      timeout: 15_000,
    });
  });

  test('accept an invitation (API stub until Step 04)', async ({ page }) => {
    await page.route('**/api/v1/auth/invitations/*', async (route) =>
      route.fulfill({
        json: {
          tenantSlug: 'muster',
          tenantName: 'Muster GmbH',
          inviterName: 'Anna Schmidt',
          email: null,
        },
      }),
    );
    await page.route('**/api/v1/auth/invitations/*/accept', async (route) =>
      route.fulfill({ status: 204 }),
    );

    await page.goto('/invite#abcdefghijklmnopqrstuvwxyz');
    await expect(page.getByText('Anna Schmidt lädt Sie zu Muster GmbH ein.')).toBeVisible();
    await expectNoAxeViolations(page);
    await page.getByLabel('Ihr Name').fill('Ben Weber');
    await page.getByLabel('Passwort', { exact: true }).fill('ein-langes-passwort');
    await page.getByRole('button', { name: 'Konto anlegen' }).click();
    await expect(page.getByText('Bitte stimmen Sie den Nutzungsbedingungen zu.')).toBeVisible();
    await page.getByLabel(/Ich akzeptiere die Nutzungsbedingungen/).check();
    await page.getByRole('button', { name: 'Konto anlegen' }).click();
    await expect(page.getByRole('link', { name: 'Zur Anmeldung' })).toHaveAttribute(
      'href',
      '/muster/login',
    );
  });

  test('works with the keyboard only', async ({ page, isMobile }) => {
    test.skip(isMobile, 'Keyboard use is a desktop scenario.');
    const user = account();
    await page.goto('/login');
    await expect(page.getByRole('heading', { level: 1, name: 'Anmelden' })).toBeVisible();

    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Zum Inhalt springen' })).toBeFocused();
    await page.getByLabel('E-Mail-Adresse oder Personalnummer').focus();
    await page.keyboard.type(user.email);
    await page.keyboard.press('Tab');
    await expect(page.getByLabel('Passwort', { exact: true })).toBeFocused();
    await page.keyboard.type(user.password);
    await page.keyboard.press('Enter');
    const heading = page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' });
    await expect(heading).toBeVisible();

    // After a client-side navigation focus is on the heading; a fresh load starts at the top.
    await page.reload();
    await expect(heading).toBeVisible();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Zum Inhalt springen' })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('#main-content')).toBeFocused();

    const userMenu = page.getByRole('button', { name: 'Benutzermenü von E2E Nutzer' });
    await userMenu.focus();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('menuitem', { name: 'Darstellung' })).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(page.getByRole('menuitem', { name: 'Sicherheit' })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('heading', { level: 1, name: 'Sicherheit' })).toBeFocused();

    await userMenu.focus();
    await page.keyboard.press('Enter');
    await page.keyboard.press('Escape');
    await expect(userMenu).toBeFocused();
  });

  test('pseudo-locale strings fit a 360 px screen', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 780 });
    await page.goto('/login');
    await page.evaluate(() => {
      localStorage.setItem('workplace.pseudo', '1');
    });
    const user = account();
    await page.reload();
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Síg');
    const fits = async () =>
      page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);
    expect(await fits()).toBe(true);

    await page.locator('input[name="identifier"]').fill(user.email);
    await page.locator('input[type="password"]').fill(user.password);
    await page.locator('button[type="submit"]').click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText('E2E Nutzer');
    expect(await fits()).toBe(true);

    await page.goto('/me/security');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    expect(await fits()).toBe(true);
  });
});
