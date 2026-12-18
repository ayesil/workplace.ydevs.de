import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { DEPARTMENTS } from '@/storybook/fixtures';
import { Checkbox, RadioGroup, Switch } from './Choice';
import { Combobox, MultiSelect } from './Combobox';
import { FileField, OtpField, PasswordField, TextArea, TextField } from './Field';
import { Stack } from './Layout';
import { Select } from './Select';

const meta = {
  title: 'UI/Inputs',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          'Every input sits in the shared field anatomy: label, optional hint, error with icon, required marker; hint and error are linked with `aria-describedby`.',
          '**FileField:** the button and the chosen file name are in the UI language; the native input stays keyboard-focusable.',
          '**PasswordField:** show/hide toggle, no composition rules. **OtpField:** six boxes, paste fills all, Backspace goes back, `autocomplete="one-time-code"`.',
          '**Select** for short lists, **Combobox** to search long lists, **MultiSelect** for several values (chips can be removed).',
          '**Checkbox** in forms that are saved later; **Switch** for settings that apply at once.',
          '',
          '**Content:** labels are nouns ("E-Mail-Adresse"); errors say what to do.',
          '**Keyboard:** Tab between fields. Select: Space/Enter opens, arrows move, type-ahead. Combobox: type to filter, arrows move, Enter picks, Escape closes. Radio: arrows move and select. Checkbox/Switch: Space toggles.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const TextFields: Story = {
  render: () => (
    <Stack>
      <TextField label="Vorname" required />
      <TextField
        label="E-Mail-Adresse"
        hint="Wir senden Ihnen einen Bestätigungslink."
        type="email"
      />
      <TextField label="Personalnummer" error="Bitte geben Sie Ihre Personalnummer ein." />
      <TextArea label="Nachricht" />
      <FileField label="Anhang" hint="PDF oder Bild, höchstens 25 MB." />
      <TextField label="Deaktiviert" disabled defaultValue="Nicht änderbar" />
    </Stack>
  ),
};

export const Password: Story = {
  render: () => (
    <PasswordField
      label="Passwort"
      hint="Mindestens 12 Zeichen. Ein langer Satz ist leicht zu merken."
    />
  ),
};

function OtpDemo() {
  const [value, setValue] = useState('');

  return <OtpField label="Code aus der App" value={value} onChange={setValue} />;
}

export const Otp: Story = { render: () => <OtpDemo /> };

function Choices() {
  const [department, setDepartment] = useState<string | undefined>();
  const [search, setSearch] = useState<string | undefined>('logistics');
  const [many, setMany] = useState<string[]>(['sales']);
  const [checked, setChecked] = useState(true);
  const [radio, setRadio] = useState('weekly');
  const [on, setOn] = useState(false);
  const options = [...DEPARTMENTS];

  return (
    <Stack>
      <Select label="Abteilung" value={department} onChange={setDepartment} options={options} />
      <Combobox label="Abteilung suchen" value={search} onChange={setSearch} options={options} />
      <MultiSelect label="Zielgruppe" values={many} onChange={setMany} options={options} />
      <Checkbox label="Ich habe die Unterweisung gelesen" checked={checked} onChange={setChecked} />
      <RadioGroup
        legend="Zusammenfassung per E-Mail"
        value={radio}
        onChange={setRadio}
        options={[
          { value: 'daily', label: 'Täglich' },
          { value: 'weekly', label: 'Wöchentlich', hint: 'Montags um 8 Uhr' },
          { value: 'never', label: 'Nie' },
        ]}
      />
      <Switch label="Kompakte Darstellung" checked={on} onChange={setOn} />
    </Stack>
  );
}

export const Selection: Story = { render: () => <Choices /> };
