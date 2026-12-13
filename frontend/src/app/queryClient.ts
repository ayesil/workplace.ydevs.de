import { QueryClient } from '@tanstack/react-query';
import { ApiProblem } from '@/lib/api/problem';

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      // Client errors (4xx) are final; retry only network and server errors.
      retry: (failureCount, error) =>
        !(error instanceof ApiProblem && error.status < 500) && failureCount < 2,
    },
  },
});
