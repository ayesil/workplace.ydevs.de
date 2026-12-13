import { QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider } from '@tanstack/react-router';
import { useState } from 'react';
import { I18nextProvider } from 'react-i18next';
import { i18n } from '@/lib/i18n/i18n';
import { queryClient } from './queryClient';
import { createAppRouter, type AppRouter } from './router';

interface AppProps {
  router?: AppRouter;
}

export function App({ router: injected }: AppProps) {
  const [router] = useState(() => injected ?? createAppRouter());

  return (
    <I18nextProvider i18n={i18n}>
      <QueryClientProvider client={queryClient}>
        <RouterProvider router={router} />
      </QueryClientProvider>
    </I18nextProvider>
  );
}
