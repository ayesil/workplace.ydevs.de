import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { i18n } from '@/lib/i18n/i18n';
import { json, meBody, mockApi, problem, signedIn } from '@/test/api';
import { renderApp } from '@/test/renderApp';

const admin = {
  ...signedIn,
  'GET /api/v1/me': () =>
    json({ ...meBody, permissions: [...meBody.permissions, 'tenant.branding.manage'] }),
};

describe('branding page', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('is not found without the permission', async () => {
    mockApi(signedIn);
    renderApp('/admin/branding');
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
  });

  it('checks contrast live, offers the suggestion and saves', async () => {
    const mock = mockApi({
      ...admin,
      'PUT /api/v1/tenant/branding': [
        problem(422, 'accent-contrast-insufficient', { suggestion: '#147FA0' }),
        json({ preset: 'warm-sage', accentColour: '#147FA0', logoUrl: null }),
      ],
    });
    renderApp('/admin/branding');
    expect(
      await screen.findByRole('heading', { level: 1, name: 'Erscheinungsbild' }),
    ).toBeInTheDocument();
    await userEvent.click(screen.getByRole('radio', { name: 'Warmes Salbei' }));
    await userEvent.click(screen.getByRole('switch', { name: 'Eigene Akzentfarbe verwenden' }));
    const field = screen.getByRole('textbox', { name: 'Akzentfarbe' });
    await userEvent.clear(field);
    await userEvent.type(field, '#7FDBFF');
    expect(screen.getByText(/Zu hell: Kontrast nur 1,6 : 1/)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Erscheinungsbild speichern' })).toBeDisabled();
    await userEvent.click(screen.getByRole('button', { name: 'Vorschlag übernehmen' }));
    expect(field).toHaveValue('#147FA0');
    expect(screen.getByText(/Gut lesbar/)).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Erscheinungsbild speichern' }));
    expect(await screen.findByText('Vorschlag: #147FA0')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Vorschlag übernehmen' }));
    await userEvent.click(screen.getByRole('button', { name: 'Erscheinungsbild speichern' }));
    expect(await screen.findByText('Erscheinungsbild gespeichert.')).toBeInTheDocument();
    await waitFor(() => {
      expect(mock.sent('PUT /api/v1/tenant/branding')).toHaveLength(2);
    });
    expect(await mock.sent('PUT /api/v1/tenant/branding')[1]?.json()).toEqual({
      preset: 'warm-sage',
      accentColour: '#147FA0',
    });
  });

  it('uploads and removes the logo', async () => {
    const mock = mockApi({
      ...admin,
      'POST /api/v1/tenant/branding/logo': json({
        preset: 'calm-teal',
        accentColour: null,
        logoUrl: '/api/v1/tenant/branding/logo?v=abc',
      }),
      'DELETE /api/v1/tenant/branding/logo': json({
        preset: 'calm-teal',
        accentColour: null,
        logoUrl: null,
      }),
    });
    renderApp('/admin/branding');
    const input = await screen.findByLabelText('Logo-Datei');
    await userEvent.upload(input, new File(['<svg/>'], 'logo.svg', { type: 'image/svg+xml' }));
    await userEvent.click(screen.getByRole('button', { name: 'Logo hochladen' }));
    expect(await screen.findByText('Logo gespeichert.')).toBeInTheDocument();
    expect(mock.sent('POST /api/v1/tenant/branding/logo')[0]?.headers.get('content-type')).toMatch(
      /multipart\/form-data/,
    );
    expect(screen.getAllByRole('img', { name: 'Logo von Muster GmbH' }).length).toBeGreaterThan(0);

    await userEvent.click(screen.getByRole('button', { name: 'Logo entfernen' }));
    expect(await screen.findByText('Logo entfernt.')).toBeInTheDocument();
  });
});
