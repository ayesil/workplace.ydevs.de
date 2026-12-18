import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { I18nextProvider } from 'react-i18next';
import { ApiProblem } from '@/lib/api/problem';
import { i18n } from '@/lib/i18n/i18n';
import { json, mockApi, noContent, problem } from '@/test/api';
import { renderApp } from '@/test/renderApp';
import { useRetryCountdown } from './components/useRetryCountdown';

const TOKEN = 'fixture-invitation-token-0001';
const anonymous = { 'GET /api/v1/auth/session': json({ state: 'anonymous' }) };

describe('invitation', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('shows one generic message for an unknown or missing token', async () => {
    mockApi({
      ...anonymous,
      [`GET /api/v1/auth/invitations/unknown-token-000001`]: problem(404, 'not-found'),
    });
    renderApp('/invite#unknown-token-000001');
    expect(
      await screen.findByText(/Diese Einladung ist ungültig oder abgelaufen/),
    ).toBeInTheDocument();
  });

  it('needs the terms and creates the account', async () => {
    const mock = mockApi({
      ...anonymous,
      [`GET /api/v1/auth/invitations/${TOKEN}`]: json({
        tenantSlug: 'muster',
        tenantName: 'Muster GmbH',
        inviterName: 'Anna Schmidt',
        email: null,
      }),
      [`POST /api/v1/auth/invitations/${TOKEN}/accept`]: noContent(),
    });
    renderApp(`/invite#${TOKEN}`);
    expect(await screen.findByText(/Anna Schmidt lädt Sie zu Muster GmbH ein/)).toBeInTheDocument();
    await userEvent.type(screen.getByLabelText('Ihr Name'), 'Lea Wagner');
    await userEvent.type(screen.getByLabelText('Passwort'), 'eine lange passphrase');
    await userEvent.click(screen.getByRole('button', { name: 'Konto anlegen' }));
    expect(
      await screen.findByText('Bitte stimmen Sie den Nutzungsbedingungen zu.'),
    ).toBeInTheDocument();

    await userEvent.click(
      screen.getByRole('checkbox', { name: /Ich akzeptiere die Nutzungsbedingungen/ }),
    );
    await userEvent.click(screen.getByRole('button', { name: 'Konto anlegen' }));
    expect(
      await screen.findByText('Ihr Konto ist angelegt. Melden Sie sich jetzt an.'),
    ).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Zur Anmeldung' })).toHaveAttribute(
      'href',
      '/muster/login',
    );
    expect(await mock.sent(`POST /api/v1/auth/invitations/${TOKEN}/accept`)[0]?.json()).toEqual({
      displayName: 'Lea Wagner',
      password: 'eine lange passphrase',
      acceptTerms: true,
    });
  });
});

const limited = (seconds: number) =>
  new ApiProblem(
    {
      type: 'https://workplace.ydevs.de/problems/too-many-requests',
      title: 'x',
      status: 429,
      translationKey: 'problem.too-many-requests',
    },
    seconds,
  );

function Countdown({ error }: { error: unknown }) {
  return <p>{useRetryCountdown(error)}</p>;
}

describe('retry countdown', () => {
  it('counts down from Retry-After and starts again for a new error', () => {
    vi.useFakeTimers();
    const { rerender } = render(
      <I18nextProvider i18n={i18n}>
        <Countdown error={limited(3)} />
      </I18nextProvider>,
    );
    expect(screen.getByText('3')).toBeInTheDocument();
    act(() => {
      vi.advanceTimersByTime(2000);
    });
    expect(screen.getByText('1')).toBeInTheDocument();
    act(() => {
      vi.advanceTimersByTime(2000);
    });
    expect(screen.getByText('0')).toBeInTheDocument();
    rerender(<Countdown error={limited(5)} />);
    expect(screen.getByText('5')).toBeInTheDocument();
    rerender(<Countdown error={null} />);
    expect(screen.getByText('0')).toBeInTheDocument();
    vi.useRealTimers();
  });
});
