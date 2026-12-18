import {
  applyAppearance,
  readAppearance,
  resolvedTheme,
  setAppearance,
  setTenantPreset,
  subscribeAppearance,
  toThemeChoice,
  watchSystemTheme,
} from './theme';

function stubMedia(matching: string[]) {
  const listeners: (() => void)[] = [];
  vi.stubGlobal(
    'matchMedia',
    vi.fn<(query: string) => MediaQueryList>(
      (query) =>
        ({
          matches: matching.includes(query),
          addEventListener: (_type: string, listener: () => void) => listeners.push(listener),
          removeEventListener: () => undefined,
        }) as unknown as MediaQueryList,
    ),
  );

  return listeners;
}

describe('appearance', () => {
  afterEach(() => {
    delete document.documentElement.dataset['preset'];
    delete document.documentElement.dataset['theme'];
    delete document.documentElement.dataset['density'];
  });

  it('follows the system when nothing is chosen', () => {
    stubMedia(['(prefers-color-scheme: dark)']);
    applyAppearance();

    expect(document.documentElement.dataset).toMatchObject({
      preset: 'calm-teal',
      theme: 'dark',
      density: 'comfortable',
    });
    expect(resolvedTheme('system')).toBe('dark');
  });

  it('prefers high contrast over dark when the system asks for more contrast', () => {
    stubMedia(['(prefers-color-scheme: dark)', '(prefers-contrast: more)']);

    expect(resolvedTheme('system')).toBe('high-contrast');
  });

  it('uses the tenant default until the user chooses a preset', () => {
    stubMedia([]);
    setTenantPreset('warm-sage');
    expect(document.documentElement.dataset['preset']).toBe('warm-sage');

    setAppearance({ preset: 'graphite-indigo', theme: 'high-contrast', density: 'compact' });
    expect(document.documentElement.dataset).toMatchObject({
      preset: 'graphite-indigo',
      theme: 'high-contrast',
      density: 'compact',
    });
    expect(readAppearance()).toEqual({
      preset: 'graphite-indigo',
      theme: 'high-contrast',
      density: 'compact',
    });

    setAppearance({ preset: null, theme: 'system', density: 'comfortable' });
    expect(document.documentElement.dataset['preset']).toBe('warm-sage');
    expect(window.localStorage.getItem('workplace.theme')).toBeNull();
  });

  it('ignores unknown stored values', () => {
    stubMedia([]);
    window.localStorage.setItem('workplace.preset', 'neon');
    window.localStorage.setItem('workplace.theme', 'sepia');

    expect(readAppearance()).toEqual({ preset: null, theme: 'system', density: 'comfortable' });
    expect(toThemeChoice('dark')).toBe('dark');
    expect(toThemeChoice(42)).toBe('system');
  });

  it('notifies subscribers and follows system changes only for the system choice', () => {
    const media = stubMedia([]);
    const listener = vi.fn<() => void>();
    const stop = subscribeAppearance(listener);
    const unwatch = watchSystemTheme();

    for (const fire of media) fire();
    expect(listener).toHaveBeenCalledTimes(2);

    setAppearance({ theme: 'light' });
    listener.mockClear();
    for (const fire of media) fire();
    expect(listener).not.toHaveBeenCalled();

    stop();
    unwatch();
  });
});
