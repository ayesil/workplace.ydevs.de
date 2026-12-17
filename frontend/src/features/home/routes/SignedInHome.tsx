import { useSession } from '@/features/identity';
import { HomePage } from './HomePage';

export function SignedInHome() {
  const session = useSession();

  return session.data === undefined ? null : (
    <HomePage name={session.data.user.displayName} tenant={session.data.tenant.name} />
  );
}
