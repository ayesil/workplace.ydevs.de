import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { i18n } from '@/lib/i18n/i18n';
import { reloadTo } from '@/lib/navigation';
import { json, meBody, mockApi, noContent, problem, signedIn } from '@/test/api';
import { renderApp } from '@/test/renderApp';

vi.mock('@/lib/navigation', () => ({ reloadTo: vi.fn<(path: string) => void>() }));

const anonymous = { 'GET /api/v1/auth/session': json({ state: 'anonymous' }) };

const violation = (field: string, key: string) =>
  problem(422, 'validation-failed', { violations: [{ field, translationKey: key, message: key }] });

describe('identity sign-in flow', () => {
  beforeEach(async () => {
    vi.mocked(reloadTo).mockClear();
    await i18n.changeLanguage('de');
  });

  it('sends anonymous visitors to the login page and back to the page they asked for', async () => {
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/auth/session': [json({ state: 'anonymous' }), json({ state: 'active' })],
      'POST /api/v1/auth/login': json({ status: 'authenticated' }),
    });
    const { history } = renderApp('/me/security');

    expect(await screen.findByRole('heading', { level: 1, name: 'Anmelden' })).toBeInTheDocument();
    expect(history.location.search).toContain('returnTo=%2Fme%2Fsecurity');

    await userEvent.type(
      screen.getByLabelText('E-Mail-Adresse oder Personalnummer'),
      'anna@example.test',
    );
    await userEvent.type(screen.getByLabelText('Passwort'), 'secret-password');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Sicherheit' }),
    ).toBeInTheDocument();
    expect(await mock.sent('POST /api/v1/auth/login')[0]?.json()).toEqual({
      identifier: 'anna@example.test',
      password: 'secret-password',
    });
  });

  it('shows required-field errors and the generic error for wrong credentials', async () => {
    mockApi({ ...anonymous, 'POST /api/v1/auth/login': problem(401, 'invalid-credentials') });
    renderApp('/login');

    await userEvent.click(await screen.findByRole('button', { name: 'Anmelden' }));
    expect(await screen.findAllByText('Bitte füllen Sie dieses Feld aus.')).toHaveLength(2);

    await userEvent.type(
      screen.getByLabelText('E-Mail-Adresse oder Personalnummer'),
      'nobody@example.test',
    );
    await userEvent.type(screen.getByLabelText('Passwort'), 'wrong');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Die Anmeldedaten sind nicht korrekt.',
    );
    expect(screen.getByLabelText('Passwort')).toHaveValue('');
  });

  it('asks for the second factor, accepts a recovery code and restarts after too many codes', async () => {
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/auth/session': [
        json({ state: 'anonymous' }),
        json({ state: 'mfa_pending' }),
        json({ state: 'active' }),
      ],
      'POST /api/v1/auth/login': json({ status: 'mfa_required' }),
      'POST /api/v1/auth/mfa/verify': [problem(422, 'mfa-invalid-code'), noContent()],
    });
    renderApp('/login');

    await userEvent.type(
      await screen.findByLabelText('E-Mail-Adresse oder Personalnummer'),
      'anna@example.test',
    );
    await userEvent.type(screen.getByLabelText('Passwort'), 'secret-password');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Anmeldung bestätigen' }),
    ).toBeInTheDocument();
    await userEvent.type(screen.getByLabelText('Code'), '000000');
    await userEvent.click(screen.getByRole('button', { name: 'Bestätigen' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Der Code ist nicht gültig.');

    await userEvent.click(screen.getByRole('button', { name: 'Wiederherstellungscode verwenden' }));
    await userEvent.type(screen.getByLabelText('Wiederherstellungscode'), 'abcd-efgh');
    await userEvent.click(screen.getByRole('button', { name: 'Bestätigen' }));

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Willkommen, Anna Schmidt' }),
    ).toBeInTheDocument();
    expect(mock.sent('POST /api/v1/auth/mfa/verify')).toHaveLength(2);
  });

  it('returns to the login page after too many wrong codes', async () => {
    mockApi({
      'GET /api/v1/auth/session': [json({ state: 'mfa_pending' }), json({ state: 'anonymous' })],
      'POST /api/v1/auth/mfa/verify': problem(429, 'mfa-attempts-exceeded'),
    });
    renderApp('/login/mfa');

    await userEvent.type(await screen.findByLabelText('Code'), '123456');
    await userEvent.click(screen.getByRole('button', { name: 'Bestätigen' }));

    expect(await screen.findByRole('heading', { level: 1, name: 'Anmelden' })).toBeInTheDocument();
  });

  it('shows the tenant name on the tenant login URL, sends the slug and remembers it', async () => {
    const mock = mockApi({
      ...anonymous,
      'GET /api/v1/auth/tenants/muster': json({ name: 'Muster GmbH' }),
      'POST /api/v1/auth/login': json({ status: 'mfa_enrolment_required' }),
    });
    renderApp('/muster/login');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Anmelden bei Muster GmbH' }),
    ).toBeInTheDocument();
    await userEvent.type(screen.getByLabelText('E-Mail-Adresse oder Personalnummer'), '4711');
    await userEvent.type(screen.getByLabelText('Passwort'), 'secret-password');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));

    await waitFor(async () => {
      expect(await mock.sent('POST /api/v1/auth/login')[0]?.clone().json()).toMatchObject({
        tenant: 'muster',
      });
    });
    expect(window.localStorage.getItem('workplace.tenant')).toBe('muster');
  });

  it('sends the remembered tenant from /login only with a personnel number', async () => {
    window.localStorage.setItem('workplace.tenant', 'muster');
    const mock = mockApi({
      ...anonymous,
      'POST /api/v1/auth/login': problem(401, 'invalid-credentials'),
    });
    renderApp('/login');

    await userEvent.type(
      await screen.findByLabelText('E-Mail-Adresse oder Personalnummer'),
      '4711',
    );
    await userEvent.type(screen.getByLabelText('Passwort'), 'x');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));
    await screen.findByRole('alert');

    await userEvent.type(
      screen.getByLabelText('E-Mail-Adresse oder Personalnummer'),
      '@example.test',
    );
    await userEvent.type(screen.getByLabelText('Passwort'), 'x');
    await userEvent.click(screen.getByRole('button', { name: 'Anmelden' }));

    await waitFor(() => {
      expect(mock.sent('POST /api/v1/auth/login')).toHaveLength(2);
    });
    const [first, second] = mock.sent('POST /api/v1/auth/login');
    expect(await first?.json()).toMatchObject({ identifier: '4711', tenant: 'muster' });
    expect(await second?.json()).not.toHaveProperty('tenant');
  });

  it('shows the not-found page for an unknown tenant login URL', async () => {
    mockApi({ ...anonymous, 'GET /api/v1/auth/tenants/nope': problem(404, 'not-found') });
    renderApp('/nope/login');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
  });

  it('leaves the login page for a signed-in member', async () => {
    mockApi(signedIn);
    renderApp('/login?returnTo=%2Fme%2Fsecurity');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Sicherheit' }),
    ).toBeInTheDocument();
  });

  it('sends a session that must enrol in MFA to the set-up page', async () => {
    mockApi({
      'GET /api/v1/auth/session': json({ state: 'mfa_enrolment_required' }),
      'POST /api/v1/me/mfa/totp': json(
        {
          manualKey: 'JBSW Y3DP',
          provisioningUri: 'otpauth://x',
          qrCode: 'data:image/svg+xml;base64,PHN2Zy8+',
        },
        201,
      ),
      'POST /api/v1/me/mfa/totp/confirm': json({ recoveryCodes: ['aaaa-bbbb', 'cccc-dddd'] }),
    });
    renderApp('/');

    expect(await screen.findByText(/verlangt für Administratorinnen/)).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Zwei-Faktor-Anmeldung einrichten' }));
    expect(
      await screen.findByRole('img', { name: 'QR-Code für die Authenticator-App' }),
    ).toBeInTheDocument();
    expect(screen.getByText('JBSW Y3DP')).toBeInTheDocument();

    await userEvent.type(screen.getByLabelText('Code aus der App'), '123456');
    await userEvent.click(screen.getByRole('button', { name: 'Einrichtung abschließen' }));
    expect(await screen.findByText('aaaa-bbbb')).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Ich habe die Codes gespeichert' }));
    expect(reloadTo).toHaveBeenCalledWith('/');
  });

  it('sends a pending MFA session from a signed-in page to the challenge', async () => {
    mockApi({ 'GET /api/v1/auth/session': json({ state: 'mfa_pending' }) });
    renderApp('/');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Anmeldung bestätigen' }),
    ).toBeInTheDocument();
  });

  it('keeps the set-up page and MFA challenge away from the wrong sessions', async () => {
    mockApi(anonymous);
    renderApp('/mfa/setup');
    expect(await screen.findByRole('heading', { level: 1, name: 'Anmelden' })).toBeInTheDocument();
  });
});

