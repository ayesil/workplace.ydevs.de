import { execSync } from 'node:child_process';
import { createHmac, randomBytes } from 'node:crypto';
import { AxeBuilder } from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

interface Account {
  email: string;
  password: string;
  tenantSlug: string;
  tenantName: string;
  secondTenantName?: string;
  totpSecret?: string;
}

const MAILPIT = process.env['E2E_MAILPIT_URL'] ?? 'http://localhost:8025';

/** A fresh account per test, created by the dev-only console command. */
function account(...options: ('--mfa' | '--second-tenant')[]): Account {
  return JSON.parse(
    execSync(`php ../bin/console app:e2e:account ${options.join(' ')}`, { encoding: 'utf8' }),
  ) as Account;
}

function base32(value: string): Buffer {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  const bits = value
    .replace(/=+$/, '')
    .split('')
    .map((char) => alphabet.indexOf(char).toString(2).padStart(5, '0'))
    .join('');
  const bytes: number[] = [];
  for (let i = 0; i + 8 <= bits.length; i += 8) {
    bytes.push(Number.parseInt(bits.slice(i, i + 8), 2));
  }

  return Buffer.from(bytes);
}

/** RFC 6238 code (SHA-1, 6 digits, 30 seconds), like an authenticator app. */
function totp(secret: string): string {
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
  const hash = createHmac('sha1', base32(secret)).update(counter).digest();
  const offset = (hash.at(-1) ?? 0) & 0xf;

  return String((hash.readUInt32BE(offset) & 0x7f_ff_ff_ff) % 1_000_000).padStart(6, '0');
}

