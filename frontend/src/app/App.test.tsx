import { createMemoryHistory } from '@tanstack/react-router';
import { render, screen } from '@testing-library/react';
import { i18n } from '@/lib/i18n/i18n';
import { App } from './App';
import { createAppRouter } from './router';

const renderAt = (path: string) =>
  render(<App router={createAppRouter(createMemoryHistory({ initialEntries: [path] }))} />);

describe('App routing', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('renders the home page at /', async () => {
    renderAt('/');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Bald verfügbar' }),
    ).toBeInTheDocument();
  });

  it('renders the not-found page for unknown routes', async () => {
    renderAt('/does-not-exist');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Zur Startseite' })).toHaveAttribute('href', '/');
  });
});
