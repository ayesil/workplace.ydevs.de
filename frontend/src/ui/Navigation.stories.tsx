import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { Stack } from './Layout';
import { Breadcrumbs, Pagination, SegmentedControl, Stepper, Tabs } from './Navigation';
import { Text } from './Typography';

const meta = {
  title: 'UI/Navigation',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          '**Tabs** switch views of one object; **SegmentedControl** switches a mode (List / Kanban).',
          '**Breadcrumbs** show the path; the current page is not a link (`aria-current="page"`).',
          '**Pagination** shows first, last and the neighbours of the current page. **Stepper** shows progress in a multi-step task.',
          '',
          '**Keyboard:** Tabs and SegmentedControl use arrow keys (roving tabindex); Tab moves into the panel.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

function NavigationDemo() {
  const [page, setPage] = useState(3);
  const [mode, setMode] = useState('list');

  return (
    <Stack>
      <Breadcrumbs
        items={[
          { label: 'Start', link: <a href="#start">Start</a> },
          { label: 'Wissen', link: <a href="#wissen">Wissen</a> },
          { label: 'Arbeitsschutz' },
        ]}
      />
      <Tabs
        label="Kursansicht"
        items={[
          { value: 'overview', label: 'Übersicht', content: <Text>Kursübersicht</Text> },
          { value: 'lessons', label: 'Lektionen', content: <Text>Lektionen</Text> },
          { value: 'results', label: 'Ergebnisse', content: <Text>Ergebnisse</Text> },
        ]}
      />
      <SegmentedControl
        label="Ansicht"
        value={mode}
        onChange={setMode}
        options={[
          { value: 'list', label: 'Liste' },
          { value: 'board', label: 'Board' },
        ]}
      />
      <Pagination page={page} pageCount={12} onChange={setPage} />
      <Stepper steps={['Konto', 'Profil', 'Fertig']} current={1} />
    </Stack>
  );
}

export const All: Story = { render: () => <NavigationDemo /> };
