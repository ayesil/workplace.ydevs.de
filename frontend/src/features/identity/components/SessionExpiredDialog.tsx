import { useQueryClient } from '@tanstack/react-query';
import { useRouterState } from '@tanstack/react-router';
import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { reloadTo } from '@/lib/navigation';
import { onSessionExpired } from '@/lib/session/sessionEvents';
import { Dialog } from '@/ui/Dialog';
import { Skeleton, SkeletonGroup } from '@/ui/Feedback';
import { keys, meQuery, type Me } from '../api/identity';

// The sign-in forms (and their validation libraries) load on the first 401 only.
const ExpiredSignIn = lazy(async () =>
  import('./ExpiredSignIn').then((module) => ({ default: module.ExpiredSignIn })),
);

/**
 * A 401 during use opens this dialog over the page. The page stays mounted,
 * so unsaved input is kept; after the same person signs in again, the data
 * loads again in place (S01-F06). A different person gets a fresh app.
 */
export function SessionExpiredDialog() {
  const { t } = useTranslation('identity');
  const queryClient = useQueryClient();
  const href = useRouterState({ select: (state) => state.location.href });
  const [open, setOpen] = useState(false);
  const [step, setStep] = useState<'login' | 'mfa'>('login');
  const previousUser = useRef<string | undefined>(undefined);
  const openRef = useRef(false);

  useEffect(
    () =>
      onSessionExpired(() => {
        if (openRef.current) {
          return;
        }
        openRef.current = true;
        previousUser.current = queryClient.getQueryData<Me>(keys.me)?.user.id;
        setStep('login');
        setOpen(true);
      }),
    [queryClient],
  );

  const close = () => {
    openRef.current = false;
    setOpen(false);
  };

  const finish = async () => {
    const me = await queryClient.fetchQuery(meQuery).catch(() => null);
    if (me === null || me.user.id !== previousUser.current) {
      reloadTo('/');

      return;
    }
    close();
  };

  return (
    <Dialog open={open} title={t('expired.title')} onClose={close}>
      <p>{t('expired.intro')}</p>
      <Suspense
        fallback={
          <SkeletonGroup>
            <Skeleton />
            <Skeleton />
          </SkeletonGroup>
        }
      >
        <ExpiredSignIn
          step={step}
          onSignedIn={(status) => {
            if (status === 'mfa_required') {
              setStep('mfa');
            } else if (status === 'mfa_enrolment_required') {
              reloadTo('/mfa/setup');
            } else {
              void finish();
            }
          }}
          onVerified={() => void finish()}
          onRestart={() => {
            setStep('login');
          }}
        />
      </Suspense>
      <p>
        <a href={`/login?returnTo=${encodeURIComponent(href)}`}>{t('expired.toLogin')}</a>
      </p>
    </Dialog>
  );
}
