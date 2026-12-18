import type { Meta, StoryObj } from '@storybook/react-vite';
import { Sparkles } from 'lucide-react';
import { PEOPLE } from '@/storybook/fixtures';
import { Avatar, AvatarGroup, Badge, Card, List, StatusBadge } from './Data';
import { Illustration } from './Illustration';
import { RelativeTime } from './RelativeTime';
import { Stack } from './Layout';
import { Heading, Text } from './Typography';

const meta = {
  title: 'UI/Data display',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          '**Card** groups one object. **Badge** labels; **StatusBadge** shows a status with icon and text. The AI tone is reserved for AI content (G25).',
          '**Avatar** shows initials when there is no picture; pictures come from our own origin only. **AvatarGroup** names everybody for screen readers.',
          '**Illustration** set: monoline, neutral line plus one accent stroke; always next to text.',
          '',
          '**Keyboard:** none (static), unless the card contains controls.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Cards: Story = {
  render: () => (
    <Stack>
      <Card>
        <Heading level={3} size="lg">
          Sicherheitsunterweisung 2027
        </Heading>
        <Text tone="muted">Fällig bis 15. Januar</Text>
        <Stack direction="row" gap="2">
          <StatusBadge status="pending" label="Offen" />
          <Badge tone="accent">Pflicht</Badge>
          <Badge tone="ai" icon={Sparkles}>
            KI-Zusammenfassung
          </Badge>
        </Stack>
      </Card>
      <Card elevated>
        <Stack direction="row" gap="2">
          <StatusBadge status="open" label="Neu" />
          <StatusBadge status="done" label="Erledigt" />
          <StatusBadge status="blocked" label="Blockiert" />
          <Badge tone="success">Erfolg</Badge>
          <Badge tone="warning">Warnung</Badge>
          <Badge tone="danger">Fehler</Badge>
          <Badge tone="info">Info</Badge>
        </Stack>
      </Card>
    </Stack>
  ),
};

export const People: Story = {
  render: () => (
    <Stack>
      <Stack direction="row" align="center">
        <Avatar name={PEOPLE[0]} />
        <Avatar name={PEOPLE[1]} size="s" />
        <AvatarGroup names={[...PEOPLE]} label={`Teilnehmende: ${PEOPLE.join(', ')}`} />
      </Stack>
      <List label="Team">
        {PEOPLE.slice(0, 3).map((name) => (
          <li key={name}>
            <Avatar name={name} decorative />
            <Text as="span">{name}</Text>
          </li>
        ))}
      </List>
    </Stack>
  ),
};

export const Illustrations: Story = {
  render: () => (
    <Stack direction="row">
      <Illustration name="empty" />
      <Illustration name="not-found" />
      <Illustration name="no-permission" />
      <Illustration name="error" />
      <Illustration name="offline" />
      <Illustration name="success" />
    </Stack>
  ),
};

const NOW = new Date('2027-03-04T10:00:00Z');

export const Times: Story = {
  render: () => (
    <Stack>
      <Text>
        Veröffentlicht <RelativeTime value="2027-03-04T09:55:00Z" now={NOW} />
      </Text>
      <Text>
        Fällig <RelativeTime value="2027-03-06T10:00:00Z" now={NOW} />
      </Text>
    </Stack>
  ),
};
