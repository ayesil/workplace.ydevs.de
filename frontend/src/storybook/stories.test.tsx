import { composeStories, setProjectAnnotations } from '@storybook/react-vite';
import type { Meta } from '@storybook/react-vite';
import { cleanup, render } from '@testing-library/react';
import axe from 'axe-core';
import preview from '../../.storybook/preview';

// Runs every story with its play function (interaction test) and checks it
// with axe (S02-T02, S02-R03). Colour contrast cannot be measured in jsdom;
// the token contrast test covers it. Page-level landmark rules apply to whole
// pages, which Playwright checks with axe; stories are fragments. New story
// files are picked up here without a change.
setProjectAnnotations(preview);

type StoryModule = { default: Meta } & Record<string, unknown>;

const modules = import.meta.glob<StoryModule>(['../**/*.stories.tsx', '!./**'], { eager: true });

interface RunnableStory {
  run: () => Promise<void>;
  (): React.ReactElement;
}

const runnable = (module: StoryModule): [string, RunnableStory][] =>
  Object.entries(composeStories(module)) as unknown as [string, RunnableStory][];

const stories = Object.entries(modules).flatMap(([path, module]) =>
  runnable(module).map(([name, Story]) => [`${path.replace('../', '')} › ${name}`, Story] as const),
);

describe('stories', () => {
  afterEach(() => {
    // Story.run() mounts outside Testing Library; remove it so landmarks do not repeat.
    cleanup();
    document.body.innerHTML = '';
  });

  it('finds the story files', () => {
    expect(stories.length).toBeGreaterThan(20);
  });

  it.each(stories)(
    '%s renders, passes its play function and has no axe violations',
    async (_name, Story) => {
      await Story.run();
      cleanup();
      const { container } = render(<Story />);
      const results = await axe.run(container, {
        rules: {
          'color-contrast': { enabled: false },
          region: { enabled: false },
          'landmark-no-duplicate-main': { enabled: false },
          'landmark-no-duplicate-banner': { enabled: false },
          'landmark-unique': { enabled: false },
        },
      });
      expect(results.violations.map((violation) => `${violation.id}: ${violation.help}`)).toEqual(
        [],
      );
    },
  );
});
