import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, within } from 'storybook/test';
import { ApiProblem } from '@/lib/api/problem';
import { ForbiddenPage, NotFoundPage, OfflinePage, RouteError } from './ErrorPages';

const meta = {
  title: 'App/Error pages',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          "403, 404 (also for other tenants' IDs, so existence never leaks), 500 with the request ID for support, and offline with automatic retry when the connection returns (S02-F20).",
          '**Content:** what happened, why, what to do. **Keyboard:** the primary action is a normal link or button.',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const NotFound: Story = {
  render: () => <NotFoundPage />,
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(
      await canvas.findByRole('heading', { level: 1, name: 'Seite nicht gefunden' }),
    ).toBeInTheDocument();
    await expect(canvas.getByRole('link', { name: 'Zur Startseite' })).toHaveAttribute('href', '/');
  },
};

export const Forbidden: Story = { render: () => <ForbiddenPage /> };

export const ServerError: Story = {
  render: () => (
    <RouteError
      error={
        new ApiProblem({
          type: 'https://workplace.ydevs.de/problems/internal-error',
          title: 'Internal error',
          status: 500,
          translationKey: 'problem.internal-error',
          requestId: '01J9ZK3Q7X',
        })
      }
      reset={() => undefined}
    />
  ),
  play: async ({ canvasElement }) => {
    await expect(await within(canvasElement).findByText(/01J9ZK3Q7X/)).toBeInTheDocument();
  },
};

export const Offline: Story = { render: () => <OfflinePage onRetry={() => undefined} /> };
