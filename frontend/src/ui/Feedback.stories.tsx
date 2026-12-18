import type { Meta, StoryObj } from '@storybook/react-vite';
import { Button } from './Button';
import {
  Banner,
  EmptyState,
  ErrorState,
  InlineAlert,
  PermissionNotice,
  Progress,
  Skeleton,
  SkeletonGroup,
} from './Feedback';
import { Stack } from './Layout';
import { ToastProvider } from './Toast';
import { toast } from './toastStore';

const meta = {
  title: 'UI/Feedback',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          '**InlineAlert / Banner:** tone by icon and text, never colour alone. Danger and warning use `role="alert"`, others `role="status"`.',
          '**Toast:** short confirmation, polite, max 3, pauses on hover and focus, F6 jumps to the region. Errors that need action go into an InlineAlert.',
          '**Skeleton:** the shape of the content that loads; no spinners.',
          '**EmptyState / ErrorState / PermissionNotice:** the five data-view states (G41).',
          '',
          '**Content:** errors say what happened, why and what to do; no exclamation marks.',
          '**Keyboard:** dismiss buttons are in the tab order; the retry button is the primary action.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Alerts: Story = {
  render: () => (
    <Stack>
      <InlineAlert tone="info" title="Hinweis">
        Die Wartung beginnt heute um 18 Uhr.
      </InlineAlert>
      <InlineAlert tone="success">Ihre Änderungen sind gespeichert.</InlineAlert>
      <InlineAlert tone="warning" onDismiss={() => undefined}>
        Ihr Passwort läuft in 7 Tagen ab.
      </InlineAlert>
      <InlineAlert tone="danger" title="Speichern fehlgeschlagen">
        Die Datei ist größer als 25 MB. Bitte verkleinern Sie sie oder teilen Sie einen Link.
      </InlineAlert>
      <Banner tone="info">Support-Zugriff aktiv (nur lesen).</Banner>
    </Stack>
  ),
};

export const ProgressAndSkeleton: Story = {
  render: () => (
    <Stack>
      <Progress label="Schulungsfortschritt" value={60} />
      <SkeletonGroup>
        <Skeleton shape="title" />
        <Skeleton />
        <Skeleton />
        <Skeleton shape="card" />
      </SkeletonGroup>
    </Stack>
  ),
};

export const States: Story = {
  render: () => (
    <Stack>
      <EmptyState
        illustration="empty"
        title="Noch keine Ankündigungen"
        text="Wenn Ihr Unternehmen etwas veröffentlicht, erscheint es hier."
        action={<Button variant="primary">Ankündigung erstellen</Button>}
      />
      <ErrorState onRetry={() => undefined} requestId="01J9ZK3Q7X" />
      <PermissionNotice />
    </Stack>
  ),
};

export const Toasts: Story = {
  render: () => (
    <ToastProvider>
      <Button
        onClick={() => {
          toast({
            tone: 'success',
            title: 'Gespeichert',
            description: 'Ihre Änderungen sind gespeichert.',
          });
        }}
      >
        Toast anzeigen
      </Button>
    </ToastProvider>
  ),
};
