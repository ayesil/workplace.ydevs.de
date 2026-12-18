import type { Meta, StoryObj } from '@storybook/react-vite';
import { Bell, Calendar, FileText, Sparkles } from 'lucide-react';
import { Icon } from './Icon';
import { Divider, Grid, Stack, VisuallyHidden } from './Layout';
import { Heading, Text } from './Typography';

const meta = {
  title: 'UI/Foundations',
  tags: ['autodocs'],
  parameters: {
    docs: {
      description: {
        component: [
          '**Icon** (Lucide, 1.5 px, 16/20/24 px): decorative next to text; pass `label` when the icon carries meaning alone.',
          '**Text / Heading**: the heading level follows the document outline, `size` only changes the look. Headings use balanced wrapping.',
          '**Stack / Grid / Divider**: layout with token gaps only.',
          '**VisuallyHidden**: text for screen readers only.',
          '',
          "**Do:** keep one `h1` per page. **Don't:** pick a heading level for its size.",
          '**Keyboard:** none (static content).',
        ].join('\n\n'),
      },
    },
  },
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Typography: Story = {
  render: () => (
    <Stack>
      <Heading level={1} size="4xl">
        Guten Morgen, Anna
      </Heading>
      <Heading level={2}>Ankündigungen</Heading>
      <Heading level={3}>Neue Sicherheitsunterweisung</Heading>
      <Text>Bitte lesen Sie die Unterweisung bis Freitag. Sie dauert etwa zehn Minuten.</Text>
      <Text tone="muted" size="sm">
        Veröffentlicht vor 2 Stunden
      </Text>
      <Text numeric>12.480,50 €</Text>
    </Stack>
  ),
};

export const Icons: Story = {
  render: () => (
    <Stack direction="row" align="center">
      <Icon icon={Bell} size="s" />
      <Icon icon={Calendar} />
      <Icon icon={FileText} size="l" />
      <Icon icon={Sparkles} label="KI" />
    </Stack>
  ),
};

export const Layout: Story = {
  render: () => (
    <Stack>
      <Grid>
        <Text>Spalte 1</Text>
        <Text>Spalte 2</Text>
        <Text>Spalte 3</Text>
      </Grid>
      <Divider />
      <Text>
        Sichtbarer Text <VisuallyHidden>und versteckter Text für Screenreader</VisuallyHidden>
      </Text>
    </Stack>
  ),
};