async function signIn(page: Page, email: string, password: string, path = '/login') {
  await page.goto(path);
  await page.getByLabel('E-Mail-Adresse oder Personalnummer').fill(email);
  await page.getByLabel('Passwort', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
}

async function expectNoAxeViolations(page: Page) {
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
    .analyze();
  expect(results.violations).toEqual([]);
}

/** Sends the queued e-mails, then reads the reset link from Mailpit. */
async function findResetLink(email: string): Promise<string | undefined> {
  execSync('php ../bin/console messenger:consume async --time-limit=2 --quiet');
  const query = encodeURIComponent(`to:"${email}"`);
  const search = (await (await fetch(`${MAILPIT}/api/v1/search?query=${query}`)).json()) as {
    messages: { ID: string }[];
  };
  const id = search.messages[0]?.ID;
  if (id === undefined) {
    return undefined;
  }
  const message = (await (await fetch(`${MAILPIT}/api/v1/message/${id}`)).json()) as {
    Text: string;
  };

  return /\/password\/reset#[\w-]+/.exec(message.Text)?.[0];
}

async function resetLinkFor(email: string): Promise<string> {
  let link: string | undefined;
  await expect
    .poll(
      async () => {
        link = await findResetLink(email);
        return link;
      },
      { timeout: 30_000 },
    )
    .toBeDefined();

  return link ?? '';
}

test.describe('@step-01 identity', () => {
  test('sign in, see the start page and sign out', async ({ page }) => {
    const user = account();

    await page.goto('/me/security');
    await expect(page).toHaveURL(/\/login\?returnTo=%2Fme%2Fsecurity/);
    await expectNoAxeViolations(page);

    await page.getByLabel('E-Mail-Adresse oder Personalnummer').fill(user.email);
    await page.getByLabel('Passwort', { exact: true }).fill('wrong-password');
    await page.getByRole('button', { name: 'Anmelden' }).click();
    await expect(page.getByRole('alert')).toHaveText('Die Anmeldedaten sind nicht korrekt.');

    await page.getByLabel('Passwort', { exact: true }).fill(user.password);
    await page.getByRole('button', { name: 'Anmelden' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Sicherheit' })).toBeVisible();
    await expect(page.getByText('Dieses Gerät')).toBeVisible();

    // S01-S05: no token in web storage; the session cookie is HttpOnly.
    const storage = await page.evaluate(() => ({
      local: Object.keys(localStorage),
      session: Object.keys(sessionStorage),
      cookies: document.cookie,
    }));
    // Only preferences may be stored: language, company slug and appearance.
    const preferences = new Set([
      'i18nextLng',
      'workplace.tenant',
      'workplace.tenantPreset',
      'workplace.preset',
      'workplace.theme',
      'workplace.density',
      'workplace.sidebar',
      'workplace.panelWidth',
    ]);
    expect(storage.local.filter((key) => !preferences.has(key))).toEqual([]);
    expect(storage.session).toEqual([]);
    expect(storage.cookies).not.toContain('wp_session');
    await expectNoAxeViolations(page);

    await page.getByRole('link', { name: 'Start' }).click();
    await expect(
      page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();
    await expect(page.getByText(`Sie arbeiten in ${user.tenantName}`)).toBeVisible();
    await expectNoAxeViolations(page);

    await page.getByRole('button', { name: 'Benutzermenü von E2E Nutzer' }).click();
    await page.getByRole('menuitem', { name: 'Abmelden' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Anmelden' })).toBeVisible();
    await page.goto('/');
    await expect(page).toHaveURL(/\/login/);
  });

  test('sign in with the authenticator app', async ({ page }) => {
    const user = account('--mfa');

    await signIn(page, user.email, user.password, `/${user.tenantSlug}/login`);
    await expect(
      page.getByRole('heading', { level: 1, name: 'Anmeldung bestätigen' }),
    ).toBeVisible();
    await expectNoAxeViolations(page);

    await page.getByLabel('Ziffer 1 von 6').fill(totp(user.totpSecret ?? ''));
    await page.getByRole('button', { name: 'Bestätigen' }).click();
    await expect(
      page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();
  });

  test('reset a forgotten password through the e-mail link; old sessions end', async ({
    page,
    browser,
  }) => {
    const user = account();
    await signIn(page, user.email, user.password);
    await expect(
      page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();

    const other = await browser.newContext();
    const resetPage = await other.newPage();
    await resetPage.goto('/login');
    await resetPage.getByRole('link', { name: 'Passwort vergessen?' }).click();
    await expect(
      resetPage.getByRole('heading', { level: 1, name: 'Passwort vergessen' }),
    ).toBeVisible();
    await resetPage.getByLabel('E-Mail-Adresse', { exact: true }).fill(user.email);
    await expectNoAxeViolations(resetPage);
    await resetPage.getByRole('button', { name: 'Link senden' }).click();
    await expect(resetPage.getByRole('status')).toContainText(
      'Wenn zu dieser Adresse ein Konto existiert',
    );

    const newPassword = `Neu-${randomBytes(8).toString('hex')}-Passwort`;
    await resetPage.goto(await resetLinkFor(user.email));
    await resetPage.getByLabel('Neues Passwort').fill(newPassword);
    await resetPage.getByLabel('Passwort wiederholen').fill(newPassword);
    await expectNoAxeViolations(resetPage);
    await resetPage.getByRole('button', { name: 'Passwort speichern' }).click();
    await expect(resetPage.getByRole('status')).toContainText('Alle Sitzungen wurden beendet');
    await other.close();

    await page.reload();
    await expect(page.getByRole('heading', { level: 1, name: 'Anmelden' })).toBeVisible();
    await signIn(page, user.email, newPassword);
    await expect(
      page.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();
  });

  test('sign out another device from the security page', async ({ page, browser }) => {
    const user = account();
    const other = await browser.newContext();
    const otherPage = await other.newPage();
    await signIn(otherPage, user.email, user.password);
    await expect(
      otherPage.getByRole('heading', { level: 1, name: 'Willkommen, E2E Nutzer' }),
    ).toBeVisible();

    await signIn(page, user.email, user.password, '/login?returnTo=%2Fme%2Fsecurity');
    const sessions = page.getByRole('list');
    await sessions.getByRole('button', { name: 'Abmelden' }).click();
    const dialog = page.getByRole('alertdialog');
    await expect(dialog).toBeVisible();
    await expectNoAxeViolations(page);
    await dialog.getByRole('button', { name: 'Abmelden' }).click();
    await expect(page.getByText('Das Gerät ist abgemeldet.')).toBeVisible();

    await otherPage.reload();
    await expect(otherPage.getByRole('heading', { level: 1, name: 'Anmelden' })).toBeVisible();
    await other.close();
  });

  test('switch to the second company', async ({ page }) => {
    const user = account('--second-tenant');
    await signIn(page, user.email, user.password);
    await expect(page.getByText(`Sie arbeiten in ${user.tenantName}`)).toBeVisible();

    await page
      .getByLabel('Unternehmen', { exact: true })
      .selectOption({ label: user.secondTenantName ?? '' });
    await page.getByRole('button', { name: 'Unternehmen wechseln' }).click();
    await expect(page.getByText(`Sie arbeiten in ${user.secondTenantName ?? ''}`)).toBeVisible();
  });

  test('a login URL of an unknown company shows the not-found page', async ({ page }) => {
    await page.goto(`/unknown-${randomBytes(4).toString('hex')}/login`);
    await expect(
      page.getByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeVisible();
  });
});
