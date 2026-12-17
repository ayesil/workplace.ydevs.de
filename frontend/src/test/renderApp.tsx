import { QueryClient } from '@tanstack/react-query';
import { createMemoryHistory } from '@tanstack/react-router';
import { render } from '@testing-library/react';
import { App } from '@/app/App';
import { createAppRouter } from '@/app/router';

/** Renders the whole app at a path with a fresh query cache. */
export function renderApp(path: string) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  const history = createMemoryHistory({ initialEntries: [path] });
  const router = createAppRouter(history, queryClient);
  const result = render(<App router={router} queryClient={queryClient} />);

  return { ...result, router, history, queryClient };
}
