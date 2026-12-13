import type { Meta, StoryObj } from '@storybook/react-vite';
import { DocumentBrowser } from './cockpit/DocumentBrowser';
import { docs } from './cockpit/docs';
import './cockpit/cockpit.css';

const meta = {
  title: 'Project/Documents',
  component: DocumentBrowser,
  parameters: { layout: 'fullscreen', controls: { disable: false } },
  argTypes: {
    doc: {
      control: 'select',
      options: docs.map((doc) => doc.slug),
      description: 'Document to show (repository path with `/` → `--`)',
    },
  },
  args: { doc: 'docs--README' },
} satisfies Meta<typeof DocumentBrowser>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Document: Story = {};
