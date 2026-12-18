import { useSession } from '@/features/identity';
import { BrandingPage } from './BrandingPage';

export function BrandingRoute() {
  const me = useSession();

  return <BrandingPage tenantName={me.data?.tenant.name ?? ''} />;
}
