import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { reloadTo } from '@/lib/navigation';
import { Alert } from '@/ui/Feedback';
import { useMemberships, useSwitchTenant } from '../api/identity';
import { useProblemText } from './problemText';

/**
 * Only shown with more than one active membership. Switching drops the whole
 * query cache and loads the app again (S01-F05).
 */
export function TenantSwitcher() {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const memberships = useMemberships();
  const switchTenant = useSwitchTenant();
  const current = memberships.data?.find((membership) => membership.current);
  const [selected, setSelected] = useState<string | undefined>(undefined);

  if (memberships.data === undefined || memberships.data.length < 2) {
    return null;
  }

  const target = selected ?? current?.tenantId ?? '';

  const submit = (event: FormEvent) => {
    event.preventDefault();
    switchTenant.mutate(target, {
      onSuccess: (status) => {
        reloadTo(status === 'mfa_enrolment_required' ? '/mfa/setup' : '/');
      },
    });
  };

  return (
    <form className="tenant-switcher" onSubmit={submit}>
      <label htmlFor="tenant-switcher" className="ui-visually-hidden">
        {t('shell.tenant')}
      </label>
      <select
        id="tenant-switcher"
        className="ui-input"
        value={target}
        onChange={(event) => {
          setSelected(event.target.value);
        }}
      >
        {memberships.data.map((membership) => (
          <option key={membership.tenantId} value={membership.tenantId}>
            {membership.name}
          </option>
        ))}
      </select>
      <Button
        type="submit"
        variant="primary"
        disabled={switchTenant.isPending || target === current?.tenantId}
      >
        {t('shell.switch')}
      </Button>
      {switchTenant.error === null ? null : (
        <Alert tone="error">{problemText(switchTenant.error)}</Alert>
      )}
    </form>
  );
}
