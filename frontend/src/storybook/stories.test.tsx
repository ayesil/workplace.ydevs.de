import { composeStories, setProjectAnnotations } from '@storybook/react-vite';
import type { Meta, StoryObj } from '@storybook/react-vite';
import preview from '../../.storybook/preview';
import * as notFound from '../app/NotFoundPage.stories';
import * as home from '../features/home/routes/HomePage.stories';
import * as languageSwitch from '../ui/LanguageSwitch.stories';

// Runs every story and its play function (interaction test) in Vitest.
setProjectAnnotations(preview);

type StoryModule = { default: Meta } & Record<string, StoryObj | Meta>;

const modules: Record<string, StoryModule> = { home, notFound, languageSwitch };

describe.each(Object.entries(modules))('%s stories', (_name, module) => {
  const stories = Object.entries(composeStories(module));

  it.each(stories)('%s renders and passes its play function', async (_story, Story) => {
    await expect(Story.run()).resolves.toBeUndefined();
  });
});
