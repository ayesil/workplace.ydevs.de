import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { I18nextProvider } from 'react-i18next';
import { i18n } from '@/lib/i18n/i18n';
import { HomePage } from './HomePage';

describe('HomePage', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('shows the German placeholder and switches to English', async () => {
    render(
      <I18nextProvider i18n={i18n}>
        <HomePage />
      </I18nextProvider>,
    );

    expect(screen.getByRole('heading', { level: 1, name: 'Bald verfügbar' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Deutsch' })).toHaveAttribute('aria-pressed', 'true');

    await userEvent.click(screen.getByRole('button', { name: 'English' }));

    expect(screen.getByRole('heading', { level: 1, name: 'Coming soon' })).toBeInTheDocument();
    expect(document.documentElement.lang).toBe('en');
  });
});
