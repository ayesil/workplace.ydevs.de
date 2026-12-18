import { reloadTo } from '@/lib/navigation';
import { useLogout } from '../api/identity';

/** Signs out and loads the login page, so nothing of the session stays in memory. */
export function useLogoutAndLeave(): () => void {
  const logout = useLogout();

  return () => {
    logout.mutate(undefined, {
      onSettled: () => {
        reloadTo('/login');
      },
    });
  };
}
