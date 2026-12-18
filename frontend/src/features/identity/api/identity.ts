import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api, resetCsrfToken } from '@/lib/api/client';
import type { paths } from '@/lib/api/schema';

type Json<P extends keyof paths, M extends 'get' | 'post', S extends number> = paths[P][M] extends {
  responses: Record<S, { content: { 'application/json': infer T } }>;
}
  ? T
  : never;

export type Me = Json<'/api/v1/me', 'get', 200>;
export type SessionState = Json<'/api/v1/auth/session', 'get', 200>['state'];
export type LoginStatus = Json<'/api/v1/auth/login', 'post', 200>['status'];
export type Membership = Json<'/api/v1/me/memberships', 'get', 200>['items'][number];
export type OwnSession = Json<'/api/v1/me/sessions', 'get', 200>['items'][number];
export type MfaStatus = Json<'/api/v1/me/mfa', 'get', 200>;
export type TotpEnrolment = Json<'/api/v1/me/mfa/totp', 'post', 201>;

export const keys = {
  session: ['identity', 'session'] as const,
  me: ['identity', 'me'] as const,
  memberships: ['identity', 'memberships'] as const,
  sessions: ['identity', 'sessions'] as const,
  mfa: ['identity', 'mfa'] as const,
};

/** Unwraps openapi-fetch results; errors are thrown by the problem middleware. */
function data<T>(result: { data?: T }): T {
  if (result.data === undefined) {
    throw new Error('Empty API response.');
  }

  return result.data;
}

export const sessionStateQuery = queryOptions({
  queryKey: keys.session,
  queryFn: async (): Promise<SessionState> => data(await api.GET('/api/v1/auth/session')).state,
  // Route guards read this on navigation; session changes reset or invalidate it.
  staleTime: 10_000,
});

export const meQuery = queryOptions({
  queryKey: keys.me,
  queryFn: async (): Promise<Me> => data(await api.GET('/api/v1/me')),
});

/** The signed-in member (S01-F02). */
export function useSession() {
  return useQuery(meQuery);
}

export function useMemberships() {
  return useQuery({
    queryKey: keys.memberships,
    queryFn: async () => data(await api.GET('/api/v1/me/memberships')).items,
  });
}

export function useOwnSessions() {
  return useQuery({
    queryKey: keys.sessions,
    queryFn: async () => data(await api.GET('/api/v1/me/sessions')).items,
  });
}

export function useMfaStatus() {
  return useQuery({
    queryKey: keys.mfa,
    queryFn: async () => data(await api.GET('/api/v1/me/mfa')),
  });
}

/**
 * Sign-in and MFA rotate the session and the CSRF token. Cached data of the
 * previous session is dropped; queries that are on screen load again, so a
 * page stays usable after a re-login (S01-F06).
 */
function useSessionChange() {
  const queryClient = useQueryClient();

  return async () => {
    resetCsrfToken();
    await queryClient.resetQueries();
  };
}

/** Sign-out and tenant switch drop the whole cache, then the app loads again (S01-F05). */
function useSessionEnd() {
  const queryClient = useQueryClient();

  return () => {
    resetCsrfToken();
    queryClient.clear();
  };
}

export function useLogin() {
  const changed = useSessionChange();

  return useMutation({
    mutationFn: async (input: { identifier: string; password: string; tenant?: string }) =>
      data(await api.POST('/api/v1/auth/login', { body: input })).status,
    onSuccess: changed,
  });
}

export function useVerifyMfa() {
  const changed = useSessionChange();

  return useMutation({
    mutationFn: async (code: string) => {
      await api.POST('/api/v1/auth/mfa/verify', { body: { code } });
    },
    onSuccess: changed,
  });
}

export function useLogout() {
  const changed = useSessionEnd();

  return useMutation({
    mutationFn: async () => {
      await api.POST('/api/v1/auth/logout');
    },
    onSettled: changed,
  });
}

export function useSwitchTenant() {
  const changed = useSessionEnd();

  return useMutation({
    mutationFn: async (tenantId: string) =>
      data(await api.POST('/api/v1/me/active-membership', { body: { tenantId } })).status,
    onSuccess: changed,
  });
}

export function useForgotPassword() {
  return useMutation({
    mutationFn: async (email: string) => {
      await api.POST('/api/v1/auth/password/forgot', { body: { email } });
    },
  });
}

export function useResetPassword() {
  return useMutation({
    mutationFn: async (input: { token: string; password: string }) => {
      await api.POST('/api/v1/auth/password/reset', { body: input });
    },
  });
}

export function useReauthenticate() {
  return useMutation({
    mutationFn: async (password: string) => {
      await api.POST('/api/v1/auth/reauthenticate', { body: { password } });
    },
  });
}

export function useChangePassword() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (password: string) => {
      await api.POST('/api/v1/me/password', { body: { password } });
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.sessions }),
  });
}

export function useRevokeSession() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: string) => {
      await api.DELETE('/api/v1/me/sessions/{id}', { params: { path: { id } } });
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.sessions }),
  });
}

export function useRevokeOtherSessions() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async () => data(await api.DELETE('/api/v1/me/sessions')).revoked,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.sessions }),
  });
}

export function useStartTotp() {
  return useMutation({
    mutationFn: async (): Promise<TotpEnrolment> => data(await api.POST('/api/v1/me/mfa/totp')),
  });
}

export function useConfirmTotp() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (code: string) =>
      data(await api.POST('/api/v1/me/mfa/totp/confirm', { body: { code } })).recoveryCodes,
    onSuccess: async () => {
      // An admin who had to enrol now has a full session with a new ID.
      resetCsrfToken();
      await queryClient.invalidateQueries();
    },
  });
}

export function useDisableTotp() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async () => {
      await api.DELETE('/api/v1/me/mfa/totp');
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.mfa }),
  });
}

export function useRegenerateRecoveryCodes() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async () => data(await api.POST('/api/v1/me/mfa/recovery-codes')).recoveryCodes,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.mfa }),
  });
}

export type TenantInfo = Json<'/api/v1/auth/tenants/{slug}', 'get', 200>;

/** Name and branding of a tenant for its public login page. */
export async function fetchTenant(slug: string): Promise<TenantInfo> {
  return data(await api.GET('/api/v1/auth/tenants/{slug}', { params: { path: { slug } } }));
}

/** The session state, for the shell (break-glass label) and guards. */
export function useSessionState() {
  return useQuery(sessionStateQuery);
}

export type InvitationPreview = Json<'/api/v1/auth/invitations/{token}', 'get', 200>;

export async function fetchInvitation(token: string): Promise<InvitationPreview> {
  return data(await api.GET('/api/v1/auth/invitations/{token}', { params: { path: { token } } }));
}

export function useAcceptInvitation() {
  return useMutation({
    mutationFn: async (input: {
      token: string;
      displayName: string;
      password: string;
      acceptTerms: boolean;
    }) => {
      await api.POST('/api/v1/auth/invitations/{token}/accept', {
        params: { path: { token: input.token } },
        body: {
          displayName: input.displayName,
          password: input.password,
          acceptTerms: input.acceptTerms,
        },
      });
    },
  });
}
