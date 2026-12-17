import { composeStories, setProjectAnnotations } from '@storybook/react-vite';
import preview from '../../.storybook/preview';
import * as notFound from '../app/NotFoundPage.stories';
import * as home from '../features/home/routes/HomePage.stories';
import * as languageSwitch from '../ui/LanguageSwitch.stories';

// Runs every story and its play function (interaction test) in Vitest.
setProjectAnnotations(preview);

interface RunnableStory {
  run: () => Promise<void>;
}

const runnable = (stories: Record<string, RunnableStory>) => Object.entries(stories);

const modules = {
  home: runnable(composeStories(home)),
  notFound: runnable(composeStories(notFound)),
  languageSwitch: runnable(composeStories(languageSwitch)),
};

describe.each(Object.entries(modules))('%s stories', (_name, stories) => {
  it.each(stories)('%s renders and passes its play function', async (_story, Story) => {
    await expect(Story.run()).resolves.toBeUndefined();
  });
});
