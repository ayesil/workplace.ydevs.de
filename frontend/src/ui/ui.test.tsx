import { act, render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { Settings } from 'lucide-react';
import { useState } from 'react';
import { I18nextProvider } from 'react-i18next';
import { i18n } from '@/lib/i18n/i18n';
import { Button, IconButton } from './Button';
import { Checkbox, RadioGroup, Switch } from './Choice';
import { Combobox, MultiSelect } from './Combobox';
import { Avatar, AvatarGroup } from './Data';
import { ConfirmDialog, Dialog } from './Dialog';
import { ErrorState, InlineAlert } from './Feedback';
import { OtpField, PasswordField, TextField } from './Field';
import { initials } from './initials';
import { RelativeTime } from './RelativeTime';
import { DropdownMenu } from './Menu';
import { Pagination, SegmentedControl, Stepper, Tabs } from './Navigation';
import { ToastProvider } from './Toast';
import { toast } from './toastStore';

const OPTIONS = [
  { value: 'production', label: 'Produktion' },
  { value: 'logistics', label: 'Logistik' },
  { value: 'sales', label: 'Vertrieb' },
];

function Multi() {
  const [values, setValues] = useState<string[]>(['sales']);

  return <MultiSelect label="Zielgruppe" values={values} onChange={setValues} options={OPTIONS} />;
}

function DialogDemo() {
  const [open, setOpen] = useState(false);

  return (
    <>
      <Button
        onClick={() => {
          setOpen(true);
        }}
      >
        Öffnen
      </Button>
      <Dialog
        open={open}
        title="Umbenennen"
        onClose={() => {
          setOpen(false);
        }}
      >
        <TextField label="Name" />
      </Dialog>
    </>
  );
}

const renderUi = (node: React.ReactNode) =>
  render(<I18nextProvider i18n={i18n}>{node}</I18nextProvider>);

describe('ui components', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('de');
  });

  it('blocks clicks and announces busy while a button loads', async () => {
    const onClick = vi.fn<() => void>();
    const { rerender } = renderUi(
      <Button loading onClick={onClick}>
        Speichern
      </Button>,
    );
    const button = screen.getByRole('button', { name: /Speichern/ });
    await userEvent.click(button);
    expect(onClick).not.toHaveBeenCalled();
    expect(button).toHaveAttribute('aria-busy', 'true');
    expect(screen.getByText('Bitte warten …')).toBeInTheDocument();

    rerender(
      <I18nextProvider i18n={i18n}>
        <Button onClick={onClick}>Speichern</Button>
      </I18nextProvider>,
    );
    screen.getByRole('button', { name: 'Speichern' }).focus();
    await userEvent.keyboard('{Enter}');
    expect(onClick).toHaveBeenCalledTimes(1);
  });

  it('names icon buttons by their label', () => {
    renderUi(<IconButton icon={Settings} label="Einstellungen" />);
    expect(screen.getByRole('button', { name: 'Einstellungen' })).toBeInTheDocument();
  });

  it('links hint and error to the input', () => {
    renderUi(
      <TextField label="E-Mail" hint="Für den Bestätigungslink" error="Bitte prüfen" required />,
    );
    const input = screen.getByRole('textbox', { name: /E-Mail/ });
    expect(input).toHaveAccessibleDescription('Für den Bestätigungslink Bitte prüfen');
    expect(input).toHaveAttribute('aria-invalid', 'true');
    expect(input).toBeRequired();
  });

  it('shows and hides the password', async () => {
    renderUi(<PasswordField label="Passwort" />);
    const input = screen.getByLabelText('Passwort');
    expect(input).toHaveAttribute('type', 'password');
    await userEvent.click(screen.getByRole('button', { name: 'Passwort anzeigen' }));
    expect(input).toHaveAttribute('type', 'text');
    expect(screen.getByRole('button', { name: 'Passwort verbergen' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
  });

  it('fills the code boxes by typing and by paste, and goes back with Backspace', async () => {
    const complete = vi.fn<(value: string) => void>();
    function Otp() {
      const [value, setValue] = useState('');

      return <OtpField label="Code" value={value} onChange={setValue} onComplete={complete} />;
    }
    renderUi(<Otp />);
    const first = screen.getByRole('textbox', { name: 'Ziffer 1 von 6' });
    await userEvent.click(first);
    await userEvent.keyboard('12');
    expect(screen.getByRole('textbox', { name: 'Ziffer 3 von 6' })).toHaveFocus();
    await userEvent.keyboard('{Backspace}');
    expect(screen.getByRole('textbox', { name: 'Ziffer 2 von 6' })).toHaveFocus();

    await userEvent.click(first);
    await userEvent.paste('654 321');
    expect(complete).toHaveBeenCalledWith('654321');
    expect(screen.getByRole('textbox', { name: 'Ziffer 6 von 6' })).toHaveValue('1');
  });

  it('filters the combobox and picks with the keyboard', async () => {
    const onChange = vi.fn<(value: string) => void>();
    renderUi(
      <Combobox label="Abteilung" value={undefined} onChange={onChange} options={OPTIONS} />,
    );
    const input = screen.getByRole('combobox', { name: 'Abteilung' });
    await userEvent.click(input);
    await userEvent.keyboard('ver');
    expect(screen.getAllByRole('option')).toHaveLength(1);
    await userEvent.keyboard('{Enter}');
    expect(onChange).toHaveBeenCalledWith('sales');

    await userEvent.clear(input);
    await userEvent.keyboard('xyz');
    expect(screen.getByText('Keine Treffer')).toBeInTheDocument();
    await userEvent.keyboard('{Escape}');
    expect(input).toHaveAttribute('aria-expanded', 'false');
  });

  it('adds and removes values in the multi-select', async () => {
    renderUi(<Multi />);
    await userEvent.click(screen.getByRole('combobox', { name: 'Zielgruppe' }));
    await userEvent.keyboard('{ArrowDown}{Enter}');
    expect(screen.getByRole('list', { name: '2 ausgewählt' })).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Vertrieb entfernen' }));
    expect(screen.getByRole('list', { name: '1 ausgewählt' })).toBeInTheDocument();
  });

  it('toggles checkbox and switch with Space and moves radios with arrows', async () => {
    const onCheck = vi.fn<(checked: boolean) => void>();
    const onSwitch = vi.fn<(checked: boolean) => void>();
    const onRadio = vi.fn<(value: string) => void>();
    renderUi(
      <>
        <Checkbox label="Gelesen" checked={false} onChange={onCheck} />
        <Switch label="Kompakt" checked={false} onChange={onSwitch} />
        <RadioGroup
          legend="Intervall"
          value="a"
          onChange={onRadio}
          options={[
            { value: 'a', label: 'A' },
            { value: 'b', label: 'B' },
          ]}
        />
      </>,
    );
    screen.getByRole('checkbox', { name: 'Gelesen' }).focus();
    await userEvent.keyboard(' ');
    expect(onCheck).toHaveBeenCalledWith(true);
    screen.getByRole('switch', { name: 'Kompakt' }).focus();
    await userEvent.keyboard(' ');
    expect(onSwitch).toHaveBeenCalledWith(true);
    screen.getByRole('radio', { name: 'A' }).focus();
    await userEvent.keyboard('{ArrowDown}');
    expect(screen.getByRole('radio', { name: 'B' })).toHaveFocus();
    await userEvent.keyboard(' ');
    expect(onRadio).toHaveBeenCalledWith('b');
  });

  it('closes the dialog with Escape and returns focus to the opener', async () => {
    renderUi(<DialogDemo />);
    const opener = screen.getByRole('button', { name: 'Öffnen' });
    await userEvent.click(opener);
    expect(await screen.findByRole('dialog', { name: 'Umbenennen' })).toBeInTheDocument();
    await userEvent.keyboard('{Escape}');
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    await waitFor(() => {
      expect(opener).toHaveFocus();
    });
  });

  it('requires the typed word before a destructive confirmation', async () => {
    const onConfirm = vi.fn<() => void>();
    renderUi(
      <ConfirmDialog
        open
        tone="danger"
        title="Löschen?"
        description="Nicht rückgängig."
        confirmLabel="Löschen"
        cancelLabel="Abbrechen"
        typedConfirmation="LÖSCHEN"
        onConfirm={onConfirm}
        onCancel={() => undefined}
      />,
    );
    const dialog = screen.getByRole('alertdialog', { name: 'Löschen?' });
    const confirm = within(dialog).getByRole('button', { name: 'Löschen' });
    expect(confirm).toBeDisabled();
    await userEvent.type(within(dialog).getByRole('textbox'), 'LÖSCHEN');
    await userEvent.click(confirm);
    expect(onConfirm).toHaveBeenCalled();
  });

  it('opens a menu from the keyboard and runs an action', async () => {
    const onSelect = vi.fn<() => void>();
    renderUi(
      <DropdownMenu
        trigger={<Button>Aktionen</Button>}
        items={[{ label: 'Bearbeiten', onSelect }]}
      />,
    );
    screen.getByRole('button', { name: 'Aktionen' }).focus();
    await userEvent.keyboard('{Enter}');
    expect(await screen.findByRole('menuitem', { name: 'Bearbeiten' })).toBeInTheDocument();
    await userEvent.keyboard('{Enter}');
    expect(onSelect).toHaveBeenCalled();
  });

  it('keeps at most three toasts', async () => {
    renderUi(<ToastProvider>{null}</ToastProvider>);
    act(() => {
      for (const title of ['Eins', 'Zwei', 'Drei', 'Vier']) {
        toast({ tone: 'info', title });
      }
    });
    expect(await screen.findByText('Vier')).toBeInTheDocument();
    expect(screen.queryByText('Eins')).not.toBeInTheDocument();
  });

  it('moves tabs and segments with arrow keys', async () => {
    const onMode = vi.fn<(value: string) => void>();
    renderUi(
      <>
        <Tabs
          label="Ansicht"
          items={[
            { value: 'a', label: 'Erster', content: 'Inhalt A' },
            { value: 'b', label: 'Zweiter', content: 'Inhalt B' },
          ]}
        />
        <SegmentedControl
          label="Modus"
          value="list"
          onChange={onMode}
          options={[
            { value: 'list', label: 'Liste' },
            { value: 'board', label: 'Board' },
          ]}
        />
      </>,
    );
    screen.getByRole('tab', { name: 'Erster' }).focus();
    await userEvent.keyboard('{ArrowRight}');
    expect(screen.getByRole('tab', { name: 'Zweiter' })).toHaveAttribute('aria-selected', 'true');
    expect(screen.getByText('Inhalt B')).toBeVisible();
    await userEvent.click(screen.getByRole('radio', { name: 'Board' }));
    expect(onMode).toHaveBeenCalledWith('board');
  });

  it('paginates and describes the steps', async () => {
    const onPage = vi.fn<(page: number) => void>();
    renderUi(
      <>
        <Pagination page={1} pageCount={9} onChange={onPage} />
        <Stepper steps={['Konto', 'Profil', 'Fertig']} current={1} />
      </>,
    );
    expect(screen.getByRole('button', { name: 'Vorherige Seite' })).toBeDisabled();
    expect(screen.getByRole('button', { name: 'Seite 1' })).toHaveAttribute('aria-current', 'page');
    await userEvent.click(screen.getByRole('button', { name: 'Seite 9' }));
    expect(onPage).toHaveBeenCalledWith(9);
    expect(screen.getByText(/Schritt 2 von 3: Profil/)).toBeInTheDocument();
  });

  it('shows initials, refuses external pictures and names avatar groups', () => {
    expect(initials('Mehmet Yılmaz')).toBe('MY');
    expect(initials('  Anna  ')).toBe('A');
    renderUi(
      <>
        <Avatar name="Anna Schmidt" src="https://tracker.example/a.png" />
        <AvatarGroup
          names={['Anna Schmidt', 'Jonas Becker']}
          max={1}
          label="Teilnehmende: Anna Schmidt, Jonas Becker"
        />
      </>,
    );
    expect(screen.queryByRole('img')).not.toBeInTheDocument();
    expect(screen.getByText('Anna Schmidt')).toBeInTheDocument();
    expect(screen.getByText('Teilnehmende: Anna Schmidt, Jonas Becker')).toBeInTheDocument();
    expect(screen.getByText('+1')).toBeInTheDocument();
  });

  it('offers retry and the request ID in the error state', async () => {
    const onRetry = vi.fn<() => void>();
    renderUi(
      <>
        <ErrorState onRetry={onRetry} requestId="REQ-1" />
        <InlineAlert tone="success" onDismiss={() => undefined}>
          Gespeichert
        </InlineAlert>
      </>,
    );
    expect(screen.getByText('Vorgangsnummer für den Support: REQ-1')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Erneut versuchen' }));
    expect(onRetry).toHaveBeenCalled();
    expect(screen.getByRole('status')).toHaveTextContent('Gespeichert');
  });
  it('shows relative time with the exact time for keyboard and screen readers', async () => {
    renderUi(<RelativeTime value="2027-03-04T09:55:00Z" now={new Date('2027-03-04T10:00:00Z')} />);
    const time = screen.getByText('vor 5 Minuten');
    expect(time).toHaveAttribute('datetime', '2027-03-04T09:55:00.000Z');
    expect(time.getAttribute('aria-label')).toMatch(/^vor 5 Minuten \(04\.03\.2027/);
    await userEvent.tab();
    expect(time).toHaveFocus();
    expect((await screen.findAllByText(/04\.03\.2027/)).length).toBeGreaterThan(0);
  });
});