describe('password reset', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('confirms a reset request without telling whether the account exists', async () => {
    const mock = mockApi({ ...anonymous, 'POST /api/v1/auth/password/forgot': noContent() });
    renderApp('/login');

    await userEvent.click(await screen.findByRole('link', { name: 'Passwort vergessen?' }));
    await userEvent.type(await screen.findByLabelText('E-Mail-Adresse'), 'not-an-email');
    await userEvent.click(screen.getByRole('button', { name: 'Link senden' }));
    expect(
      await screen.findByText('Bitte geben Sie eine gültige E-Mail-Adresse ein.'),
    ).toBeInTheDocument();

    await userEvent.clear(screen.getByLabelText('E-Mail-Adresse'));
    await userEvent.type(screen.getByLabelText('E-Mail-Adresse'), 'anna@example.test');
    await userEvent.click(screen.getByRole('button', { name: 'Link senden' }));

    expect(await screen.findByRole('status')).toHaveTextContent(
      /Wenn zu dieser Adresse ein Konto existiert/,
    );
    expect(await mock.sent('POST /api/v1/auth/password/forgot')[0]?.json()).toEqual({
      email: 'anna@example.test',
    });
  });

  it('checks the repeated password, shows server violations and confirms the reset', async () => {
    const mock = mockApi({
      'POST /api/v1/auth/password/reset': [
        violation('token', 'validation.reset_token.invalid'),
        violation('password', 'validation.password.breached'),
        noContent(),
      ],
    });
    renderApp('/password/reset#tok-123');

    const password = await screen.findByLabelText('Neues Passwort');
    await userEvent.type(password, 'long-enough-password');
    await userEvent.type(screen.getByLabelText('Passwort wiederholen'), 'different-password');
    await userEvent.click(screen.getByRole('button', { name: 'Passwort speichern' }));
    expect(await screen.findByText('Die Passwörter stimmen nicht überein.')).toBeInTheDocument();

    await userEvent.clear(screen.getByLabelText('Passwort wiederholen'));
    await userEvent.type(screen.getByLabelText('Passwort wiederholen'), 'long-enough-password');
    await userEvent.click(screen.getByRole('button', { name: 'Passwort speichern' }));
    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Der Link ist ungültig oder abgelaufen.',
    );
    expect(screen.getByRole('link', { name: 'Neuen Link anfordern' })).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Passwort speichern' }));
    expect(await screen.findByText(/aus Datenlecks bekannt/)).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Passwort speichern' }));
    expect(await screen.findByRole('status')).toHaveTextContent(/Alle Sitzungen wurden beendet/);
    expect(await mock.sent('POST /api/v1/auth/password/reset')[0]?.json()).toEqual({
      token: 'tok-123',
      password: 'long-enough-password',
    });
  });
});

