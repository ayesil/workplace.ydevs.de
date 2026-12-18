import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { i18n } from '@/lib/i18n/i18n';
import { json, mockApi, noContent, problem, signedIn } from '@/test/api';
import { renderApp } from '@/test/renderApp';

const sessions = {
  items: [
    {
      id: 's-1',
      device: 'Firefox auf Linux',
      current: true,
      lastSeenAt: '2026-05-01T10:00:00+00:00',
      network: '192.0.2.0/24',
    },
    {
      id: 's-2',
      device: 'Safari auf iOS',
      current: false,
      lastSeenAt: '2026-04-30T08:00:00+00:00',
      network: null,
    },
  ],
};

const mfaOff = json({ enabled: false, recoveryCodesLeft: 0 });
const mfaOn = json({ enabled: true, recoveryCodesLeft: 7 });
const reauthRequired = () => problem(403, 'reauthentication-required');

async function confirmPassword() {
  const dialog = await screen.findByRole('dialog', { name: 'Passwort bestätigen' });
  await userEvent.type(within(dialog).getByLabelText('Passwort'), 'secret-password');
  await userEvent.click(within(dialog).getByRole('button', { name: 'Bestätigen' }));
}

describe('security page', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('lists the sessions and signs out one device after confirmation', async () => {
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': json(sessions),
      'GET /api/v1/me/mfa': mfaOff,
      'DELETE /api/v1/me/sessions/s-2': noContent(),
    });
    renderApp('/me/security');

    expect(await screen.findByText('Firefox auf Linux')).toBeInTheDocument();
    expect(screen.getByText('Dieses Gerät')).toBeInTheDocument();
    expect(screen.getByText('Netzwerk: 192.0.2.0/24')).toBeInTheDocument();

    const list = within(screen.getByRole('region', { name: 'Angemeldete Geräte' })).getByRole(
      'list',
    );
    await userEvent.click(within(list).getByRole('button', { name: 'Abmelden' }));
    const dialog = await screen.findByRole('alertdialog', {
      name: 'Safari auf iOS wirklich abmelden?',
    });
    await userEvent.click(within(dialog).getByRole('button', { name: 'Abbrechen' }));
    expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument();

    await userEvent.click(within(list).getByRole('button', { name: 'Abmelden' }));
    await userEvent.click(
      within(
        await screen.findByRole('alertdialog', { name: 'Safari auf iOS wirklich abmelden?' }),
      ).getByRole('button', {
        name: 'Abmelden',
      }),
    );

    expect(await screen.findByText('Das Gerät ist abgemeldet.')).toBeInTheDocument();
    expect(mock.sent('DELETE /api/v1/me/sessions/s-2')).toHaveLength(1);
  });

  it('signs out all other devices', async () => {
    mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': [json(sessions), json({ items: [sessions.items[0]] })],
      'GET /api/v1/me/mfa': mfaOff,
      'DELETE /api/v1/me/sessions': json({ revoked: 1 }),
    });
    renderApp('/me/security');

    await userEvent.click(
      await screen.findByRole('button', { name: 'Alle anderen Geräte abmelden' }),
    );
    const dialog = await screen.findByRole('alertdialog', {
      name: 'Alle anderen Geräte wirklich abmelden?',
    });
    await userEvent.click(
      within(dialog).getByRole('button', { name: 'Alle anderen Geräte abmelden' }),
    );

    expect(await screen.findByText('Beendete Sitzungen: 1')).toBeInTheDocument();
    expect(
      await screen.findByText('Sie sind nur auf diesem Gerät angemeldet.'),
    ).toBeInTheDocument();
  });

  it('offers a retry when the sessions cannot be loaded', async () => {
    mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': [problem(500, 'internal-error'), json(sessions)],
      'GET /api/v1/me/mfa': problem(500, 'internal-error'),
    });
    renderApp('/me/security');

    await userEvent.click(await screen.findByRole('button', { name: 'Erneut versuchen' }));
    expect(await screen.findByText('Safari auf iOS')).toBeInTheDocument();
  });

  it('changes the password after the password is confirmed again', async () => {
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': json(sessions),
      'GET /api/v1/me/mfa': mfaOff,
      'POST /api/v1/me/password': [reauthRequired(), noContent()],
      'POST /api/v1/auth/reauthenticate': [problem(401, 'invalid-credentials'), noContent()],
    });
    renderApp('/me/security');

    await userEvent.type(await screen.findByLabelText('Neues Passwort'), 'short');
    await userEvent.type(screen.getByLabelText('Neues Passwort wiederholen'), 'short');
    await userEvent.click(screen.getByRole('button', { name: 'Passwort ändern' }));
    expect(
      await screen.findByText('Das Passwort braucht mindestens 12 Zeichen.'),
    ).toBeInTheDocument();

    await userEvent.clear(screen.getByLabelText('Neues Passwort'));
    await userEvent.type(screen.getByLabelText('Neues Passwort'), 'a-long-new-password');
    await userEvent.clear(screen.getByLabelText('Neues Passwort wiederholen'));
    await userEvent.type(
      screen.getByLabelText('Neues Passwort wiederholen'),
      'a-long-new-password',
    );
    await userEvent.click(screen.getByRole('button', { name: 'Passwort ändern' }));

    await confirmPassword();
    expect(await screen.findByText('Die Anmeldedaten sind nicht korrekt.')).toBeInTheDocument();
    await userEvent.click(
      within(screen.getByRole('dialog')).getByRole('button', { name: 'Bestätigen' }),
    );

    expect(await screen.findByText(/Andere Sitzungen wurden beendet/)).toBeInTheDocument();
    expect(mock.sent('POST /api/v1/me/password')).toHaveLength(2);
    expect(screen.queryByText('Bitte bestätigen Sie zuerst Ihr Passwort.')).not.toBeInTheDocument();
  });

  it('enables MFA, shows the recovery codes once and lets the user copy them', async () => {
    const writeText = vi.fn<(text: string) => Promise<void>>(async () => undefined);
    Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true });
    mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': json(sessions),
      'GET /api/v1/me/mfa': [mfaOff, mfaOn],
      'POST /api/v1/me/mfa/totp': json(
        {
          manualKey: 'JBSW Y3DP',
          provisioningUri: 'otpauth://x',
          qrCode: 'data:image/svg+xml;base64,PHN2Zy8+',
        },
        201,
      ),
      'POST /api/v1/me/mfa/totp/confirm': [
        problem(422, 'mfa-invalid-code'),
        json({ recoveryCodes: ['aaaa-bbbb'] }),
      ],
    });
    renderApp('/me/security');

    expect(await screen.findByText(/Nicht aktiv/)).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Zwei-Faktor-Anmeldung einrichten' }));
    await userEvent.type(await screen.findByLabelText('Code aus der App'), '111111');
    await userEvent.click(screen.getByRole('button', { name: 'Einrichtung abschließen' }));
    expect(await screen.findByText('Der Code ist nicht gültig.')).toBeInTheDocument();

    await userEvent.type(screen.getByLabelText('Code aus der App'), '222222');
    await userEvent.click(screen.getByRole('button', { name: 'Einrichtung abschließen' }));

    expect(await screen.findByText('aaaa-bbbb')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Als Textdatei herunterladen' })).toHaveAttribute(
      'download',
      'workplace-recovery-codes.txt',
    );
    await userEvent.click(screen.getByRole('button', { name: 'Codes kopieren' }));
    expect(writeText).toHaveBeenCalledWith('aaaa-bbbb');
    expect(await screen.findByText('Die Codes sind in der Zwischenablage.')).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Ich habe die Codes gespeichert' }));
    expect(await screen.findByText('Verbleibende Wiederherstellungscodes: 7')).toBeInTheDocument();
  });

  it('regenerates recovery codes and disables MFA with re-authentication', async () => {
    const mock = mockApi({
      ...signedIn,
      'GET /api/v1/me/sessions': json(sessions),
      'GET /api/v1/me/mfa': [mfaOn, mfaOn, mfaOff],
      'POST /api/v1/me/mfa/recovery-codes': [
        reauthRequired(),
        json({ recoveryCodes: ['new1-code', 'new2-code'] }),
      ],
      'POST /api/v1/auth/reauthenticate': noContent(),
      'DELETE /api/v1/me/mfa/totp': [problem(409, 'mfa-already-enabled'), noContent()],
    });
    renderApp('/me/security');

    await userEvent.click(
      await screen.findByRole('button', { name: 'Neue Wiederherstellungscodes erzeugen' }),
    );
    await confirmPassword();
    expect(await screen.findByText('new2-code')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Ich habe die Codes gespeichert' }));

    await userEvent.click(
      await screen.findByRole('button', { name: 'Zwei-Faktor-Anmeldung deaktivieren' }),
    );
    expect(
      await screen.findByText('Die Zwei-Faktor-Anmeldung ist bereits aktiv.'),
    ).toBeInTheDocument();
    await userEvent.click(
      screen.getByRole('button', { name: 'Zwei-Faktor-Anmeldung deaktivieren' }),
    );

    expect(
      await screen.findByText('Die Zwei-Faktor-Anmeldung ist deaktiviert.'),
    ).toBeInTheDocument();
    await waitFor(() => {
      expect(mock.sent('DELETE /api/v1/me/mfa/totp')).toHaveLength(2);
    });
  });
});
