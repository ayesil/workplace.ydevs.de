import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api/client';
import { ApiProblem } from '@/lib/api/problem';
import type { paths } from '@/lib/api/schema';

export type Branding =
  paths['/api/v1/tenant/branding']['get']['responses'][200]['content']['application/json'];

const KEY = ['tenant', 'branding'] as const;

export const brandingQuery = queryOptions({
  queryKey: KEY,
  queryFn: async (): Promise<Branding> => {
    const { data } = await api.GET('/api/v1/tenant/branding');
    if (data === undefined) {
      throw new Error('Empty branding response.');
    }

    return data;
  },
  staleTime: 5 * 60_000,
});

export function useBranding() {
  return useQuery(brandingQuery);
}

export function useUpdateBranding() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: { preset: Branding['preset']; accentColour: string | null }) => {
      const { data } = await api.PUT('/api/v1/tenant/branding', { body: input });

      return data;
    },
    onSuccess: (data) => {
      if (data !== undefined) {
        queryClient.setQueryData(KEY, data);
      }
    },
  });
}

export function useLogo() {
  const queryClient = useQueryClient();
  const onSuccess = (data: Branding | undefined) => {
    if (data !== undefined) {
      queryClient.setQueryData(KEY, data);
    }
  };

  return {
    upload: useMutation({
      mutationFn: async (file: File) => {
        const body = new FormData();
        body.append('logo', file);
        const { data } = await api.POST('/api/v1/tenant/branding/logo', {
          body: { logo: file.name },
          // The schema describes the multipart field; the browser sends the FormData with its boundary.
          bodySerializer: () => body,
        });

        return data;
      },
      onSuccess,
    }),
    remove: useMutation({
      mutationFn: async () => {
        const { data } = await api.DELETE('/api/v1/tenant/branding/logo');

        return data;
      },
      onSuccess,
    }),
  };
}

/** The suggested colour of an `accent-contrast-insufficient` answer. */
export function suggestedColour(error: unknown): string | undefined {
  return error instanceof ApiProblem && error.slug === 'accent-contrast-insufficient'
    ? error.extension('suggestion')
    : undefined;
}