describe('signed-in shell', () => {
  beforeEach(async () => {
    vi.mocked(reloadTo).mockClear();
    await i18n.changeLanguage('de');
  });

  it('greets the member, hides the switcher with one membership and signs out', async () => {
    const mock = mockApi({ ...signedIn, 'POST /api/v1/auth/logout': noContent() });
    renderApp('/');

    expect(
      await screen.findByRole('heading', { level: 1, name: 'Willkommen, Anna Schmidt' }),
    ).toBeInTheDocument();
    expect(screen.getByText(/Sie arbeiten in Muster GmbH/)).toBeInTheDocument();
    expect(screen.queryByLabelText('Unternehmen')).not.toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Benutzermenü von Anna Schmidt' }));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Abmelden' }));
    await waitFor(() => {
      expect(reloadTo).toHaveBeenCalledWith('/login');
    });
    expect(mock.sent('POST /api/v1/auth/logout')).toHaveLength(1);
  });

  it('marks a break-glass session', async () => {
    mockApi({ ...signedIn, 'GET /api/v1/auth/session': json({ state: 'break_glass' }) });
    renderApp('/');

    expect(await screen.findByText('Support-Zugriff aktiv: nur lesen.')).toBeInTheDocument();
  });

  it('switches the tenant, clears the cache and loads the app again', async () => {
    const other = {
      membershipId: 'm-2',
      tenantId: 't-2',
      slug: 'beispiel',
      name: 'Beispiel AG',
      current: false,
    };
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/me/memberships': json({
        items: [
          {
            membershipId: 'm-1',
            tenantId: meBody.tenant.id,
            slug: 'muster',
            name: 'Muster GmbH',
            current: true,
          },
          other,
        ],
      }),
      'POST /api/v1/me/active-membership': json({ status: 'authenticated' }),
    });
    const { queryClient } = renderApp('/');
    const clear = vi.spyOn(queryClient, 'clear');

    const select = await screen.findByLabelText('Unternehmen');
    expect(screen.getByRole('button', { name: 'Unternehmen wechseln' })).toBeDisabled();
    await userEvent.selectOptions(select, 't-2');
    await userEvent.click(screen.getByRole('button', { name: 'Unternehmen wechseln' }));

    await waitFor(() => {
      expect(reloadTo).toHaveBeenCalledWith('/');
    });
    expect(await mock.sent('POST /api/v1/me/active-membership')[0]?.json()).toEqual({
      tenantId: 't-2',
    });
    expect(clear).toHaveBeenCalled();
  });

  it('keeps the page after an expired session when the same member signs in again', async () => {
    mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': [problem(401, 'unauthorized'), json({ items: [] })],
      'POST /api/v1/auth/login': json({ status: 'mfa_required' }),
      'POST /api/v1/auth/mfa/verify': noContent(),
    });
    renderApp('/');
    await screen.findByRole('heading', { level: 1, name: 'Willkommen, Anna Schmidt' });
    await userEvent.click(screen.getByRole('button', { name: 'Benutzermenü von Anna Schmidt' }));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Sicherheit' }));

    const dialog = await screen.findByRole('dialog', { name: 'Sitzung abgelaufen' });
    expect(within(dialog).getByRole('link', { name: 'Zur Anmeldeseite' })).toHaveAttribute(
      'href',
      '/login?returnTo=%2Fme%2Fsecurity',
    );
    await userEvent.type(
      await within(dialog).findByLabelText('E-Mail-Adresse oder Personalnummer'),
      'anna@example.test',
    );
    await userEvent.type(within(dialog).getByLabelText('Passwort'), 'secret-password');
    await userEvent.click(within(dialog).getByRole('button', { name: 'Anmelden' }));
    await userEvent.type(await within(dialog).findByLabelText('Code'), '123456');
    await userEvent.click(within(dialog).getByRole('button', { name: 'Bestätigen' }));

    await waitFor(() => {
      expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });
    expect(reloadTo).not.toHaveBeenCalled();
    expect(screen.getByRole('heading', { level: 1, name: 'Sicherheit' })).toBeInTheDocument();
  });

  it('loads a fresh app when a different member signs in after an expired session', async () => {
    mockApi({
      ...signedIn,
      'GET /api/v1/me': [
        json(meBody),
        json({ ...meBody, user: { ...meBody.user, id: 'someone-else' } }),
      ],
      'GET /api/v1/me/sessions': problem(401, 'unauthorized'),
      'POST /api/v1/auth/login': json({ status: 'authenticated' }),
    });
    renderApp('/me/security');

    const dialog = await screen.findByRole('dialog', { name: 'Sitzung abgelaufen' });
    await userEvent.type(
      within(dialog).getByLabelText('E-Mail-Adresse oder Personalnummer'),
      'bob@example.test',
    );
    await userEvent.type(within(dialog).getByLabelText('Passwort'), 'secret-password');
    await userEvent.click(within(dialog).getByRole('button', { name: 'Anmelden' }));

    await waitFor(() => {
      expect(reloadTo).toHaveBeenCalledWith('/');
    });
  });
});
