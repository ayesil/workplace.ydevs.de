import type { Meta, StoryObj } from '@storybook/react-vite';
import { Ellipsis, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button, IconButton } from './Button';
import { Card } from './Data';
import { ConfirmDialog, Dialog, Drawer } from './Dialog';
import { TextField } from './Field';
import { Stack } from './Layout';
import { ContextMenu, DropdownMenu } from './Menu';
import { Popover, Tooltip } from './Popover';
import { Text } from './Typography';

const meta = {
  title: 'UI/Overlays',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          'Built on Radix primitives: focus trap, inert background, Escape closes, focus returns to the trigger.',
          '**Dialog** for short tasks; **ConfirmDialog** only where undo is impossible (danger variant can require typing a word); **Drawer** for navigation and side tasks.',
          '**Popover** for small non-modal panels; **Tooltip** for short hints, never for essential information.',
          '**DropdownMenu / ContextMenu** for actions on an object.',
          '',
          '**Keyboard:** Escape closes. Menus: arrows move, Enter selects, type-ahead jumps; Shift+F10 opens the context menu.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

function DialogDemo() {
  const [open, setOpen] = useState(false);
  const [confirm, setConfirm] = useState(false);
  const [drawer, setDrawer] = useState(false);

  return (
    <Stack direction="row">
      <Button
        onClick={() => {
          setOpen(true);
        }}
      >
        Dialog öffnen
      </Button>
      <Button
        variant="danger"
        onClick={() => {
          setConfirm(true);
        }}
      >
        Team löschen
      </Button>
      <Button
        onClick={() => {
          setDrawer(true);
        }}
      >
        Drawer öffnen
      </Button>
      <Dialog
        open={open}
        title="Team umbenennen"
        onClose={() => {
          setOpen(false);
        }}
        footer={
          <>
            <Button
              onClick={() => {
                setOpen(false);
              }}
            >
              Abbrechen
            </Button>
            <Button
              variant="primary"
              onClick={() => {
                setOpen(false);
              }}
            >
              Speichern
            </Button>
          </>
        }
      >
        <TextField label="Name" defaultValue="Logistik Nord" />
      </Dialog>
      <ConfirmDialog
        open={confirm}
        tone="danger"
        title="Team endgültig löschen?"
        description="Alle Zuordnungen gehen verloren. Das lässt sich nicht rückgängig machen."
        confirmLabel="Team löschen"
        cancelLabel="Abbrechen"
        typedConfirmation="LÖSCHEN"
        onConfirm={() => {
          setConfirm(false);
        }}
        onCancel={() => {
          setConfirm(false);
        }}
      />
      <Drawer
        open={drawer}
        title="Details"
        onClose={() => {
          setDrawer(false);
        }}
      >
        <Text>Inhalt des Drawers.</Text>
      </Drawer>
    </Stack>
  );
}

export const Dialogs: Story = { render: () => <DialogDemo /> };

export const Menus: Story = {
  render: () => (
    <Stack direction="row" align="center">
      <DropdownMenu
        trigger={<IconButton icon={Ellipsis} label="Aktionen" />}
        items={[
          { label: 'Bearbeiten', icon: Pencil, onSelect: () => undefined },
          { type: 'separator' },
          { label: 'Löschen', icon: Trash2, tone: 'danger', onSelect: () => undefined },
        ]}
      />
      <Popover label="Filter" trigger={<Button>Filter</Button>}>
        <Text>Filter für die Liste.</Text>
      </Popover>
      <Tooltip content="Zuletzt geändert am 3. März">
        <Button variant="ghost">Mit Tooltip</Button>
      </Tooltip>
      <ContextMenu items={[{ label: 'Kopieren', onSelect: () => undefined }]}>
        <Card>Rechtsklick hier</Card>
      </ContextMenu>
    </Stack>
  ),
};
