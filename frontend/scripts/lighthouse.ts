/**
 * Lighthouse CI on login, 404 and the signed-in home page (S02-T04, S02-R05),
 * mobile profile. Budgets are in lighthouserc.json; reports land in
 * lighthouse-report/ (S02-O04). Needs the DDEV site and a production build.
 * Run: npm run lighthouse
 */
import { execFileSync, execSync } from 'node:child_process';
import { readFileSync, rmSync } from 'node:fs';
import { chromium } from '@playwright/test';

const base = process.env['LHCI_BASE_URL'] ?? 'https://workplace.ddev.site';
// DDEV serves a self-signed certificate.
process.env['NODE_TLS_REJECT_UNAUTHORIZED'] = '0';

function cookies(response: Response, jar: Map<string, string>): void {
  for (const header of response.headers.getSetCookie()) {
    const [pair] = header.split(';');
    const index = pair?.indexOf('=') ?? -1;
    if (pair !== undefined && index > 0) {
      jar.set(pair.slice(0, index), pair.slice(index + 1));
    }
  }
}

const header = (jar: Map<string, string>) =>
  [...jar].map(([name, value]) => `${name}=${value}`).join('; ');

/** Signs in a fresh E2E account and returns its session cookie header. */
async function sessionCookie(): Promise<string> {
  const account: unknown = JSON.parse(
    execSync('php ../bin/console app:e2e:account', { encoding: 'utf8' }),
  );
  if (
    typeof account !== 'object' ||
    account === null ||
    !('email' in account) ||
    !('password' in account)
  ) {
    throw new Error('app:e2e:account returned no account.');
  }
  const jar = new Map<string, string>();
  const csrfResponse = await fetch(`${base}/api/v1/auth/csrf`);
  cookies(csrfResponse, jar);
  const csrf: unknown = await csrfResponse.json();
  const token =
    typeof csrf === 'object' && csrf !== null && 'token' in csrf ? String(csrf.token) : '';
  const login = await fetch(`${base}/api/v1/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token, Cookie: header(jar) },
    body: JSON.stringify({ identifier: account.email, password: account.password }),
  });
  if (!login.ok) {
    throw new Error(`Sign-in failed with ${String(login.status)}.`);
  }
  cookies(login, jar);

  return header(jar);
}

function collect(urls: string[], extraHeaders?: Record<string, string>): void {
  // `--additive` keeps the results of the previous call.
  execFileSync(
    'npx',
    [
      'lhci',
      'collect',
      '--additive',
      `--chrome-path=${chromium.executablePath()}`,
      ...urls.map((url) => `--url=${base}${url}`),
      ...(extraHeaders === undefined
        ? []
        : [`--settings.extraHeaders=${JSON.stringify(extraHeaders)}`]),
    ],
    { stdio: 'inherit' },
  );
}

rmSync('.lighthouseci', { recursive: true, force: true });
collect(['/login', '/diese-seite-gibt-es-nicht']);
collect(['/'], { Cookie: await sessionCookie() });
execFileSync('npx', ['lhci', 'upload'], { stdio: 'inherit' });

interface ManifestEntry {
  url: string;
  isRepresentativeRun: boolean;
  summary: Record<string, number>;
}

function isEntry(value: unknown): value is ManifestEntry {
  return (
    typeof value === 'object' &&
    value !== null &&
    'url' in value &&
    'summary' in value &&
    'isRepresentativeRun' in value
  );
}

const manifest: unknown = JSON.parse(readFileSync('lighthouse-report/manifest.json', 'utf8'));
for (const run of (Array.isArray(manifest) ? manifest : []).filter(isEntry)) {
  if (run.isRepresentativeRun) {
    process.stdout.write(`${run.url}: ${JSON.stringify(run.summary)}\n`);
  }
}

execFileSync('npx', ['lhci', 'assert'], { stdio: 'inherit' });
