import type { Meta, StoryObj } from '@storybook/react-vite';
import { Download, Plus } from 'lucide-react';
import { expect, within } from 'storybook/test';
import { PEOPLE } from '@/storybook/fixtures';
import { Button } from './Button';
import { Avatar, Card, List, StatusBadge } from './Data';
import { EmptyState, ErrorState, PermissionNotice, Skeleton, SkeletonGroup } from './Feedback';
import { Stack } from './Layout';
import { PageLayout } from './PageLayout';
import { Select } from './Select';
import { Text } from './Typography';

type State = 'loading' | 'empty' | 'error' | 'success' | 'forbidden';

const REQUESTS = [
  { id: 'r1', person: PEOPLE[0], text: 'Urlaub 3. bis 7. März', status: 'pending', label: 'Offen' },
  {
    id: 'r2',
    person: PEOPLE[1],
    text: 'Homeoffice am Freitag',
    status: 'done',
    label: 'Genehmigt',
  },
  { id: 'r3', person: PEOPLE[2], text: 'Fortbildung Gabelstapler', status: 'open', label: 'Neu' },
] as const;

const noop = () => undefined;

/**
 * Template for every data view (S02-F23, G41): the page frame stays, only the
 * content area switches between the five states.
 */
function ResourcePage({ state }: { state: State }) {
  return (
    <PageLayout
      title="Anträge"
      description="Anträge Ihres Teams, neueste zuerst."
      breadcrumbs={[{ label: 'Start', link: <a href="#start">Start</a> }, { label: 'Anträge' }]}
      primaryAction={
        <Button variant="primary" icon={Plus}>
          Antrag stellen
        </Button>
      }
      secondaryActions={[{ label: 'Als CSV exportieren', icon: Download, onSelect: noop }]}
      filters={
        <Select
          label="Status"
          value="all"
          onChange={noop}
          options={[
            { value: 'all', label: 'Alle' },
            { value: 'open', label: 'Offen' },
          ]}
        />
      }
    >
      {state === 'loading' ? (
        <SkeletonGroup>
          <Skeleton shape="card" />
          <Skeleton shape="card" />
          <Skeleton shape="card" />
        </SkeletonGroup>
      ) : null}
      {state === 'empty' ? (
        <EmptyState
          illustration="empty"
          title="Noch keine Anträge"
          text="Sobald jemand aus Ihrem Team einen Antrag stellt, erscheint er hier."
          action={
            <Button variant="primary" icon={Plus}>
              Ersten Antrag stellen
            </Button>
          }
        />
      ) : null}
      {state === 'error' ? <ErrorState onRetry={noop} requestId="req-01HZX3" /> : null}
      {state === 'forbidden' ? <PermissionNotice /> : null}
      {state === 'success' ? (
        <List label="Anträge">
          {REQUESTS.map((request) => (
            <Card as="li" key={request.id}>
              <Stack direction="row" gap="3">
                <Avatar name={request.person} decorative />
                <Stack gap="1">
                  <Text>{request.person}</Text>
                  <Text tone="muted">{request.text}</Text>
                </Stack>
                <StatusBadge status={request.status} label={request.label} />
              </Stack>
            </Card>
          ))}
        </List>
      ) : null}
    </PageLayout>
  );
}

const meta = {
  title: 'Templates/Resource page',
  component: ResourcePage,
  tags: ['autodocs'],
  parameters: {
    layout: 'fullscreen',
    docs: {
      description: {
        component: [
          'Every list or detail page shows exactly one of five states in the content area (G41): **loading** (skeleton in the shape of the content), **empty** (what it is and the first action), **error** (what happened, retry, request ID), **success**, and **permission-limited**.',
          'The frame (breadcrumbs, title, one primary action, secondary actions menu, filters) does not move between states, so the layout does not shift.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta<typeof ResourcePage>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Loading: Story = {
  args: { state: 'loading' },
  play: async ({ canvasElement }) => {
    await expect(within(canvasElement).getByRole('status')).toBeInTheDocument();
  },
};

export const Empty: Story = {
  args: { state: 'empty' },
  play: async ({ canvasElement }) => {
    await expect(
      within(canvasElement).getByRole('heading', { level: 2, name: 'Noch keine Anträge' }),
    ).toBeInTheDocument();
  },
};

export const Error: Story = {
  args: { state: 'error' },
  play: async ({ canvasElement }) => {
    await expect(within(canvasElement).getByText(/req-01HZX3/)).toBeInTheDocument();
  },
};

export const Success: Story = {
  args: { state: 'success' },
  play: async ({ canvasElement }) => {
    await expect(
      within(within(canvasElement).getByRole('list', { name: 'Anträge' })).getAllByRole('listitem'),
    ).toHaveLength(3);
  },
};

export const PermissionLimited: Story = {
  args: { state: 'forbidden' },
};
