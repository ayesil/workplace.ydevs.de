import { screen } from '@testing-library/react';
import { i18n } from '@/lib/i18n/i18n';
import { json, mockApi } from '@/test/api';
import { renderApp } from '@/test/renderApp';

describe('App routing', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('sends a visitor without a session from / to the login page', async () => {
    mockApi({ 'GET /api/v1/auth/session': json({ state: 'anonymous' }) });
    renderApp('/');

    expect(await screen.findByRole('heading', { level: 1, name: 'Anmelden' })).toBeInTheDocument();
  });

  it('renders the not-found page for unknown routes', async () => {
    renderApp('/does/not/exist');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Zur Startseite' })).toHaveAttribute('href', '/');
  });
});
