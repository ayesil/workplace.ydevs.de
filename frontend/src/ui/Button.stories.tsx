import type { Meta, StoryObj } from '@storybook/react-vite';
import { Plus, Settings, Sparkles, Trash2 } from 'lucide-react';
import { expect, fn, userEvent, within } from 'storybook/test';
import { Button, IconButton, SplitButton } from './Button';
import { Stack } from './Layout';
import { ExternalAnchor } from './Link';

const meta = {
  title: 'UI/Button',
  component: Button,
  tags: ['autodocs'],
  args: { children: 'Ankündigung veröffentlichen', onClick: fn() },
  parameters: {
    docs: {
      description: {
        component: [
          'Variants: **primary** (one per view), **secondary**, **ghost** (low emphasis), **danger** (destructive), **ai** (AI actions only, G25).',
          'Sizes s/m/l; touch targets stay ≥ 44 px on mobile through the control height and padding.',
          '`loading` keeps the width, blocks clicks and announces "busy".',
          '',
          '**Content:** a verb that names the outcome ("Urlaub beantragen"), not "OK".',
          "**Do:** one primary button per view. **Don't:** use the AI variant for non-AI actions.",
          '**Keyboard:** Tab focuses, Enter and Space activate. `IconButton` always has a label; it is also the tooltip.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta<typeof Button>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Primary: Story = {
  args: { variant: 'primary' },
  play: async ({ canvasElement, args }) => {
    await userEvent.click(
      within(canvasElement).getByRole('button', { name: 'Ankündigung veröffentlichen' }),
    );
    await expect(args.onClick).toHaveBeenCalled();
  },
};

export const Variants: Story = {
  render: (args) => (
    <Stack direction="row">
      <Button {...args} variant="primary" icon={Plus}>
        Erstellen
      </Button>
      <Button {...args} variant="secondary">
        Abbrechen
      </Button>
      <Button {...args} variant="ghost">
        Später
      </Button>
      <Button {...args} variant="danger" icon={Trash2}>
        Löschen
      </Button>
      <Button {...args} variant="ai" icon={Sparkles}>
        Zusammenfassen
      </Button>
      <Button {...args} disabled>
        Deaktiviert
      </Button>
    </Stack>
  ),
};

export const Sizes: Story = {
  render: (args) => (
    <Stack direction="row" align="center">
      <Button {...args} size="s">
        Klein
      </Button>
      <Button {...args} size="m">
        Mittel
      </Button>
      <Button {...args} size="l">
        Groß
      </Button>
    </Stack>
  ),
};

export const Loading: Story = {
  args: { variant: 'primary', loading: true },
  play: async ({ canvasElement, args }) => {
    const button = within(canvasElement).getByRole('button');
    await expect(button).toHaveAttribute('aria-busy', 'true');
    await userEvent.click(button);
    await expect(args.onClick).not.toHaveBeenCalled();
  },
};

export const Others: Story = {
  render: () => (
    <Stack direction="row" align="center">
      <IconButton icon={Settings} label="Einstellungen" />
      <SplitButton
        label="Speichern"
        onClick={() => undefined}
        items={[
          { label: 'Speichern und schließen', onSelect: () => undefined },
          { label: 'Als Entwurf speichern', onSelect: () => undefined },
        ]}
      />
      <ExternalAnchor href="https://example.org">Hilfe-Center</ExternalAnchor>
    </Stack>
  ),
};
