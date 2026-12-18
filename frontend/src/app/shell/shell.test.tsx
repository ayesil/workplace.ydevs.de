import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { i18n } from '@/lib/i18n/i18n';
import { ApiProblem } from '@/lib/api/problem';
import { json, meBody, mockApi, signedIn } from '@/test/api';
import { renderApp } from '@/test/renderApp';
import { render } from '@testing-library/react';
import { I18nextProvider } from 'react-i18next';
import { RouteError } from './ErrorPages';
import { visibleGroups } from './navigation';

const admin = {
  ...signedIn,
  'GET /api/v1/me': () =>
    json({ ...meBody, permissions: [...meBody.permissions, 'tenant.branding.manage'] }),
};

describe('app shell', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
    delete document.documentElement.dataset['theme'];
  });

  it('shows navigation by permission and marks the current page', async () => {
    mockApi(signedIn);
    renderApp('/');
    const nav = await screen.findByRole('navigation', { name: 'Hauptnavigation' });
    expect(within(nav).getByRole('link', { name: 'Start' })).toHaveAttribute(
      'aria-current',
      'page',
    );
    expect(within(nav).queryByRole('link', { name: 'Erscheinungsbild' })).not.toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Zum Inhalt springen' })).toHaveAttribute(
      'href',
      '#main-content',
    );
    expect(screen.getByRole('main')).toHaveAttribute('id', 'main-content');
  });

  it('filters items by permission and module', () => {
    expect(visibleGroups({ permissions: [], modules: [] }).map(([group]) => group)).toEqual([
      'start',
    ]);
    expect(
      visibleGroups({ permissions: ['tenant.branding.manage'], modules: [] }).map(
        ([group]) => group,
      ),
    ).toEqual(['start', 'admin']);
    expect(visibleGroups(undefined).flatMap(([, items]) => items.map((item) => item.key))).toEqual([
      'home',
    ]);
  });

  it('collapses the sidebar with the button and the [ key and remembers it', async () => {
    mockApi(admin);
    renderApp('/');
    const toggle = await screen.findByRole('button', { name: 'Seitenleiste einklappen' });
    await userEvent.click(toggle);
    expect(screen.getByRole('button', { name: 'Seitenleiste ausklappen' })).toHaveAttribute(
      'aria-expanded',
      'false',
    );
    expect(window.localStorage.getItem('workplace.sidebar')).toBe('collapsed');
    await userEvent.keyboard('[[');
    expect(screen.getByRole('button', { name: 'Seitenleiste einklappen' })).toHaveAttribute(
      'aria-expanded',
      'true',
    );
  });

  it('opens the context panel from the URL, resizes it with arrows and closes it with Escape', async () => {
    mockApi(signedIn);
    const { history } = renderApp('/?panel=shortcuts');
    const panel = await screen.findByRole('complementary', { name: 'Tastenkürzel' });
    const handle = within(panel).getByRole('separator', { name: 'Breite des Seitenbereichs' });
    const before = Number(handle.getAttribute('aria-valuenow'));
    handle.focus();
    await userEvent.keyboard('{ArrowLeft}');
    expect(Number(handle.getAttribute('aria-valuenow'))).toBeGreaterThan(before);
    await userEvent.keyboard('{Escape}');
    await waitFor(() => {
      expect(screen.queryByRole('complementary', { name: 'Tastenkürzel' })).not.toBeInTheDocument();
    });
    expect(history.location.search).toBe('');
  });

  it('opens the shortcuts panel and appearance page from the user menu', async () => {
    mockApi(signedIn);
    const { history } = renderApp('/');
    await userEvent.click(
      await screen.findByRole('button', { name: 'Benutzermenü von Anna Schmidt' }),
    );
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Tastenkürzel' }));
    expect(await screen.findByRole('complementary', { name: 'Tastenkürzel' })).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Benutzermenü von Anna Schmidt' }));
    await userEvent.click(await screen.findByRole('menuitemradio', { name: 'Dunkel' }));
    expect(document.documentElement.dataset['theme']).toBe('dark');

    await userEvent.click(screen.getByRole('button', { name: 'Benutzermenü von Anna Schmidt' }));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Darstellung' }));
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Darstellung' }),
    ).toBeInTheDocument();
    expect(history.location.pathname).toBe('/me/appearance');
  });

  it('changes preset, density and language on the appearance page', async () => {
    mockApi({
      ...signedIn,
      'GET /api/v1/tenant/branding': () =>
        json({ preset: 'warm-sage', accentColour: '#1F4FD1', logoUrl: null }),
    });
    renderApp('/me/appearance');
    expect(
      await screen.findByRole('radio', { name: 'Wie Unternehmen (Warmes Salbei)' }),
    ).toBeChecked();
    expect(document.documentElement.style.getPropertyValue('--color-accent')).toBe('#1F4FD1');
    await userEvent.click(screen.getByRole('radio', { name: 'Graphit Indigo' }));
    expect(document.documentElement.dataset['preset']).toBe('graphite-indigo');
    await userEvent.click(screen.getByRole('radio', { name: 'Kompakt' }));
    expect(document.documentElement.dataset['density']).toBe('compact');
    await userEvent.click(screen.getByRole('radio', { name: 'English' }));
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Appearance' }),
    ).toBeInTheDocument();
    expect(document.documentElement.lang).toBe('en');
    await i18n.changeLanguage('de');
  });

  it('opens the mobile menu as a drawer', async () => {
    mockApi(signedIn);
    renderApp('/');
    const bottom = await screen.findByRole('navigation', { name: 'Menü' });
    await userEvent.click(within(bottom).getByRole('button', { name: 'Menü' }));
    const drawer = await screen.findByRole('dialog', { name: 'Menü' });
    await userEvent.click(within(drawer).getByRole('link', { name: 'Start' }));
    await waitFor(() => {
      expect(screen.queryByRole('dialog', { name: 'Menü' })).not.toBeInTheDocument();
    });
  });

  it('shows the not-found page for an unknown signed-in route', async () => {
    mockApi(signedIn);
    renderApp('/does/not/exist');
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
  });
});

function noop(): void {}

const routeProblem = (status: number) =>
  new ApiProblem({
    type: 'https://workplace.ydevs.de/problems/x',
    title: 'x',
    status,
    translationKey: 'problem.x',
    requestId: 'REQ-9',
  });
const renderError = (error: unknown) =>
  render(
    <I18nextProvider i18n={i18n}>
      <RouteError error={error} reset={noop} />
    </I18nextProvider>,
  );

describe('route errors', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('maps 403, 404, network errors and 500', () => {
    renderError(routeProblem(403));
    expect(screen.getByRole('heading', { name: 'Kein Zugriff' })).toBeInTheDocument();
    renderError(routeProblem(404));
    expect(screen.getByRole('heading', { name: 'Seite nicht gefunden' })).toBeInTheDocument();
    renderError(new TypeError('Failed to fetch'));
    expect(screen.getByRole('heading', { name: 'Keine Verbindung' })).toBeInTheDocument();
    renderError(routeProblem(500));
    expect(screen.getByText('Vorgangsnummer für den Support: REQ-9')).toBeInTheDocument();
  });
});
