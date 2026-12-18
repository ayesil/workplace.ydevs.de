import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import { LanguageSwitch } from './LanguageSwitch';

const meta = {
  title: 'UI/LanguageSwitch',
  component: LanguageSwitch,
  parameters: { layout: 'centered' },
} satisfies Meta<typeof LanguageSwitch>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};

export const SwitchesLanguage: Story = {
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'English' }));
    await expect(canvas.getByRole('button', { name: 'English' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    // The English texts load on demand.
    await waitFor(async () =>
      expect(canvas.getByRole('navigation', { name: 'Language' })).toBeInTheDocument(),
    );

    await userEvent.click(canvas.getByRole('button', { name: 'Deutsch' }));
    await expect(canvas.getByRole('button', { name: 'Deutsch' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    await waitFor(async () =>
      expect(canvas.getByRole('navigation', { name: 'Sprache' })).toBeInTheDocument(),
    );
  },
};

export const KeyboardOnly: Story = {
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.tab();
    await expect(canvas.getByRole('button', { name: 'Deutsch' })).toHaveFocus();
    await userEvent.tab();
    await userEvent.keyboard('{Enter}');
    await expect(canvas.getByRole('button', { name: 'English' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    await userEvent.keyboard('{Shift>}{Tab}{/Shift}{Enter}');
    await waitFor(async () =>
      expect(canvas.getByRole('navigation', { name: 'Sprache' })).toBeInTheDocument(),
    );
  },
};
