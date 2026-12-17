import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Alert } from '@/ui/Alert';

interface RecoveryCodesProps {
  codes: readonly string[];
  onDone: () => void;
}

/** Shown once after enrolment or regeneration: copy or download as .txt (S01-F03). */
export function RecoveryCodes({ codes, onDone }: RecoveryCodesProps) {
  const { t } = useTranslation('identity');
  const [copied, setCopied] = useState(false);
  const text = codes.join('\n');
  const url = useMemo(
    () => URL.createObjectURL(new Blob([`${text}\n`], { type: 'text/plain' })),
    [text],
  );

  useEffect(
    () => () => {
      URL.revokeObjectURL(url);
    },
    [url],
  );

  return (
    <section aria-labelledby="recovery-codes-title">
      <h3 id="recovery-codes-title">{t('security.recovery.title')}</h3>
      <p>{t('security.recovery.intro')}</p>
      <ol className="recovery-codes">
        {codes.map((code) => (
          <li key={code}>
            <code>{code}</code>
          </li>
        ))}
      </ol>
      <button
        type="button"
        onClick={() => {
          void navigator.clipboard.writeText(text).then(() => {
            setCopied(true);
          });
        }}
      >
        {t('security.recovery.copy')}
      </button>
      <a href={url} download="workplace-recovery-codes.txt">
        {t('security.recovery.download')}
      </a>
      {copied ? <Alert tone="success">{t('security.recovery.copied')}</Alert> : null}
      <button type="button" onClick={onDone}>
        {t('security.recovery.done')}
      </button>
    </section>
  );
}
