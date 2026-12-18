import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { Alert } from '@/ui/Feedback';
import { Dialog } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { useReauthenticate } from '../api/identity';
import { useProblemText } from './problemText';

interface ReauthDialogProps {
  open: boolean;
  onConfirmed: () => void;
  onCancel: () => void;
}

/** Asks for the password before a sensitive change (S01-B22, S01-F04). */
export function ReauthDialog({ open, onConfirmed, onCancel }: ReauthDialogProps) {
  const { t } = useTranslation('identity');
  const problemText = useProblemText();
  const reauth = useReauthenticate();
  const [password, setPassword] = useState('');

  const submit = (event: FormEvent) => {
    event.preventDefault();
    reauth.mutate(password, {
      onSuccess: () => {
        setPassword('');
        reauth.reset();
        onConfirmed();
      },
    });
  };

  return (
    <Dialog open={open} title={t('security.reauth.title')} onClose={onCancel}>
      <form noValidate onSubmit={submit}>
        <p>{t('security.reauth.intro')}</p>
        {reauth.error === null ? null : <Alert tone="error">{problemText(reauth.error)}</Alert>}
        <Field
          label={t('security.reauth.password')}
          type="password"
          autoComplete="current-password"
          value={password}
          onChange={(event) => {
            setPassword(event.target.value);
          }}
          required
        />
        <Button type="submit" variant="primary" disabled={reauth.isPending || password === ''}>
          {t('security.reauth.submit')}
        </Button>
        <Button onClick={onCancel}>{t('security.cancel')}</Button>
      </form>
    </Dialog>
  );
}
